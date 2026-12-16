<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\OtpCode;
use App\Models\Ticket;
use App\Models\WhatsappMessage;
use App\Services\TicketDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class LogController extends Controller
{
    private const TABS = ['activity', 'whatsapp', 'email', 'codes'];

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'activity';
        $status = MessageStatus::tryFrom((string) $request->query('status'));

        $query = match ($tab) {
            'activity' => Activity::with('causer', 'subject'),
            'whatsapp' => WhatsappMessage::with('guest')->when($status, fn ($query) => $query->where('status', $status)),
            'email' => EmailLog::with('guest')->when($status, fn ($query) => $query->where('status', $status)),
            'codes' => OtpCode::with('guest', 'whatsappMessage'),
        };

        return view('admin.logs.index', ['tab' => $tab, 'rows' => $query->latest('id')->paginate(50)->withQueryString()]);
    }

    /** Only tickets can be sent again: an old code is no use to anyone. */
    public function retry(WhatsappMessage $message, TicketDelivery $delivery): RedirectResponse
    {
        $ticket = $message->related;
        abort_unless($message->status === MessageStatus::Failed && $message->purpose === 'ticket'
            && $ticket instanceof Ticket && $ticket->status === TicketStatus::Valid, 404);

        $delivery->sendOnWhatsApp($ticket);

        return back()->with('status', "Sending ticket {$ticket->reference} again.");
    }
}
