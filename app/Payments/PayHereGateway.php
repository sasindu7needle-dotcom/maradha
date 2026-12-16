<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use Illuminate\Http\Request;
use LogicException;

/**
 * PayHere (payhere.lk). Not finished: it needs a merchant account to build and test.
 *
 * Nothing outside this class has to change. PaymentService already handles repeated,
 * late and mismatched callbacks for every gateway.
 */
class PayHereGateway implements PaymentGateway
{
    public function createPayment(Payment $payment): string
    {
        // TODO: PayHere is opened by POSTing a form (merchant_id, order_id, amount, currency,
        // hash, return_url, cancel_url, notify_url), so return the URL of a small page that
        // submits it. Use our own gateway_ref as order_id, notify_url = route('payments.callback',
        // 'payhere') and return_url = the 'reserve.return' page of
        // the booking's party: app(EventDetails::class)->for($payment->reservation->event)->route().
        throw $this->unfinished();
    }

    public function handleCallback(Request $request): PaymentResult
    {
        // TODO: check md5sig against the merchant secret with hash_equals() and abort(403) if it
        // differs. Then map status_code to a PaymentStatus, and check the amount and currency.
        throw $this->unfinished();
    }

    public function verify(Payment $payment): PaymentResult
    {
        // TODO: PayHere Retrieval API.
        throw $this->unfinished();
    }

    public function refund(Payment $payment): void
    {
        // TODO: PayHere Refund API.
        throw $this->unfinished();
    }

    private function unfinished(): LogicException
    {
        return new LogicException('PayHere is not set up yet. See App\Payments\PayHereGateway.');
    }
}
