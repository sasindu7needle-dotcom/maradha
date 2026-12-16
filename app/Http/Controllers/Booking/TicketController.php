<?php

namespace App\Http\Controllers\Booking;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Messaging\ChannelFactory;
use App\Services\BookingSession;
use App\Services\TicketPdf;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Step 5: paid, and here is the ticket. */
class TicketController extends Controller
{
    public function __invoke(BookingSession $session, TicketPdf $pdf, ChannelFactory $channels): View|RedirectResponse
    {
        $reservation = $session->current();

        if ($reservation?->status !== ReservationStatus::Paid) {
            return $this->toRoute($session->route($reservation));
        }

        $ticket = $reservation->ticket->setRelation('reservation', $reservation);

        return view('booking.ticket', [
            'ticket' => $ticket,
            'reservation' => $reservation,
            'pdf' => $pdf,
            'phone' => $channels->emailOnly() ? null : PhoneNumber::display($reservation->guest->phone_e164),
        ]);
    }
}
