<?php

namespace App\Providers;

use App\Services\EventDetails;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped, not singleton: long-running queue workers must see new settings.
        $this->app->scoped(EventDetails::class);
    }

    public function boot(): void
    {
        // Catch lazy loading, silently discarded attributes etc. before production.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        // migrate:fresh and db:wipe would delete every booking.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Uptime monitors call /up: it must fail when the database is down.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));

        // Every view can use $event without its controller passing it.
        View::composer('*', fn (ViewContract $view) => $view->with('event', app(EventDetails::class)));

        View::composer('components.layouts.public', fn (ViewContract $view) => $view->with('links', [
            'Tickets' => '#tickets',
            'Contact' => '#contact',
        ]));
    }
}
