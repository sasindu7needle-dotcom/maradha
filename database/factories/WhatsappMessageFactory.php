<?php

namespace Database\Factories;

use App\Enums\MessageStatus;
use App\Models\Guest;
use App\Models\WhatsappMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WhatsappMessage> */
class WhatsappMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            'phone_e164' => fn (array $attributes) => Guest::find($attributes['guest_id'])->phone_e164,
            'template' => 'maradha_otp',
            'purpose' => 'otp',
            'wamid' => 'wamid.'.fake()->unique()->sha1(),
            'status' => MessageStatus::Sent,
            'sent_at' => now(),
        ];
    }
}
