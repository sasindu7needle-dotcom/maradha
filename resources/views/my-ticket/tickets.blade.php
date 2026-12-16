<x-layouts.page :title="$tickets->count() === 1 ? 'Your ticket' : 'Your tickets'">
    <ul class="space-y-12">
        @forelse ($tickets as $ticket)
            <li class="mx-auto max-w-md">
                @if ($ticket->status === App\Enums\TicketStatus::Valid)
                    <x-ticket-pass :$ticket :qr="$pdf->qr($ticket)" />
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ $pdf->downloadUrl($ticket) }}" class="btn btn-gold flex-1 px-3 whitespace-nowrap">Download PDF<span class="sr-only"> for {{ $ticket->reference }}</span></a>
                        @if ($calendar = $pdf->calendarUrl($ticket))
                            <a href="{{ $calendar }}" target="_blank" rel="noopener" class="btn btn-outline flex-1 px-3 whitespace-nowrap">Add to calendar</a>
                        @endif
                    </div>
                @else
                    <div class="border border-midnight-900/20 p-6">
                        <p class="font-semibold">{{ $event->for($ticket->reservation->event)->name() }}</p>
                        <p class="tabular-nums">{{ $ticket->reference }}</p>
                        <p class="mt-1">This ticket was cancelled and won't work at the gate.</p>
                    </div>
                @endif
            </li>
        @empty
            <li>There are no tickets on this number.</li>
        @endforelse
    </ul>

    <form method="POST" action="{{ $event->route('my-ticket.leave') }}" class="mx-auto mt-10 max-w-md">
        @csrf
        <button class="btn btn-outline w-full">Done</button>
    </form>
</x-layouts.page>
