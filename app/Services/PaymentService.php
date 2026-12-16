<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Payments\GatewayFactory;
use App\Payments\PaymentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Takes a held booking through payment, whichever gateway is used. */
class PaymentService
{
    public function __construct(private GatewayFactory $gateways, private BookingService $bookings) {}

    /** Returns the URL where the guest pays, or null if the hold has run out. */
    public function start(Reservation $reservation): ?string
    {
        $driver = $this->gateways->driver();
        $gateway = $this->gateways->make($driver);

        $payment = DB::transaction(function () use ($reservation, $driver) {
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);

            if (! $reservation->hasLiveHold()) {
                return null;
            }

            $reservation->forceFill(['status' => ReservationStatus::PendingPayment])->save();

            // A double click reuses the attempt instead of starting a second one.
            return $reservation->payments()->firstOrCreate([
                'gateway' => $driver,
                'status' => PaymentStatus::Pending,
                'amount' => $reservation->total,
            ], [
                'currency' => config('event.currency'),
                'gateway_ref' => Str::upper($driver.'-'.Str::random(14)),
            ]);
        });

        return $payment ? $gateway->createPayment($payment) : null;
    }

    /**
     * Records what the gateway said. Safe to call any number of times, in any order:
     * a booking is confirmed at most once and gets at most one ticket.
     */
    public function settle(string $gateway, PaymentResult $result): Payment
    {
        $id = Payment::where('gateway', $gateway)->where('gateway_ref', $result->gatewayRef)->firstOrFail()->id;

        [$payment, $outcome] = DB::transaction(function () use ($id, $result) {
            // Same lock order as BookingService::hold(), so the two can't deadlock.
            $types = TicketType::orderBy('id')->lockForUpdate()->get();
            $payment = Payment::findOrFail($id);
            $reservation = Reservation::lockForUpdate()->findOrFail($payment->reservation_id);
            $payment = Payment::lockForUpdate()->findOrFail($id);

            if (in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)) {
                return [$payment, 'already settled'];
            }

            if ($result->status !== PaymentStatus::Paid) {
                if ($payment->status !== PaymentStatus::Pending || $result->status !== PaymentStatus::Failed) {
                    return [$payment, 'no change'];
                }

                $payment->update(['status' => PaymentStatus::Failed, 'payload' => $result->payload]);

                return [$payment, 'failed'];
            }

            $payment->update(['status' => PaymentStatus::Paid, 'payload' => $result->payload, 'paid_at' => now()]);

            if (! $this->canConfirm($reservation, $payment, $types->find($reservation->ticket_type_id))) {
                return [$payment, 'refund'];
            }

            $this->bookings->confirm($reservation);

            return [$payment, 'confirmed'];
        });

        match ($outcome) {
            'confirmed' => PaymentSucceeded::dispatch($payment->reservation()->first()),
            'failed' => PaymentFailed::dispatch($payment),
            'refund' => $this->giveBack($payment),
            default => null,
        };

        return $payment;
    }

    /** Money has arrived. Can this booking still have its seats, at this price? */
    private function canConfirm(Reservation $reservation, Payment $payment, ?TicketType $type): bool
    {
        return $type !== null
            && $reservation->isOpen()
            && $payment->amount === $reservation->total
            // The hold can run out while the guest is typing card details. That's fine
            // as long as nobody has taken the seats since.
            && ($reservation->hasLiveHold() || $this->bookings->seatsLeft($type, $reservation) >= $reservation->quantity);
    }

    /** Paid for something we can't give: twice, for an old price, or after seats were gone. */
    private function giveBack(Payment $payment): void
    {
        try {
            $this->gateways->make($payment->gateway)->refund($payment);
            $payment->update(['status' => PaymentStatus::Refunded]);
        } catch (Throwable $e) {
            // Stays "paid" without a paid booking, which the admin panel flags for a manual refund.
            report($e);
        }
    }
}
