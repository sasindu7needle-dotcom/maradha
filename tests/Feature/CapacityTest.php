<?php

use App\Enums\ReservationStatus;
use App\Models\PromoCode;
use App\Models\Reservation;
use App\Models\TicketType;

test('only paid bookings and live holds use up seats', function () {
    $type = TicketType::factory()->create(['quota' => 20]);
    $booking = Reservation::factory()->for($type)->state(['quantity' => 2]);

    $booking->paid()->create();
    $booking->create();
    $booking->pendingPayment()->create();
    expect($type->remaining())->toBe(14);

    $booking->expired()->create();
    $booking->cancelled()->create();
    $booking->refunded()->create();
    // A lapsed hold frees its seats at once, before the cleanup command runs.
    $booking->create(['hold_expires_at' => now()->subSecond()]);
    expect($type->remaining())->toBe(14);
});

test('remaining seats never go below zero when a quota is lowered', function () {
    $type = TicketType::factory()->create(['quota' => 1]);
    Reservation::factory()->for($type)->paid()->create(['quantity' => 4]);

    expect($type->remaining())->toBe(0);
});

test('ticket types are on sale only inside their window', function () {
    $type = TicketType::factory()->make();
    expect($type->isOnSale())->toBeTrue();

    expect($type->fill(['sale_starts_at' => now()->addHour()])->isOnSale())->toBeFalse();
    expect($type->fill(['sale_starts_at' => null, 'sale_ends_at' => now()->subHour()])->isOnSale())->toBeFalse();
    expect($type->fill(['sale_ends_at' => null, 'is_active' => false])->isOnSale())->toBeFalse();
});

test('promo discounts are whole cents and never exceed the price', function () {
    expect(PromoCode::factory()->make(['value' => 15])->discountOn(333_333))->toBe(49_999)
        ->and(PromoCode::factory()->fixed(100_000)->make()->discountOn(500_000))->toBe(100_000)
        ->and(PromoCode::factory()->fixed(900_000)->make()->discountOn(500_000))->toBe(500_000);
});

test('a promo code stops at its limit, and an expired booking gives the use back', function () {
    $promo = PromoCode::factory()->create(['usage_limit' => 1]);
    $booking = Reservation::factory()->for($promo)->create();
    expect($promo->isUsable())->toBeFalse();

    $booking->forceFill(['status' => ReservationStatus::Expired])->save();
    expect($promo->isUsable())->toBeTrue();
});

test('a guest cannot set the price or status of a booking through form input', function () {
    $fillable = (new Reservation)->getFillable();

    expect($fillable)->not->toContain('status', 'total', 'unit_price', 'discount', 'hold_expires_at', 'guest_id');
});
