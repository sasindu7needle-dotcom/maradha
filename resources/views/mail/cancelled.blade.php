<x-mail :title="$refunded ? 'Your booking was refunded' : 'Your booking was cancelled'">
    <p style="margin:0 0 20px">Hi {{ $reservation->guest->name }}, your booking of {{ $reservation->quantity }} × {{ $reservation->ticketType?->name }}{{ $reservation->ticket ? " ({$reservation->ticket->reference})" : '' }} has been cancelled. The ticket no longer works at the gate.</p>
    @if ($refunded)
        <p style="margin:0 0 20px">We have refunded {{ App\Support\Money::format($reservation->total) }}. Your bank may take some days to show it.</p>
    @endif
    <p style="margin:0">If you didn't expect this, please call us on {{ $event->get('contact_phone') }}.</p>
</x-mail>
