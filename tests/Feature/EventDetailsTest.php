<?php

use App\Models\LineupArtist;
use App\Models\Setting;
use App\Services\EventDetails;

beforeEach(function () {
    config([
        'event.name' => 'Christmas Party',
        'event.date' => '2026-12-24',
        'event.start_time' => '18:00',
        'event.end_time' => null,
        'event.capacity' => null,
        'event.lineup' => null,
    ]);
    $this->event = app(EventDetails::class);
});

test('start time is in Colombo time', function () {
    expect($this->event->startsAt()->toIso8601String())->toBe('2026-12-24T18:00:00+05:30');
});

test('an end time after midnight falls on the next day', function () {
    config(['event.end_time' => '01:00']);
    expect($this->event->endsAt()->toDateTimeString())->toBe('2026-12-25 01:00:00');

    config(['event.end_time' => '23:30']);
    expect($this->event->endsAt()->toDateTimeString())->toBe('2026-12-24 23:30:00');
});

test('blank details are reported as missing, not guessed', function () {
    config(['event.capacity' => '']);

    expect($this->event->capacity())->toBeNull()
        ->and($this->event->endsAt())->toBeNull()
        ->and($this->event->missing())->toHaveKeys(['end_time', 'capacity'])->not->toHaveKey('date');
});

test('the home page works with and without a confirmed date', function () {
    $this->get('/')->assertOk()->assertSee('Christmas Party')->assertSee('December');

    config(['event.date' => null]);
    $this->get('/')->assertOk()->assertDontSee('December');
});

test('an admin setting overrides the config straight away', function () {
    expect($this->event->capacity())->toBeNull();

    $setting = Setting::create(['key' => 'capacity', 'value' => '240']);
    expect($this->event->capacity())->toBe(240);

    $setting->update(['value' => '']);
    expect($this->event->capacity())->toBeNull();

    $setting->delete();
    config(['event.capacity' => 200]);
    expect($this->event->capacity())->toBe(200);
});

test('a lineup added in the admin panel counts as the lineup', function () {
    expect($this->event->missing())->toHaveKey('lineup');

    LineupArtist::factory()->create();

    expect($this->event->missing())->not->toHaveKey('lineup');
});
