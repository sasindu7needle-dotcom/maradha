{{ $refunded ? 'Your booking was refunded' : 'Your booking was cancelled' }}

Hi {!! $reservation->guest->name !!}, your booking of {{ $reservation->quantity }} x {!! $reservation->ticketType?->name !!}{{ $reservation->ticket ? " ({$reservation->ticket->reference})" : '' }} has been cancelled. The ticket no longer works at the gate.
@if ($refunded)

We have refunded {{ App\Support\Money::format($reservation->total) }}. Your bank may take some days to show it.
@endif

If you didn't expect this, please call us on {{ $event->get('contact_phone') }}.
