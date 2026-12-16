@php
    // Only what the hotel has announced. Artwork for each is drawn in home/highlight-art.
    $highlights = [
        ['rooftop', 'bg-midnight-800', 'An ocean-view rooftop', 'Sky Yard sits on the 9th floor, with the Indian Ocean on one side and the city lights on the other.'],
        ['turkey', 'bg-berry-600', 'Turkey bites', 'A taste of Christmas turkey, served in bites so you can keep moving.'],
        ['drinks', 'bg-pine-800', 'Festive sips', 'Refreshing festive drinks to go with them.'],
        ['eve', 'bg-midnight-700', 'Christmas Eve itself', $event->startsAt() ? 'Doors open at '.$event->startsAt()->format('g:i A').' on '.$event->startsAt()->format('l j F').'.' : 'Date to be announced.'],
    ];
@endphp
<section id="event" class="bg-ivory-100 py-20 text-midnight-900 sm:py-28">
    <div class="wrap">
        <div class="reveal grid gap-6 lg:grid-cols-2 lg:gap-16">
            <h2 class="section-title">Spend Christmas Eve nine floors above the Indian Ocean</h2>
            <div class="max-w-prose space-y-4 text-lg leading-relaxed text-midnight-700">
                <p>Christmas turkey, festive drinks, and the whole of Colombo lit up below. Come up to Sky Yard, MaRadha's rooftop, and celebrate the night before Christmas with us.</p>
                @if ($dress = $event->get('dress_code'))
                    <p>Dress code: {{ lcfirst($dress) }}.</p>
                @endif
            </div>
        </div>
        <ul class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($highlights as [$art, $ground, $title, $text])
                <li class="reveal {{ $ground }} flex flex-col overflow-hidden rounded-sm text-ivory-100">
                    <svg viewBox="0 0 320 220" aria-hidden="true" class="w-full">@include('home.highlight-art', ['art' => $art])</svg>
                    <div class="p-6 pt-5">
                        <h3 class="font-display text-2xl font-semibold">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-ivory-100/90">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
