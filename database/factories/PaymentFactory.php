<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'gateway' => 'mock',
            'gateway_ref' => 'MOCK-'.fake()->unique()->bothify('########'),
            'amount' => fn (array $attributes) => Reservation::find($attributes['reservation_id'])->total,
            'status' => PaymentStatus::Pending,
            'method' => PaymentMethod::Card,
        ];
    }

    public function failed(): static
    {
        return $this->state(['status' => PaymentStatus::Failed, 'payload' => ['reason' => 'card_declined']]);
    }
}
