<?php

namespace App\Http\Controllers\Payments;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Payments\MockGateway;
use App\Services\EventDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The pretend provider's website. Card details are checked for shape and then forgotten. */
class MockCheckoutController extends Controller
{
    public function __construct(private MockGateway $gateway, private EventDetails $event) {}

    public function show(Payment $payment): View|RedirectResponse
    {
        return $this->payable($payment)
            ? view('payments.mock', ['payment' => $payment->load('reservation.ticketType')])
            : $this->toRoute('reserve.return');
    }

    public function pay(Request $request, Payment $payment): RedirectResponse
    {
        $request->merge(['card' => preg_replace('/\D/', '', (string) $request->input('card'))]);
        $card = $request->validate([
            'card' => ['required', 'digits_between:12,19'],
            'expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\s*\/\s*\d{2}$/'],
            'cvv' => ['required', 'digits_between:3,4'],
            'holder' => ['required', 'string', 'max:100'],
        ], [
            'card.*' => 'Enter the card number.',
            'expiry.*' => 'Enter the expiry date as MM/YY.',
            'cvv.*' => 'Enter the 3 or 4 digit code.',
            'holder.*' => 'Enter the name on the card.',
        ])['card'];

        // Never charge for seats that are no longer held.
        return $this->payable($payment)
            ? redirect($this->gateway->callbackUrl($payment, $card))
            : $this->toRoute('reserve.return');
    }

    private function payable(Payment $payment): bool
    {
        $this->event->use($payment->reservation->event);

        return $payment->status === PaymentStatus::Pending && $payment->reservation->hasLiveHold();
    }
}
