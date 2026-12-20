{{-- A pop-up over the page. Any link to #tickets opens it, from this page or another. --}}
<dialog
    id="tickets"
    x-data="ticketsDialog"
    @hashchange.window="sync()"
    @click.window="clicked($event)"
    @close="closed()"
    @click.self="$el.close()"
    aria-labelledby="tickets-title"
    class="m-auto max-h-[88dvh] w-[calc(100%-1.5rem)] max-w-4xl overflow-y-auto overscroll-contain [scrollbar-color:var(--color-gold-400)_transparent] rounded-sm border border-gold-400/40 bg-midnight-900 p-0 text-ivory-100 shadow-2xl shadow-midnight-950 backdrop:bg-midnight-950/70 backdrop:backdrop-blur-md"
>
    <div class="p-4 sm:p-8">
        <div class="flex items-start justify-between gap-4">
            <h2 id="tickets-title" class="section-title max-sm:text-3xl">Choose your seats</h2>
            <button type="button" @click="$root.close()" class="-mt-1 -mr-2 grid size-11 shrink-0 cursor-pointer place-items-center hover:text-gold-300">
                <span class="sr-only">Close</span>
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
            </button>
        </div>
        <p class="mt-1 max-w-prose leading-normal text-ivory-100/90 max-sm:text-sm sm:mt-3 sm:text-lg sm:leading-relaxed">Reserve with your WhatsApp number. Your ticket is sent there, and you show it at the door.</p>

        <ul class="mt-5 space-y-3 sm:mt-7 sm:space-y-5">
            @forelse ($tickets as $ticket)
                @php
                    $slug = Js::from($ticket->slug);
                    $now = $availability['types'][$ticket->slug];
                    $buyable = $now['state'] === 'available';
                @endphp
                <li>
                    <article
                        class="stub grid grid-cols-[minmax(0,1fr)_var(--stub-width)] rounded-sm bg-ivory-100 text-midnight-900 transition-opacity"
                        :class="{ 'opacity-70': ['sold_out', 'closed'].includes(state({{ $slug }})) }"
                    >
                        <div class="py-4 pr-3 pl-4 md:p-8">
                            <h3 class="font-display text-2xl leading-tight font-semibold md:text-3xl">{{ $ticket->name }}</h3>
                            @if ($ticket->description)
                                <p class="mt-1 text-midnight-700 max-md:text-[0.8125rem] max-md:leading-snug md:mt-2">{{ $ticket->description }}</p>
                            @endif
                            <ul class="mt-2.5 space-y-1 max-md:text-[0.8125rem] max-md:leading-snug md:mt-4 md:space-y-1.5">
                                @foreach ([...($ticket->perks ?? []), 'Up to '.$ticket->max_per_booking.' per one booking'] as $perk)
                                    <li class="flex gap-2 md:gap-3">
                                        <svg viewBox="0 0 16 16" aria-hidden="true" class="mt-0.75 size-3 shrink-0 md:mt-1.5 md:size-3.5 fill-gold-700"><path d="M8 0l1.700 6.300L16 8l-6.300 1.700L8 16 6.300 9.700 0 8l6.300-1.700z"/></svg>
                                        {{ $perk }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="flex flex-col justify-center border-l-2 border-dashed border-midnight-900/20 px-3 py-4 max-md:text-center md:p-8">
                            <p class="text-base leading-tight font-semibold whitespace-nowrap tabular-nums md:text-3xl">{{ App\Support\Money::format($ticket->price) }}</p>
                            <p class="mt-0.5 text-xs text-midnight-700 md:mt-1 md:text-sm">per person</p>
                            <div class="mt-3 max-md:text-sm md:mt-5">
                                <a href="{{ $event->route('reserve', ['ticket' => $ticket->slug]) }}" x-show="state({{ $slug }}) === 'available'" @if (! $buyable) x-cloak @endif class="btn w-full bg-berry-600 max-md:min-h-11 max-md:px-2 max-md:py-2 text-ivory-50 hover:bg-berry-700">Reserve<span class="sr-only"> {{ $ticket->name }}</span></a>
                                <p x-show="state({{ $slug }}) === 'available' && leftOf({{ $slug }}) <= 20" x-text="`Only ${leftOf({{ $slug }})} left`" x-cloak class="mt-1.5 text-center text-xs md:mt-2.5 md:text-sm font-semibold text-berry-600"></p>
                                <p x-show="state({{ $slug }}) === 'sold_out'" @if ($now['state'] !== 'sold_out') x-cloak @endif class="text-base font-semibold text-berry-600 md:text-xl">Sold out</p>
                                <p x-show="state({{ $slug }}) === 'upcoming'" @if ($now['state'] !== 'upcoming') x-cloak @endif class="font-semibold">On sale from {{ $ticket->sale_starts_at?->format('j F, g:i A') }}</p>
                                <p x-show="state({{ $slug }}) === 'closed'" @if ($now['state'] !== 'closed') x-cloak @endif class="font-semibold">Sales have closed</p>
                            </div>
                        </div>
                    </article>
                </li>
            @empty
                <li class="max-w-prose text-lg">Tickets aren't on sale yet. Message us on WhatsApp and we'll tell you when they are.</li>
            @endforelse
        </ul>
    </div>
</dialog>
