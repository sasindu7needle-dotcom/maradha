{{-- Included in the first screen and fetched on its own to refresh it. --}}
<p class="border-y border-white/15 py-4"><strong class="text-4xl font-semibold tabular-nums">{{ number_format($totals['inside']) }}</strong> <span class="text-white/80">of {{ number_format($totals['sold']) }} guests are inside</span></p>

<h2 class="mt-7 font-semibold">Last check-ins at {{ auth()->user()->gate_name ?? 'this gate' }}</h2>
<ul class="mt-2 divide-y divide-white/15">
    @forelse ($recent as $checkin)
        <li>
            <a href="{{ route('gate.ticket', $checkin->ticket->token) }}" class="flex items-baseline justify-between gap-4 py-3">
                <span class="min-w-0 flex-1 truncate">{{ $checkin->ticket->reservation->guest->name }}</span>
                @if ($checkin->method === App\Enums\CheckinMethod::Override)
                    <span class="shrink-0 text-base text-gold-300">no code</span>
                @endif
                <span class="shrink-0 text-white/75 tabular-nums">{{ $checkin->people_count }} {{ Str::plural('person', $checkin->people_count) }}, {{ $checkin->created_at->format('g:i A') }}</span>
            </a>
        </li>
    @empty
        <li class="py-3 text-white/75">Nobody yet.</li>
    @endforelse
</ul>
