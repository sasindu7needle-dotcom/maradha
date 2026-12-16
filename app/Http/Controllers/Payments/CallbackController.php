<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Payments\GatewayFactory;
use App\Services\EventDetails;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where gateways report results, by redirecting the guest or calling the server.
 * It has no session, because a server-to-server call has none.
 */
class CallbackController extends Controller
{
    public function __invoke(Request $request, string $gateway, GatewayFactory $gateways, PaymentService $payments, EventDetails $event): RedirectResponse
    {
        abort_unless($gateway === $gateways->driver(), 404);

        $payment = $payments->settle($gateway, $gateways->make($gateway)->handleCallback($request));

        // The gateway doesn't know which party it was for, but the booking does.
        $event->use($payment->reservation->event);

        return $this->toRoute('reserve.return');
    }
}
