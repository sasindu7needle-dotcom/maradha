<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CheckinMethod;
use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Services\EventDetails;
use App\Services\GateActivity;
use App\Services\Stats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The door, live. The page fetches its own list again every few seconds. */
class CheckinController extends Controller
{
    public function __invoke(Request $request, Stats $stats, GateActivity $activity, EventDetails $event): View
    {
        $overrides = $request->query('show') === 'overrides';

        return view($request->boolean('live') ? 'admin.checkins.live' : 'admin.checkins.index', [
            'checkins' => Checkin::with('ticket.reservation.guest', 'ticket.reservation.ticketType', 'gatekeeper', 'approver')
                ->forParty($event->party())
                ->when($overrides, fn ($query) => $query->where('method', CheckinMethod::Override))
                ->latest('id')->paginate(50)->withQueryString(),
            'gates' => $stats->gates(),
            'totals' => $activity->totals(),
            'overrides' => $overrides,
        ]);
    }
}
