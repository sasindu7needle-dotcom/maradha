<?php

namespace Database\Factories;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\Guest;
use App\Models\OtpCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The code is 123456.
 *
 * @extends Factory<OtpCode>
 */
class OtpCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            'destination' => fn (array $attributes) => Guest::find($attributes['guest_id'])->phone_e164,
            'channel' => OtpChannel::Log,
            'purpose' => OtpPurpose::Reservation,
            'code_hash' => '123456',
            'expires_at' => now()->addMinutes(10),
        ];
    }
}
