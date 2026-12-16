<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The signed PDF link in messages, emails and on the ticket pages. */
class TicketDownloadController extends Controller
{
    public function __invoke(Request $request, string $ticket, TicketPdf $pdf): Response|RedirectResponse
    {
        $ticket = $request->hasValidRelativeSignature() ? Ticket::firstWhere('token', $ticket) : null;

        if ($ticket?->status !== TicketStatus::Valid) {
            return $this->toRoute('my-ticket')->with('status', 'That ticket link no longer works. Enter your number to see your tickets.');
        }

        return response($pdf->render($ticket), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->filename($ticket).'"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
