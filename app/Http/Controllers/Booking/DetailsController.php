<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\DetailsRequest;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Services\Availability;
use App\Services\BookingService;
use App\Services\BookingSession;
use App\Support\PhoneNumber;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Step 3: who is coming, and which ticket. */
class DetailsController extends Controller
{
    public function __construct(private BookingSession $session) {}

    public function create(Request $request, Availability $availability): View
    {
        $reservation = $this->reservation();
        $states = $availability->snapshot()['types'];
        $own = $reservation->hasLiveHold() ? $reservation : null;

        // Seats this booking already holds count as available to it.
        $tickets = TicketType::forParty($reservation->event)->visible()->get()->map(function (TicketType $type) use ($states, $own) {
            $left = $states[$type->slug]['left'] + ($own?->ticket_type_id === $type->id ? $own->quantity : 0);

            return [
                'slug' => $type->slug,
                'name' => $type->name,
                'price' => $type->price,
                'max' => min($type->max_per_booking, $left),
                'available' => $left > 0 && in_array($states[$type->slug]['state'], ['available', 'sold_out'], true),
            ];
        });

        $wanted = $request->query('ticket') ?? $reservation->ticketType?->slug;
        $selected = $tickets->where('available', true)->firstWhere('slug', $wanted) ?? $tickets->firstWhere('available', true);

        return view('booking.details', [
            'reservation' => $reservation,
            'guest' => $reservation->guest,
            'phone' => PhoneNumber::display($reservation->guest->phone_e164),
            'tickets' => $tickets->values(),
            'selected' => $selected['slug'] ?? null,
        ]);
    }

    public function store(DetailsRequest $request, BookingService $bookings): RedirectResponse
    {
        $bookings->hold($this->reservation(), $request->validated());

        return $this->toRoute('reserve.payment');
    }

    private function reservation(): Reservation
    {
        $reservation = $this->session->current();

        if (! $reservation?->verified_at || ! $reservation->isOpen()) {
            throw new HttpResponseException($this->toRoute($this->session->route($reservation)));
        }

        return $reservation;
    }
}
