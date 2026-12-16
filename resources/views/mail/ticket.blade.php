<x-mail title="You're booked">
    <p style="margin:0 0 20px">Hi {{ $reservation->guest->name }}, your ticket is attached. Show the QR code at the gate, on your phone or printed.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px">
        @foreach (array_filter([
            'Reference' => $ticket->reference,
            'Ticket' => $reservation->ticketType->name,
            'Admits' => $ticket->admits,
            'When' => $event->startsAt()?->format('l j F Y, g:i A'),
            'Where' => $event->get('venue'),
            'Paid' => App\Support\Money::format($reservation->total),
        ]) as $label => $value)
            <tr><td style="padding:10px 16px 10px 0;border-top:1px solid #eae0ca;color:#33476d;vertical-align:top">{{ $label }}</td><td style="padding:10px 0;border-top:1px solid #eae0ca;font-weight:bold">{{ $value }}</td></tr>
        @endforeach
    </table>
    <p style="margin:0 0 24px"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background:#c9a45c;color:#0b1426;font-weight:bold;text-decoration:none">Download ticket</a></p>
    <p style="margin:0;color:#33476d">Keep this email to yourself: anyone with the QR code could use your ticket.</p>
</x-mail>
