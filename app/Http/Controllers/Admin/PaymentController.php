<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\EventDetails;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(Request $request): View
    {
        $owed = $request->query('status') === 'owed';

        return view('admin.payments.index', [
            'payments' => Payment::with('reservation.guest', 'reservation.ticket')
                ->forParty($this->event->party())
                ->when($owed, fn ($query) => $query->owedBack())
                ->when(PaymentStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
                ->when($request->query('ref'), fn ($query, $ref) => $query->where('gateway_ref', 'like', '%'.addcslashes((string) $ref, '%_\\').'%'))
                ->latest('id')->paginate(25)->withQueryString(),
            'owed' => Payment::forParty($this->event->party())->owedBack()->count(),
        ]);
    }

    public function show(Payment $payment): View
    {
        return view('admin.payments.show', [
            'payment' => $payment->load('reservation.guest', 'reservation.ticket'),
            'owed' => $payment->status === PaymentStatus::Paid && $payment->reservation->status !== ReservationStatus::Paid,
        ]);
    }
}
