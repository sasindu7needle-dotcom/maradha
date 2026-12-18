<?php

namespace App\Http\Controllers\Booking;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\BookingSession;
use App\Services\EventDetails;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Step 4: sends the guest to the payment provider, and takes them back afterwards. */
class PaymentController extends Controller
{
    private const HOLD_ENDED = 'Your seats are no longer on hold. Check your details to hold them again.';

    public function __construct(private BookingSession $session) {}

    public function show(): View|RedirectResponse
    {
        $reservation = $this->session->current();

        if (! $reservation?->hasLiveHold()) {
            return $this->toRoute($this->session->route($reservation))
                ->with('status', session('status') ?? ($reservation?->verified_at ? self::HOLD_ENDED : null));
        }

        return view('booking.payment', [
            'reservation' => $reservation,
            'declined' => (bool) $reservation->payments()->latest('id')->first()?->wasDeclined(),
        ]);
    }

    public function store(PaymentService $payments): RedirectResponse
    {
        $reservation = $this->session->current();

        try {
            $url = $reservation?->verified_at ? $payments->start($reservation) : null;
        } catch (Throwable $e) {
            // The card page couldn't be opened, for example because the gateway is down.
            report($e);

            return $this->toRoute('reserve.payment')->with('status', "We couldn't open the card payment page. Your seats are still on hold: please try again in a minute.");
        }

        // Without a live hold, show() explains and sends the guest to the right step.
        return $url ? redirect($url) : $this->toRoute('reserve.payment');
    }

    /** Where the gateway sends the guest. The result itself arrives through the callback. */
    public function return(): RedirectResponse
    {
        $reservation = $this->session->current();

        if ($reservation?->status === ReservationStatus::Paid) {
            return $this->toRoute('reserve.ticket')->with('justPaid', true);
        }

        return $this->toRoute('reserve.payment')->with('status', match ($reservation?->payments()->latest('id')->value('status')) {
            PaymentStatus::Refunded => 'Those seats had gone before your payment arrived, so we have returned your money.',
            PaymentStatus::Paid => "We have your payment but couldn't confirm your seats. Please contact the hotel. Don't pay again.",
            default => null,
        });
    }

    /** The "try again" link in the payment failed email. */
    public function resume(Request $request, Reservation $reservation, EventDetails $event): RedirectResponse
    {
        // An old link, or one opened after paying, must not open anyone's booking.
        if (! $request->hasValidRelativeSignature() || ! $reservation->isOpen() || $reservation->event !== $event->party()) {
            return $this->toRoute('reserve')->with('status', 'That link no longer works. You can start a new booking here.');
        }

        $request->session()->regenerate();
        $this->session->start($reservation);

        return $this->toRoute($this->session->route($reservation));
    }
}
