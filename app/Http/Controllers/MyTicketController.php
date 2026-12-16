<?php

namespace App\Http\Controllers;

use App\Http\Requests\Booking\CodeRequest;
use App\Http\Requests\MyTicketRequest;
use App\Messaging\ChannelFactory;
use App\Services\MyTicketAccess;
use App\Services\TicketPdf;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lets a guest find their tickets again: phone number, code, list.
 * Nothing here says whether a number has a booking until its code is entered.
 */
class MyTicketController extends Controller
{
    public function __construct(private MyTicketAccess $access) {}

    public function show(ChannelFactory $channels, TicketPdf $pdf): View
    {
        if (! $guest = $this->access->guest()) {
            return view('my-ticket.phone', [
                'emailOnly' => $channels->emailOnly(),
                'countries' => PhoneNumber::countryOptions(),
            ]);
        }

        return view('my-ticket.tickets', [
            'tickets' => $guest->tickets()->with('reservation.ticketType', 'reservation.guest')->latest('tickets.id')->get(),
            'pdf' => $pdf,
        ]);
    }

    public function send(MyTicketRequest $request): RedirectResponse
    {
        $this->access->request($request->e164, $request->ip());

        return $this->toRoute('my-ticket.code');
    }

    public function code(ChannelFactory $channels): View|RedirectResponse
    {
        if (! $phone = $this->access->pendingPhone()) {
            return $this->toRoute('my-ticket');
        }

        return view('my-ticket.code', [
            'phone' => PhoneNumber::display($phone),
            'wait' => $this->access->resendWait(),
            'emailOnly' => $channels->emailOnly(),
            'emailFallback' => $channels->emailFallback() && ! $channels->emailOnly(),
            'developmentCode' => $this->access->developmentCode(),
        ]);
    }

    public function resend(Request $request, ChannelFactory $channels): RedirectResponse
    {
        if (! $phone = $this->access->pendingPhone()) {
            return $this->toRoute('my-ticket');
        }

        $this->access->request($phone, $request->ip(), byEmail: $request->boolean('email') && $channels->emailFallback());

        return $this->toRoute('my-ticket.code')->with('status', 'If this number has a ticket, a new code is on its way. Earlier codes no longer work.');
    }

    public function verify(CodeRequest $request): RedirectResponse
    {
        $this->access->verify($request->validated('code'));
        $request->session()->regenerate();

        return $this->toRoute('my-ticket');
    }

    /** "Change number", and "Done" on a shared phone or computer. */
    public function leave(): RedirectResponse
    {
        $this->access->forget();

        return $this->toRoute('my-ticket');
    }
}
