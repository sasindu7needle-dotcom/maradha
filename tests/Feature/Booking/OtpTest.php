<?php

use App\Enums\OtpPurpose;
use App\Jobs\SendOtp;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Services\OtpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config(['messaging.otp_channel' => 'log', 'messaging.otp.max_per_ip_hour' => 100]);
    $this->guest = Guest::factory()->create();
    $this->otps = app(OtpService::class);
});

function sendCode(?string $ip = '10.0.0.1', OtpPurpose $purpose = OtpPurpose::Reservation): string
{
    $otp = test()->otps->send(test()->guest, $purpose, $ip);

    return Cache::get("dev-otp:{$otp->id}");
}

function tryCode(string $code, OtpPurpose $purpose = OtpPurpose::Reservation): string
{
    try {
        test()->otps->verify(test()->guest, $purpose, $code);

        return 'ok';
    } catch (ValidationException $e) {
        return $e->validator->errors()->first();
    }
}

/** A six-digit code that is certainly not the right one. */
function wrong(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

test('a code works once', function () {
    $code = sendCode();

    expect(tryCode($code))->toBe('ok')
        ->and(tryCode($code))->toContain('expired');
});

test('a code only works for what it was sent for', function () {
    $code = sendCode(purpose: OtpPurpose::MyTicket);

    expect(tryCode($code, OtpPurpose::GateCheckin))->toContain('expired')
        ->and(tryCode($code, OtpPurpose::MyTicket))->toBe('ok');
});

test('codes expire after their own lifetime', function (OtpPurpose $purpose, int $minutes) {
    $code = sendCode(purpose: $purpose);
    $this->travel($minutes)->minutes();
    $this->travel(1)->seconds();

    expect(tryCode($code, $purpose))->toContain('expired');
})->with([[OtpPurpose::Reservation, 10], [OtpPurpose::GateCheckin, 5]]);

test('five wrong codes lock for 15 minutes, even with the right code or a new one', function () {
    $code = sendCode();

    foreach (range(1, 4) as $try) {
        expect(tryCode(wrong($code)))->toContain('not right');
    }
    expect(tryCode(wrong($code)))->toContain('Too many wrong codes')
        ->and(tryCode($code))->toContain('Too many wrong codes');

    $this->travel(2)->minutes();
    expect(fn () => sendCode())->toThrow(ValidationException::class);

    $this->travel(14)->minutes();
    expect(tryCode(sendCode()))->toBe('ok');
});

test('a new code replaces the old one', function () {
    $old = sendCode();
    $this->travel(61)->seconds();
    $new = sendCode();

    expect($old === $new ? 'same by chance' : tryCode($old))->not->toBe('ok')
        ->and(tryCode($new))->toBe('ok');
});

test('resending has to wait, for less time at the gate', function () {
    sendCode();
    sendCode(purpose: OtpPurpose::GateCheckin);
    $this->travel(31)->seconds();

    sendCode(purpose: OtpPurpose::GateCheckin);
    expect(fn () => sendCode())->toThrow(ValidationException::class, 'Please wait');
});

test('sends are limited per number each hour', function () {
    foreach (range(1, 5) as $i) {
        sendCode("10.0.0.{$i}");
        $this->travel(61)->seconds();
    }

    expect(fn () => sendCode('10.0.0.9'))->toThrow(ValidationException::class, 'Too many codes requested');

    $this->travel(1)->hours();
    expect(tryCode(sendCode()))->toBe('ok');
});

test('sends are limited per address each hour', function () {
    config(['messaging.otp.max_per_ip_hour' => 2]);

    foreach (range(1, 2) as $i) {
        $this->guest = Guest::factory()->create();
        sendCode();
    }

    $this->guest = Guest::factory()->create();
    expect(fn () => sendCode())->toThrow(ValidationException::class, 'Too many codes requested');
});

test('the plain code is never stored, not even in the queue', function () {
    config(['messaging.otp_channel' => 'whatsapp', 'queue.default' => 'database']);
    $otp = $this->otps->send($this->guest, OtpPurpose::Reservation, '10.0.0.1');
    SendOtp::dispatch($otp, '987654');

    $jobs = DB::table('jobs')->pluck('payload')->implode(' ');
    expect(DB::table('jobs')->count())->toBe(2)
        ->and($jobs)->not->toContain('987654')
        ->and($otp->getRawOriginal('code_hash'))->toStartWith('$2y$')
        ->and(Cache::get("dev-otp:{$otp->id}"))->toBeNull();
});

test('the log channel refuses to run in production', function () {
    $this->app['env'] = 'production';

    sendCode();
})->throws(LogicException::class);

test('old codes are pruned', function () {
    OtpCode::factory()->create(['created_at' => now()->subDays(31)]);
    $recent = OtpCode::factory()->create();

    $this->artisan('otp:prune')->assertSuccessful();

    expect(OtpCode::pluck('id')->all())->toBe([$recent->id]);
});
