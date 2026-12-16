<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Payments\PaymentResult;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /**
     * Returns the URL where the guest pays. The payment's gateway_ref is our own order
     * number: give it to the provider, and return the same one from handleCallback().
     */
    public function createPayment(Payment $payment): string;

    /**
     * Reads the gateway's message about a payment. Must abort with a 403 unless the
     * message is proven to come from the gateway, for example by its signature.
     */
    public function handleCallback(Request $request): PaymentResult;

    /** Asks the gateway directly, for when a callback never arrived. */
    public function verify(Payment $payment): PaymentResult;

    /** Returns the money. Throws if the gateway refuses. */
    public function refund(Payment $payment): void;
}
