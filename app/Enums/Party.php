<?php

namespace App\Enums;

/**
 * The parties this site sells tickets for. Each has its own ticket types, bookings,
 * settings and content (their `event` column). Guests and staff are shared.
 *
 * To add one: a case here, its defaults in config/event.php, and its templates in
 * config/messaging.php. Its pages and admin panel follow from the routes.
 */
enum Party: string
{
    case Christmas = 'christmas';
    case NewYear = 'new_year';

    /** Its part of every address. Christmas came first and has the plain ones. */
    public function path(): string
    {
        return match ($this) {
            self::Christmas => '',
            self::NewYear => 'new-year',
        };
    }

    /** Goes before the name of each of its routes. */
    public function routePrefix(): string
    {
        return $this === self::Christmas ? '' : $this->path().'.';
    }

    /** Where its details are in the config. */
    public function config(string $key): string
    {
        return $this === self::Christmas ? "event.{$key}" : "event.{$this->value}.{$key}";
    }

    /** The name Meta knows a message by. Their text names the party, so each has its own. */
    public function template(string $template): string
    {
        return config('messaging.whatsapp.templates.'.($this === self::Christmas ? '' : "{$this->value}_").$template);
    }

    public function referencePrefix(): string
    {
        return config($this->config('reference_prefix'));
    }

    /** Short name for the admin panel, where both appear side by side. */
    public function label(): string
    {
        return match ($this) {
            self::Christmas => 'Christmas',
            self::NewYear => 'New Year',
        };
    }
}
