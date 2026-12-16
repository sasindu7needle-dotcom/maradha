<x-layouts.booking title="Your seats are on hold" :step="4">
    <div x-data="countdown(@js($reservation->hold_expires_at->toIso8601String()))" x-effect="if (left === 0) location.reload()">
        <p class="text-lg">We're keeping them for <strong class="tabular-nums" role="timer" x-text="`${minutes}:${String(seconds).padStart(2, '0')}`">{{ $reservation->hold_expires_at->format('g:i A') }}</strong>.</p>
    </div>

    @if ($declined)
        <div role="alert" class="mt-6 bg-berry-600 px-4 py-3 text-ivory-50">
            <p class="font-semibold">Your payment didn't go through</p>
            <p class="mt-1">Your seats are still on hold. Try again, or use another card.</p>
        </div>
    @endif

    <dl class="mt-8 divide-y divide-midnight-900/15 border-y border-midnight-900/15">
        @foreach (array_filter([
            'Name' => $reservation->guest->name,
            'Ticket' => $reservation->quantity.' × '.$reservation->ticketType->name,
            'Guests' => implode(', ', $reservation->additional_guests ?? []),
            'Discount' => $reservation->discount ? '−'.App\Support\Money::format($reservation->discount) : null,
            'Total' => App\Support\Money::format($reservation->total),
        ]) as $label => $value)
            <div class="flex justify-between gap-6 py-3.5"><dt class="text-midnight-700">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <div class="mt-8 flex flex-wrap gap-3">
        <form method="POST" action="{{ $event->route('reserve.payment.start') }}" class="w-full sm:w-auto">
            @csrf
            <button class="btn btn-gold w-full">Pay {{ App\Support\Money::format($reservation->total) }}</button>
        </form>
        <a href="{{ $event->route('reserve.details') }}" class="btn btn-outline w-full sm:w-auto">Change details</a>
    </div>
</x-layouts.booking>
