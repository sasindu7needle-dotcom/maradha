<?php

namespace App\Http\Controllers\Gate;

use App\Enums\EntryBlock;
use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gate\AdmitRequest;
use App\Http\Requests\Gate\OverrideRequest;
use App\Messaging\ChannelFactory;
use App\Models\Checkin;
use App\Models\EmailLog;
use App\Models\OtpCode;
use App\Models\Ticket;
use App\Services\CheckinService;
use App\Services\EventDetails;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** One ticket at the gate: check it, send the guest a code, let them in. */
class TicketController extends Controller
{
    public function __construct(private CheckinService $checkins, private OtpService $otps, private ChannelFactory $channels, private EventDetails $event) {}

    /** This address is inside every QR code. */
    public function show(string $token): View|Response
    {
        $ticket = Ticket::with('reservation.guest', 'reservation.ticketType', 'reservation.payments', 'checkins.gatekeeper')
            ->firstWhere('token', $token);

        if (! $ticket) {
            return response()->view('gate.blocked', ['ticket' => null, 'title' => 'Not a valid ticket', 'advice' => "This code isn't one of ours. Don't let anyone in with it."], 404);
        }

        $this->event->use($ticket->reservation->event);

        if ($block = $this->checkins->block($ticket)) {
            return view('gate.blocked', [
                'ticket' => $ticket,
                'title' => $block->title(),
                'advice' => $block->advice(),
                'showCheckins' => $block === EntryBlock::Full,
            ]);
        }

        $guest = $ticket->reservation->guest;
        $otp = $this->currentCode($ticket);

        return view('gate.ticket', [
            'ticket' => $ticket,
            'reservation' => $ticket->reservation,
            'guest' => $guest,
            'otp' => $otp,
            'wait' => $this->otps->resendWait($otp),
            'delivery' => $this->delivery($otp),
            'byWhatsApp' => $guest->phone_e164 && ! $this->channels->emailOnly(),
            'byEmail' => $guest->email && ($this->channels->emailFallback() || $this->channels->emailOnly()),
            'developmentCode' => $this->otps->developmentCode($otp),
        ]);
    }

    public function sendCode(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->event->use($ticket->reservation->event); // named in an emailed code
        $guest = $ticket->reservation->guest;
        $byEmail = $request->boolean('email') || $this->channels->emailOnly();

        abort_if($this->checkins->block($ticket) !== null, 409);
        abort_if($byEmail ? ! $guest->email || ! ($this->channels->emailFallback() || $this->channels->emailOnly()) : ! $guest->phone_e164, 404);

        $this->otps->send($guest, OtpPurpose::GateCheckin, $request->ip(), $byEmail ? mb_strtolower($guest->email) : null, field: 'send');

        return redirect()->route('gate.ticket', $ticket->token);
    }

    /** Polled while the guest waits for the message. */
    public function codeStatus(Ticket $ticket): JsonResponse
    {
        return response()->json($this->delivery($this->currentCode($ticket)));
    }

    public function admit(AdmitRequest $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        return $this->admitted($request, $this->checkins->admitWithCode(
            $ticket, $request->user(), $request->integer('people'), $request->validated('code'), $request,
        ));
    }

    public function override(OverrideRequest $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        return $this->admitted($request, $this->checkins->admitWithOverride(
            $ticket, $request->user(), $request->integer('people'), $request->validated('reason'), $request->input('pin'), $request,
        ));
    }

    /** The green screen. Only for a moment, so an old one can't be used to wave people in. */
    public function result(Checkin $checkin): View|RedirectResponse
    {
        $checkin->load('ticket.reservation.guest', 'ticket.reservation.ticketType');
        $this->event->use($checkin->ticket->reservation->event);

        return $checkin->created_at->lessThan(now()->subMinutes(2))
            ? redirect()->route('gate.ticket', $checkin->ticket->token)
            : view('gate.admitted', ['checkin' => $checkin, 'ticket' => $checkin->ticket]);
    }

    private function admitted(Request $request, Checkin $checkin): RedirectResponse|JsonResponse
    {
        $url = route('gate.admitted', $checkin, absolute: false);

        // The page asks for JSON so it can sound the chime before moving on.
        return $request->expectsJson() ? response()->json(['url' => $url]) : redirect($url);
    }

    /** The code the guest should be holding: unused and not expired. */
    private function currentCode(Ticket $ticket): ?OtpCode
    {
        $otp = $this->otps->latest($ticket->reservation->guest, OtpPurpose::GateCheckin);

        return $otp && ! $otp->consumed_at && $otp->expires_at->isFuture() ? $otp : null;
    }

    /** @return array{status: string, text: string}|null */
    private function delivery(?OtpCode $otp): ?array
    {
        if (! $otp) {
            return null;
        }

        $email = $otp->channel === OtpChannel::Email;
        $status = $email
            ? EmailLog::whereMorphedTo('related', $otp)->latest('id')->first()?->status
            : $otp->whatsappMessage?->status;
        $status ??= MessageStatus::Queued;
        $where = $email ? 'by email to '.Str::mask($otp->destination, '*', 1, max(0, strpos($otp->destination, '@') - 1)) : 'on WhatsApp';

        return ['status' => $status->value, 'text' => match ($status) {
            MessageStatus::Queued => "Sending {$where}",
            MessageStatus::Sent => "Sent {$where}",
            MessageStatus::Delivered => 'Delivered to their phone',
            MessageStatus::Read => 'Read by the guest',
            MessageStatus::Failed => "Couldn't be sent {$where}",
        }];
    }
}
