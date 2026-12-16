<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use LogicException;

/**
 * Pretends to be a payment provider. Its "website" is MockCheckoutController, and
 * its callback is a signed URL, so results can't be forged even in testing.
 */
class MockGateway implements PaymentGateway
{
    public const APPROVED_CARD = '4242424242424242';

    public const DECLINED_CARD = '4000000000000002';

    public function __construct()
    {
        if (app()->isProduction() && ! config('payment.mock_in_production')) {
            throw new LogicException('PAYMENT_DRIVER=mock cannot be used in production: it would give tickets away.');
        }
    }

    public function createPayment(Payment $payment): string
    {
        if (config('payment.mock_instant')) {
            return $this->callbackUrl($payment, self::APPROVED_CARD);
        }

        return URL::temporarySignedRoute('mock-gateway.show', now()->addHour(), ['payment' => $payment->gateway_ref], absolute: false);
    }

    /** Where the pretend provider sends the guest back to, with the outcome. */
    public function callbackUrl(Payment $payment, string $cardNumber): string
    {
        return URL::temporarySignedRoute('payments.callback', now()->addHour(), [
            'gateway' => 'mock',
            'ref' => $payment->gateway_ref,
            'status' => $cardNumber === self::DECLINED_CARD ? 'declined' : 'approved',
            'last4' => substr($cardNumber, -4),
        ], absolute: false);
    }

    public function handleCallback(Request $request): PaymentResult
    {
        abort_unless($request->hasValidRelativeSignature(), 403);

        return new PaymentResult(
            $request->query('ref'),
            $request->query('status') === 'approved' ? PaymentStatus::Paid : PaymentStatus::Failed,
            ['status' => $request->query('status'), 'card_last4' => $request->query('last4'), 'test' => true],
        );
    }

    public function verify(Payment $payment): PaymentResult
    {
        return new PaymentResult($payment->gateway_ref, $payment->status, $payment->payload ?? []);
    }

    public function refund(Payment $payment): void
    {
        // No real money moved, so there is nothing to send back.
    }
}
