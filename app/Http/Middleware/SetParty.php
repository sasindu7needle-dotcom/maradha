<?php

namespace App\Http\Middleware;

use App\Enums\Party;
use App\Services\EventDetails;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Tells the rest of the app which party this page is about, from its address. */
class SetParty
{
    public function __construct(private EventDetails $event) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->event->use(collect(Party::cases())->first(
            fn (Party $party) => $party->routePrefix() !== '' && $request->routeIs($party->routePrefix().'*'),
            Party::Christmas,
        ));

        return $next($request);
    }
}
