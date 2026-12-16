<?php

namespace App\Http\Controllers\Booking;

use App\Enums\OtpPurpose;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\PhoneRequest;
use App\Messaging\ChannelFactory;
use App\Models\TicketType;
use App\Services\Availability;
use App\Services\BookingService;
use App\Services\BookingSession;
use App\Services\EventDetails;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Step 1: the WhatsApp number. */
class PhoneController extends Controller
{
    public function __construct(private BookingSession $session, private Availability $availability, private EventDetails $event) {}

    public function create(Request $request, ChannelFactory $channels): View|RedirectResponse
    {
        $ticket = $request->string('ticket')->toString();
        $reservation = $this->session->current();

        // Already verified: carry on where they left off, with the newly chosen ticket.
        if ($reservation?->verified_at && $reservation->status !== ReservationStatus::Paid) {
            return $ticket
                ? $this->toRoute('reserve.details', ['ticket' => $ticket])
                : $this->toRoute($this->session->route($reservation));
        }

        return view('booking.phone', [
            'ticket' => TicketType::forParty($this->event->party())->visible()->firstWhere('slug', $ticket),
            'quantity' => max(1, $request->integer('quantity', 1)),
            'emailOnly' => $channels->emailOnly(),
            'onSale' => $this->availability->snapshot()['left'] > 0,
            'countries' => PhoneNumber::countryOptions(),
        ]);
    }

    public function store(PhoneRequest $request, BookingService $bookings, OtpService $otps, ChannelFactory $channels): RedirectResponse
    {
        if ($this->availability->snapshot()['left'] < 1) {
            throw ValidationException::withMessages(['phone' => 'Tickets are not on sale at the moment.']);
        }

        // If no code can be sent, no empty booking is left behind.
        $reservation = DB::transaction(function () use ($request, $bookings, $otps, $channels) {
            $reservation = $bookings->start(
                $request->e164,
                TicketType::forParty($this->event->party())->visible()->firstWhere('slug', $request->input('ticket')),
                $request->integer('quantity', 1),
            );

            $email = $channels->emailOnly() ? mb_strtolower($request->validated('email')) : null;

            if ($email) {
                $bookings->ensureEmailMayVerify($reservation->guest, $email);
            }

            // Coming back to this step within a minute uses the code already on its way.
            if (! $otps->justSent($reservation->guest, OtpPurpose::Reservation, $email)) {
                $otps->send($reservation->guest, OtpPurpose::Reservation, $request->ip(), $email, field: 'phone');
            }

            return $reservation;
        });

        $this->session->start($reservation);

        return $this->toRoute('reserve.verify');
    }

    /** "Change number" and "Start again". */
    public function restart(): RedirectResponse
    {
        $this->session->forget();

        return $this->toRoute('reserve');
    }
}
