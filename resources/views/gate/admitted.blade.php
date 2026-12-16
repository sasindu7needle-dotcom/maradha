@php($left = $ticket->remainingEntries())
<x-layouts.gate title="Allow entry" tone="allow">
    <div role="status" class="flex flex-1 flex-col items-center justify-center py-8 text-center">
        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-28"><path d="M9 26l10 10L39 13" /></svg>
        <h1 class="mt-4 text-6xl leading-none font-semibold">Allow entry</h1>
        <p class="mt-6 text-3xl font-semibold">{{ $checkin->people_count }} {{ Str::plural('person', $checkin->people_count) }}</p>
        <p class="mt-4 text-2xl">{{ $ticket->reservation->guest->name }}</p>
        <p class="text-xl">{{ $ticket->reservation->ticketType->name }}</p>
        <p class="mt-4">{{ $left > 0 ? "{$left} still to come on this ticket" : 'Everyone on this ticket is inside' }}</p>
    </div>
    <a href="{{ route('gate.index') }}" class="btn min-h-16 w-full bg-midnight-950 text-xl text-white">Next guest</a>
</x-layouts.gate>
