<?php

namespace App\Services;

use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Jobs\SendOtp;
use App\Messaging\ChannelFactory;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Creates, sends and checks one-time codes. The rules live in config/messaging.php. */
class OtpService
{
    public function __construct(private ChannelFactory $channels) {}

    /**
     * Sends a new code and cancels any earlier one for the same purpose.
     *
     * @param  string  $field  form field that error messages are attached to
     *
     * @throws ValidationException when locked, too soon, or over the hourly limit
     */
    public function send(Guest $guest, OtpPurpose $purpose, ?string $ip, ?string $email = null, string $field = 'code'): OtpCode
    {
        $channel = $email ? OtpChannel::Email : $this->channels->default();
        $destination = $channel === OtpChannel::Email ? ($email ?? $guest->email) : $guest->phone_e164;

        $this->ensureNotLocked($guest, $purpose, $field);
        $this->ensureNotTooSoon($guest, $purpose, $destination, $field);
        $this->ensureUnderHourlyLimit($purpose, $destination, $ip, $field);

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($guest, $purpose, $channel, $destination, $code, $ip) {
            $this->unused($guest, $purpose)->update(['expires_at' => now()->subSecond()]);

            $otp = $guest->otpCodes()->create([
                'destination' => $destination,
                'channel' => $channel,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes($this->rule($purpose, 'ttl_minutes')),
                'ip' => $ip,
            ]);

            if ($channel !== OtpChannel::Email) {
                $message = new WhatsappMessage([
                    'guest_id' => $guest->id,
                    'phone_e164' => $destination,
                    'template' => config('messaging.whatsapp.templates.'.($purpose === OtpPurpose::GateCheckin ? 'gate_otp' : 'otp')),
                    'purpose' => 'otp',
                    'status' => MessageStatus::Queued,
                ]);
                $message->related()->associate($otp)->save();
                $otp->whatsappMessage()->associate($message)->save();
            }

            return $otp;
        });

        if ($channel === OtpChannel::Log) {
            // Development works without a queue worker, and shows the code on the page.
            SendOtp::dispatchSync($otp, $code);
            Cache::put("dev-otp:{$otp->id}", $code, $otp->expires_at);
        } else {
            SendOtp::dispatch($otp, $code)->afterCommit();
        }

        return $otp;
    }

    /**
     * Checks a code and uses it up. Codes only work for the purpose they were sent for.
     *
     * @throws ValidationException
     */
    public function verify(Guest $guest, OtpPurpose $purpose, string $code, string $field = 'code'): OtpCode
    {
        $this->ensureNotLocked($guest, $purpose, $field);

        // The row lock makes simultaneous guesses queue up, so each one is counted.
        // Errors are thrown after the commit, or the count would be rolled back.
        $otp = DB::transaction(function () use ($guest, $purpose, $code) {
            $otp = $this->unused($guest, $purpose)->latest('id')->lockForUpdate()->first();

            if (! $otp || $otp->locked_until) {
                return null;
            }

            if (Hash::check($code, $otp->code_hash)) {
                $otp->update(['consumed_at' => now()]);

                return $otp;
            }

            $otp->attempts++;

            if ($otp->attempts >= config('messaging.otp.max_attempts')) {
                $otp->locked_until = now()->addMinutes(config('messaging.otp.lock_minutes'));
            }

            $otp->save();

            return $otp;
        });

        if ($otp?->consumed_at) {
            return $otp;
        }

        $this->ensureNotLocked($guest, $purpose, $field);

        throw ValidationException::withMessages([$field => $otp
            ? 'That code is not right. Check it and try again.'
            : 'That code has expired. Ask for a new one.']);
    }

    /** The most recent code sent, whatever its state. */
    public function latest(Guest $guest, OtpPurpose $purpose): ?OtpCode
    {
        return $guest->otpCodes()->where('purpose', $purpose)->latest('id')->first();
    }

    /** A code went out moments ago and still works, so another isn't needed. */
    public function justSent(Guest $guest, OtpPurpose $purpose, ?string $email = null): bool
    {
        $latest = $this->latest($guest, $purpose);

        return $latest && $latest->destination === ($email ?? $guest->phone_e164)
            && ! $latest->consumed_at && ! $latest->locked_until
            && $latest->expires_at->isFuture() && $this->resendWait($latest) > 0;
    }

    /** Seconds until another code may be sent to the same place. */
    public function resendWait(?OtpCode $latest): int
    {
        if (! $latest) {
            return 0;
        }

        $readyAt = $latest->created_at->addSeconds($this->rule($latest->purpose, 'resend_seconds'));

        return max(0, (int) ceil(now()->diffInSeconds($readyAt)));
    }

    /** The plain code, for the on-page notice in local development, or while OTP_SHOW_ON_PAGE is on. */
    public function developmentCode(?OtpCode $otp): ?string
    {
        return (app()->isLocal() || config('messaging.show_on_page')) && $otp?->channel === OtpChannel::Log
            ? Cache::get("dev-otp:{$otp->id}")
            : null;
    }

    private function unused(Guest $guest, OtpPurpose $purpose)
    {
        return $guest->otpCodes()
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now());
    }

    /** Asking for a new code doesn't lift a lock, or guessing would be unlimited. */
    private function ensureNotLocked(Guest $guest, OtpPurpose $purpose, string $field): void
    {
        $until = $guest->otpCodes()->where('purpose', $purpose)->where('locked_until', '>', now())->max('locked_until');

        if ($until) {
            $minutes = max(1, (int) ceil(now()->diffInMinutes($until)));

            throw ValidationException::withMessages([
                $field => "Too many wrong codes. Try again in {$minutes} ".str('minute')->plural($minutes).'.',
            ]);
        }
    }

    /** Switching from WhatsApp to email is allowed at once; repeating the same one isn't. */
    private function ensureNotTooSoon(Guest $guest, OtpPurpose $purpose, string $destination, string $field): void
    {
        $latest = $this->latest($guest, $purpose);
        $wait = $latest?->destination === $destination ? $this->resendWait($latest) : 0;

        if ($wait > 0 && ! $latest->consumed_at) {
            throw ValidationException::withMessages([$field => "Please wait {$wait} seconds before asking for another code."]);
        }
    }

    private function ensureUnderHourlyLimit(OtpPurpose $purpose, string $destination, ?string $ip, string $field): void
    {
        // Codes sent by staff have their own count. All gate phones share one internet
        // address, so that limit would stop check-in after a few guests.
        $limits = $purpose === OtpPurpose::GateCheckin
            ? ["otp-gate:{$destination}" => config('messaging.otp.max_per_destination_hour')]
            : [
                "otp-to:{$destination}" => config('messaging.otp.max_per_destination_hour'),
                "otp-ip:{$ip}" => config('messaging.otp.max_per_ip_hour'),
            ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                throw ValidationException::withMessages([
                    $field => "Too many codes requested. Try again in {$minutes} ".str('minute')->plural($minutes).'.',
                ]);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }
    }

    private function rule(OtpPurpose $purpose, string $rule): int
    {
        return config("messaging.otp.{$purpose->value}.{$rule}");
    }
}
