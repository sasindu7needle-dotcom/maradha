<?php

namespace App\Services;

use App\Enums\Party;
use App\Models\LineupArtist;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

/**
 * The single place the app reads event details from.
 *
 * Values come from config/event.php, and a row in the `settings` table with
 * the same key overrides them.
 *
 * It speaks for one party at a time: the one in the page's address (SetParty). Code
 * that holds a booking or a ticket must ask for(that booking's party) instead,
 * because payments, queued jobs and the gate have no such address.
 */
class EventDetails
{
    /** Details the organiser still has to provide before sales can open. */
    private const REQUIRED = [
        'date' => 'Event date',
        'start_time' => 'Start time',
        'end_time' => 'End time',
        'lineup' => 'Lineup',
        'capacity' => 'Capacity',
        'terms' => 'Terms and refund policy',
    ];

    /** One answer for the whole site, kept with the Christmas party. */
    private const SITE_WIDE = ['otp_channel', 'email_fallback'];

    /** The hotel's own details: the other parties use Christmas's unless they set their own. */
    private const SHARED = [
        'venue', 'venue_short', 'hotel_tagline', 'contact_phone', 'contact_whatsapp', 'contact_email',
        'social_facebook', 'social_instagram', 'social_tiktok',
    ];

    private Party $party = Party::Christmas;

    /** @var array<string, array<string, ?string>>|null Overrides by party, loaded once per request or job */
    private ?array $overrides = null;

    public function party(): Party
    {
        return $this->party;
    }

    /** Changes which party the rest of this request is about. */
    public function use(Party $party): void
    {
        $this->party = $party;
    }

    /** The details of one party, without changing the request's. */
    public function for(Party $party): self
    {
        $this->load();
        $details = clone $this;
        $details->party = $party;

        return $details;
    }

    /**
     * Runs something that reads the request's party, such as drawing a view, for another one.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function during(Party $party, callable $callback): mixed
    {
        $before = $this->party;
        $this->party = $party;

        try {
            return $callback();
        } finally {
            $this->party = $before;
        }
    }

    /** The party the gate is working for: the one that is on, or else the next one. */
    public function atGate(): Party
    {
        $parties = collect(Party::cases())->sortBy(fn (Party $party) => $this->for($party)->day()?->timestamp ?? PHP_INT_MAX);

        return $parties->first(fn (Party $party) => $this->for($party)->ticketsValidUntil()->isFuture(), $parties->last());
    }

    /** This party's own version of a page, or the shared one if there is only one. */
    public function routeName(string $name): string
    {
        $own = $this->party->routePrefix().$name;

        return Route::has($own) ? $own : $name;
    }

    /** Like route(), for this party. Links to anything guests book or admins manage must use it. */
    public function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route($this->routeName($name), $parameters, $absolute);
    }

    /** Forget loaded overrides. Called whenever a Setting is saved or deleted. */
    public function refresh(): void
    {
        $this->overrides = null;
    }

    /** A blank value counts as "not set" so the default is used instead. */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->load();
        $own = $this->overrides[$this->keeper($key)->value] ?? [];

        $value = array_key_exists($key, $own) ? $own[$key] : config($this->keeper($key)->config($key));

        if ($value === null || $value === '') {
            return $this->inherits($key) ? $this->for(Party::Christmas)->get($key, $default) : $default;
        }

        return $value;
    }

    /** The party whose settings hold this key. */
    public function keeper(string $key): Party
    {
        return in_array($key, self::SITE_WIDE, true) ? Party::Christmas : $this->party;
    }

    private function load(): void
    {
        $this->overrides ??= Setting::all()->groupBy('event')->map->pluck('value', 'key')->toArray();
    }

    private function inherits(string $key): bool
    {
        return $this->party !== Party::Christmas && in_array($key, self::SHARED, true);
    }

    /** The value without this party's own setting, as the settings form would send it. */
    public function default(string $key): string
    {
        $value = match ($key) {
            'otp_channel', 'email_fallback' => config("messaging.{$key}"),
            default => config($this->party->config($key)) ?? ($this->inherits($key) ? $this->for(Party::Christmas)->get($key) : null),
        };

        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    /** Stores an admin's answer. Only differences from .env are kept, so a later change there still counts. */
    public function save(string $key, string $value): void
    {
        $setting = ['event' => $this->keeper($key), 'key' => $key];

        $value === '' || $value === $this->default($key)
            ? Setting::where($setting)->get()->each->delete()
            : Setting::updateOrCreate($setting, ['value' => $value]);
    }

    /** An on/off setting. */
    public function flag(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOL);
    }

    public function name(): string
    {
        return $this->get('name', $this->party->label().' Party');
    }

    public function capacity(): ?int
    {
        $capacity = $this->get('capacity');

        return $capacity === null ? null : (int) $capacity;
    }

    public function startsAt(): ?CarbonImmutable
    {
        return $this->at('start_time');
    }

    /** Midnight at the start of the event's day. */
    public function day(): ?CarbonImmutable
    {
        $date = $this->get('date');

        return $date ? CarbonImmutable::parse($date, config('app.timezone'))->startOfDay() : null;
    }

    /** Parties run past midnight: an end time before the start is the next day. */
    public function endsAt(): ?CarbonImmutable
    {
        $start = $this->startsAt();
        $end = $this->at('end_time');

        return $start && $end && $end->lessThanOrEqualTo($start) ? $end->addDay() : $end;
    }

    /** Ticket links stop working after this: the end of the event, or the day after it starts. */
    public function ticketsValidUntil(): CarbonImmutable
    {
        return $this->endsAt() ?? $this->startsAt()?->addDay() ?? $this->day()?->addDays(2) ?? CarbonImmutable::now()->addMonths(2);
    }

    /** @return array<string, string> key => label of every detail still missing */
    public function missing(): array
    {
        return array_filter(
            self::REQUIRED,
            fn (string $key) => $this->get($key) === null
                && ! ($key === 'lineup' && LineupArtist::forParty($this->party)->visible()->exists()),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function at(string $timeKey): ?CarbonImmutable
    {
        $date = $this->get('date');
        $time = $this->get($timeKey);

        return $date && $time
            ? CarbonImmutable::parse("{$date} {$time}", config('app.timezone'))
            : null;
    }
}
