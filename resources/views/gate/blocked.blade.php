<x-layouts.gate :$title tone="deny">
    <div role="alert">
        <p class="text-xl font-semibold">Do not let in</p>
        <h1 class="mt-1 text-5xl leading-none font-semibold">{{ $title }}</h1>
        <p class="mt-4 text-xl">{{ $advice }}</p>
    </div>

    @if ($ticket)
        <div class="mt-8 border-t border-white/40 pt-5">
            <p class="text-xl font-semibold">{{ $ticket->reservation->guest->name }}</p>
            <p>{{ $event->name() }}{{ $event->day() ? ', '.$event->day()->format('j F') : '' }}</p>
            <p>{{ $ticket->reference }}, {{ $ticket->reservation->ticketType?->name }}, admits {{ $ticket->admits }}</p>
            <p>Booking status: {{ Str::headline($ticket->reservation->status->value) }}</p>
        </div>
        @if (($showCheckins ?? false) && $ticket->checkins->isNotEmpty())
            <x-gate-history :checkins="$ticket->checkins" class="mt-6" />
        @endif
    @endif

    <a href="{{ route('gate.index') }}" class="btn mt-auto min-h-16 w-full bg-white text-xl text-midnight-950">Next guest</a>
</x-layouts.gate>
