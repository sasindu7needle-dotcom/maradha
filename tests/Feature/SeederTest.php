<?php

use App\Models\Checkin;
use App\Models\Faq;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['gallery.past_events_path' => '/none', 'gallery.hotel_path' => '/none']);
});

test('development gets 30 consistent demo bookings, however often it is seeded', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Reservation::count())->toBe(30)
        ->and(TicketType::count())->toBe(6)
        ->and(User::count())->toBe(3)
        ->and(Reservation::where('status', 'paid')->doesntHave('ticket')->count())->toBe(0)
        ->and(Reservation::where('status', '!=', 'paid')->whereHas('payments', fn ($q) => $q->where('status', 'paid'))->count())->toBe(0)
        ->and(Payment::where('method', 'complimentary')->sole()->amount)->toBe(0)
        ->and(Checkin::count())->toBe(5);
});

test('production gets no demo logins, sample prices or bookings', function () {
    $this->app['env'] = 'production';

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0)
        ->and(TicketType::count())->toBe(0)
        ->and(Reservation::count())->toBe(0)
        ->and(Faq::count())->toBe(9);
});

test('unconfirmed answers stay hidden from guests', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Faq::visible()->where('answer', 'like', '%confirmed by%')->count())->toBe(0)
        ->and(Faq::visible()->count())->toBe(6);
});
