<?php

namespace App\Http\Middleware;

use App\Models\Concerns\BelongsToParty;
use App\Models\Payment;
use App\Services\EventDetails;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Stops one party's admin pages from opening or changing the other's records. */
class EnsureSameParty
{
    public function __construct(private EventDetails $event) {}

    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->route()->parameters() as $record) {
            $record = $record instanceof Payment ? $record->reservation : $record;

            if ($record instanceof Model && in_array(BelongsToParty::class, class_uses_recursive($record), true)) {
                abort_if($record->event !== $this->event->party(), 404);
            }
        }

        return $next($request);
    }
}
