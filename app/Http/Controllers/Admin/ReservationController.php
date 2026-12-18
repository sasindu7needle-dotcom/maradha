<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GuestRequest;
use App\Http\Requests\Admin\ManualBookingRequest;
use App\Jobs\SendCancellation;
use App\Messaging\ChannelFactory;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Services\BookingService;
use App\Services\EventDetails;
use App\Services\TicketDelivery;
use App\Services\TicketPdf;
use App\Services\Timeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private BookingService $bookings, private TicketDelivery $delivery, private EventDetails $event) {}

    public function index(Request $request): View
    {
        return view('admin.reservations.index', [
            'reservations' => Reservation::with('guest', 'ticketType', 'ticket')->forParty($this->event->party())->filter($request->query())->latest('id')->paginate(25)->withQueryString(),
            'types' => TicketType::forParty($this->event->party())->sorted()->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.reservations.create', ['types' => TicketType::forParty($this->event->party())->sorted()->get()]);
    }

    /** A walk-in or VIP: the ticket exists as soon as this is saved. */
    public function store(ManualBookingRequest $request): RedirectResponse
    {
        $ticket = $this->bookings->createManual($request->validated(), $request->user());

        if ($request->boolean('send')) {
            $this->delivery->send($ticket);
        }

        return $this->toRoute('admin.reservations.show', $ticket->reservation)->with('status', "Ticket {$ticket->reference} is ready.");
    }

    public function show(Reservation $reservation, Timeline $timeline, ChannelFactory $channels): View
    {
        $reservation->load('guest', 'ticketType', 'ticket', 'payments', 'notes.user', 'promoCode', 'creator');

        return view('admin.reservations.show', [
            'reservation' => $reservation,
            'guest' => $reservation->guest,
            'ticket' => $reservation->ticket,
            'timeline' => $timeline->for($reservation),
            'whatsAppOff' => $channels->emailOnly(),
        ]);
    }

    public function update(GuestRequest $request, Reservation $reservation): RedirectResponse
    {
        $details = $request->validated();
        $guest = $reservation->guest;

        if ($details['phone_e164'] && Guest::where('phone_e164', $details['phone_e164'])->whereKeyNot($guest->id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Another guest already uses this number.']);
        }

        DB::transaction(function () use ($details, $guest, $reservation) {
            $guest->forceFill(['name' => $details['name'], 'email' => $details['email'], 'phone_e164' => $details['phone_e164']]);

            // A new number or address hasn't been proven by anyone yet.
            foreach (['phone_e164' => 'phone_verified_at', 'email' => 'email_verified_at'] as $field => $proof) {
                if ($guest->isDirty($field)) {
                    $guest->{$proof} = null;
                }
            }

            $guest->save();
            $reservation->update(['special_requests' => $details['special_requests'] ?? null, 'additional_guests' => $details['additional_guests'] ?: null]);
        });

        return back()->with('status', 'Details saved. Send the ticket again if the name changed.');
    }

    public function resend(Request $request, Reservation $reservation): RedirectResponse
    {
        $by = $request->validate(['by' => ['required', 'in:whatsapp,email']])['by'];
        $ticket = $this->ticket($reservation);

        $by === 'email' ? $this->delivery->sendByEmail($ticket) : $this->delivery->sendOnWhatsApp($ticket);
        activity()->performedOn($reservation)->log('Sent the ticket again '.($by === 'email' ? 'by email' : 'on WhatsApp'));

        return back()->with('status', 'The ticket is on its way. The timeline shows when it has been delivered.');
    }

    public function pdf(Reservation $reservation, TicketPdf $pdf): RedirectResponse
    {
        return redirect($pdf->downloadUrl($this->ticket($reservation)));
    }

    /** Cancels, or marks as refunded. Neither sends any money. */
    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $refunded = $request->boolean('refunded');
        $this->bookings->cancel($reservation, $refunded);

        if ($request->boolean('notify') && $reservation->guest->email) {
            SendCancellation::dispatch($reservation, $refunded);
        }

        return back()->with('status', $refunded ? 'Marked as refunded. The ticket no longer works.' : 'Booking cancelled. The ticket no longer works and the seats are free.');
    }

    /** Clears out test bookings. */
    public function destroy(Reservation $reservation): RedirectResponse
    {
        $label = trim(($reservation->ticket?->reference ?? $reservation->public_id).' '.$reservation->guest?->name);
        $page = $this->event->route('admin.reservations.show', $reservation);
        $this->bookings->delete($reservation);
        activity()->log("Deleted the booking {$label}");

        // From the list, stay on it with its filters. The booking's own page is gone.
        $redirect = url()->previous() === $page ? $this->toRoute('admin.reservations.index') : back();

        return $redirect->with('status', "Booking {$label} deleted.");
    }

    public function note(Request $request, Reservation $reservation): RedirectResponse
    {
        $note = $reservation->notes()->make($request->validate(['body' => ['required', 'string', 'max:2000']]));
        $note->user()->associate($request->user())->save();

        return back()->with('status', 'Note added.');
    }

    private function ticket(Reservation $reservation)
    {
        $ticket = $reservation->ticket;
        abort_unless($ticket?->status === TicketStatus::Valid, 404);

        return $ticket;
    }
}
