<?php

namespace App\Http\Controllers\Gate;

use App\Http\Controllers\Controller;
use App\Services\EventDetails;
use App\Services\GateActivity;
use App\Support\TicketReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The gate's first screen: find a ticket, and see how the evening is going. */
class GateController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(Request $request, GateActivity $activity): View
    {
        return view('gate.index', $this->activityData($request, $activity));
    }

    /** The same figures on their own, fetched every few seconds. */
    public function activity(Request $request, GateActivity $activity): View
    {
        return view('gate.activity', $this->activityData($request, $activity));
    }

    public function lookup(Request $request): RedirectResponse
    {
        $tonight = $this->event->atGate();
        $typed = (string) $request->input('reference');
        $reference = TicketReference::normalize($typed, $tonight);
        $ticket = TicketReference::find($typed, $tonight);

        return $ticket
            ? redirect()->route('gate.ticket', $ticket->token)
            : back()->withInput()->withErrors(['reference' => $reference
                ? "There is no ticket {$reference}. Check it with the guest."
                : 'A reference has 8 letters and numbers after '.$tonight->referencePrefix().'.']);
    }

    /** @return array<string, mixed> */
    private function activityData(Request $request, GateActivity $activity): array
    {
        $this->event->use($this->event->atGate());

        return ['totals' => $activity->totals(), 'recent' => $activity->recent($request->user())];
    }
}
