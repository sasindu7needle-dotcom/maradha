<?php

use App\Enums\GallerySource;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\LineupArtist;
use App\Models\Reservation;
use App\Models\TicketType;

beforeEach(function () {
    $this->travelTo('2026-12-13 12:00:00');
    config(['event.date' => '2026-12-24', 'event.start_time' => '18:00', 'event.capacity' => null]);
});

test('the page is only the hero, the ticket pop-up and the footer', function () {
    LineupArtist::factory()->create(['name' => 'DJ Test']);
    Faq::factory()->create(['question' => 'Is there parking?']);
    GalleryImage::factory()->create();

    $page = $this->get('/')->assertOk()
        ->assertSee(['id="tickets"', 'id="contact"', "Tickets aren't on sale yet"], false)
        ->assertDontSee(['DJ Test', 'Is there parking?']);
    foreach (['event', 'lineup', 'gallery', 'venue', 'faq'] as $section) {
        $page->assertDontSee("id=\"{$section}\"", false)->assertDontSee("#{$section}\"", false);
    }
});

test('tickets on sale appear, and hidden ones do not', function () {
    TicketType::factory()->create(['name' => 'Gold Pass', 'price' => 750_000]);
    TicketType::factory()->create(['name' => 'Secret Pass', 'is_active' => false]);

    $this->get('/')->assertSee(['Gold Pass', 'LKR 7,500'])->assertDontSee('Secret Pass');
});

test('party photos lead the slideshow and hotel photos are the fallback', function () {
    $hotel = GalleryImage::factory()->create(['source' => GallerySource::Hotel, 'in_hero' => true]);
    expect($this->get('/')->viewData('hero')->modelKeys())->toBe([$hotel->id]);

    $party = GalleryImage::factory()->create(['in_hero' => true]);
    expect($this->get('/')->viewData('hero')->modelKeys())->toBe([$party->id]);
});

test('the event artwork opens the slideshow and photos follow it', function () {
    $this->get('/')->assertSee(['hero-desktop-1672.webp', 'hero-mobile-941.webp', 'slideshow(1)'], false)
        ->assertDontSee('Pause slideshow');

    GalleryImage::factory()->create(['in_hero' => true]);
    $this->get('/')->assertSee(['slideshow(2)', 'Pause slideshow'], false);
});

test('availability reports each state', function () {
    $open = TicketType::factory()->create(['slug' => 'open', 'quota' => 10]);
    Reservation::factory()->for($open)->paid()->create(['quantity' => 3]);
    Reservation::factory()->for($open)->expired()->create(['quantity' => 3]);
    $full = TicketType::factory()->create(['slug' => 'full', 'quota' => 2]);
    Reservation::factory()->for($full)->create(['quantity' => 2]);
    TicketType::factory()->create(['slug' => 'later', 'sale_starts_at' => now()->addDay()]);
    TicketType::factory()->create(['slug' => 'ended', 'sale_ends_at' => now()->subDay()]);
    TicketType::factory()->create(['slug' => 'hidden', 'is_active' => false]);

    $this->getJson('/availability')->assertOk()->assertExactJson([
        'left' => 7,
        'types' => [
            'open' => ['state' => 'available', 'left' => 7],
            'full' => ['state' => 'sold_out', 'left' => 0],
            'later' => ['state' => 'upcoming', 'left' => 100],
            'ended' => ['state' => 'closed', 'left' => 100],
        ],
    ]);
});

test('venue capacity limits sales even when quotas allow more', function () {
    config(['event.capacity' => 5]);
    $type = TicketType::factory()->create(['slug' => 'open', 'quota' => 100]);
    TicketType::factory()->create(['slug' => 'other', 'quota' => 100]);
    Reservation::factory()->for($type)->paid()->create(['quantity' => 3]);

    $this->getJson('/availability')
        ->assertJson(['left' => 2, 'types' => ['open' => ['left' => 2], 'other' => ['left' => 2]]]);
});

test('sales close when the party starts', function () {
    TicketType::factory()->create(['slug' => 'open']);
    $this->travelTo('2026-12-24 18:00:01');

    $this->getJson('/availability')->assertJson(['left' => 0, 'types' => ['open' => ['state' => 'closed']]]);
    $this->get('/')->assertOk()->assertDontSee('role="timer"', false);
});

test('terms say they are pending until the hotel provides them', function () {
    $this->get('/terms')->assertOk()->assertSee('will be published here');

    config(['event.terms' => 'Tickets are <b>final</b>.']);
    $this->get('/terms')->assertSee('Tickets are <b>final</b>.')->assertDontSee('will be published here');
});

test('the reserve page opens', function () {
    $this->get('/reserve?ticket=standard')->assertOk();
});
