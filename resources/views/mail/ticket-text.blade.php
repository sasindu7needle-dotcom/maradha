You're booked

Hi {!! $reservation->guest->name !!}, your ticket is attached. Show the QR code at the gate, on your phone or printed.

Reference: {{ $ticket->reference }}
Ticket: {!! $reservation->ticketType->name !!}
Admits: {{ $ticket->admits }}
When: {{ $event->startsAt()?->format('l j F Y, g:i A') }}
Where: {!! $event->get('venue') !!}
Paid: {{ App\Support\Money::format($reservation->total) }}

Download it again: {!! $url !!}

Keep this email to yourself: anyone with the QR code could use your ticket.
