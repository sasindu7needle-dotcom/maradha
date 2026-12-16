Your payment didn't go through

Hi {!! $reservation->guest->name !!}, your payment of {{ App\Support\Money::format($reservation->total) }} for {{ $reservation->quantity }} x {!! $reservation->ticketType->name !!} wasn't accepted, so you don't have a ticket yet.

We only keep your seats for a short time. If they are still available, you can pick up where you left off:
{!! $url !!}
