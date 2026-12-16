<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Messaging\ChannelFactory;
use App\Models\Guest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Who is allowed to see which tickets on /my-ticket.
 *
 * A number with tickets and one without must look exactly the same until the code
 * is entered, or anyone could find out who is coming. So the limits are counted
 * here for every number, and details only a known number would cause stay hidden.
 */
class MyTicketAccess
{
    private const PENDING = 'my-ticket.pending';

    private const VERIFIED = 'my-ticket.verified';

    private const MINUTES = 30;

    public function __construct(private OtpService $otps, private ChannelFactory $channels) {}

    /** The guest who proved their number in this browser in the last half hour. */
    public function guest(): ?Guest
    {
        $verified = session(self::VERIFIED);

        return $verified && $verified['until'] > now()->timestamp ? Guest::find($verified['guest']) : null;
    }

    public function pendingPhone(): ?string
    {
        return session(self::PENDING.'.phone');
    }

    /**
     * Sends a code if the number has a ticket.
     *
     * @throws ValidationException when too many codes were asked for
     */
    public function request(string $phone, ?string $ip, bool $byEmail = false): void
    {
        $this->ensureUnderLimits($phone, $ip);
        session([self::PENDING => ['phone' => $phone, 'sent_at' => now()->timestamp]]);

        $guest = $this->guestWithTickets($phone);
        $byEmail = $byEmail || $this->channels->emailOnly();

        // Only ever the address we already have: the visitor can't choose one.
        if (! $guest || ($byEmail && ! $guest->email)) {
            Hash::make('000000'); // takes as long as making a real code

            return;
        }

        try {
            $this->otps->send($guest, OtpPurpose::MyTicket, $ip, $byEmail ? mb_strtolower($guest->email) : null);
        } catch (ValidationException) {
            // Locked or sent a moment ago. Saying so would show that the number is known.
        }
    }

    /** @throws ValidationException */
    public function verify(string $code): void
    {
        $phone = $this->pendingPhone();
        $guest = $phone ? $this->guestWithTickets($phone) : null;

        try {
            if (! $guest) {
                Hash::make($code); // takes as long as checking a real code

                throw ValidationException::withMessages([]);
            }

            $this->otps->verify($guest, OtpPurpose::MyTicket, $code);
        } catch (ValidationException) {
            throw ValidationException::withMessages([
                'code' => 'That code is wrong or has expired. After '.config('messaging.otp.max_attempts').' wrong tries, wait '.config('messaging.otp.lock_minutes').' minutes before trying again.',
            ]);
        }

        $this->forget();
        session([self::VERIFIED => ['guest' => $guest->id, 'until' => now()->addMinutes(self::MINUTES)->timestamp]]);
    }

    public function forget(): void
    {
        session()->forget([self::PENDING, self::VERIFIED]);
    }

    public function resendWait(): int
    {
        $readyAt = session(self::PENDING.'.sent_at', 0) + config('messaging.otp.my_ticket.resend_seconds');

        return max(0, $readyAt - now()->timestamp);
    }

    /** Null everywhere except local development. */
    public function developmentCode(): ?string
    {
        $guest = $this->guestWithTickets($this->pendingPhone());

        return $guest ? $this->otps->developmentCode($this->otps->latest($guest, OtpPurpose::MyTicket)) : null;
    }

    private function guestWithTickets(?string $phone): ?Guest
    {
        return $phone ? Guest::whereHas('tickets')->firstWhere('phone_e164', $phone) : null;
    }

    private function ensureUnderLimits(string $phone, ?string $ip): void
    {
        $limits = [
            "my-ticket-to:{$phone}" => config('messaging.otp.max_per_destination_hour'),
            "my-ticket-ip:{$ip}" => config('messaging.otp.max_per_ip_hour'),
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                throw ValidationException::withMessages([
                    $this->pendingPhone() ? 'code' : 'phone' => "Too many codes requested. Try again in {$minutes} ".str('minute')->plural($minutes).'.',
                ]);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }
    }
}
