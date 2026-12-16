<x-mail title="Your payment didn't go through">
    <p style="margin:0 0 20px">Hi {{ $reservation->guest->name }}, your payment of {{ App\Support\Money::format($reservation->total) }} for {{ $reservation->quantity }} × {{ $reservation->ticketType->name }} wasn't accepted, so you don't have a ticket yet.</p>
    <p style="margin:0 0 24px">We only keep your seats for a short time. If they are still available, you can pick up where you left off:</p>
    <p style="margin:0"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background:#c9a45c;color:#0b1426;font-weight:bold;text-decoration:none">Try again</a></p>
</x-mail>
