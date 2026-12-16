@php
    $start = $event->startsAt();
    // Each party has its own artwork: images/hero, and images/hero/new-year.
    $newYear = $event->party() === App\Enums\Party::NewYear;
    $folder = rtrim('images/hero/'.$event->party()->path(), '/');
    $artwork = is_file(public_path("{$folder}/hero-desktop-1672.webp"));
    $description = $event->name().' at '.$event->get('venue', 'MaRadha Colombo').($start ? ', '.$start->format('j F Y, g:i A') : '').'.';
@endphp
<x-layouts.public :$description :image="$artwork ? asset($folder.'/hero-desktop-1672.webp') : $hero->first()?->url()">
    @if ($start)
        @push('head')
            <script type="application/ld+json">{!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                'name' => $event->name(),
                'startDate' => $start->toIso8601String(),
                'endDate' => $event->endsAt()?->toIso8601String(),
                'location' => ['@type' => 'Place', 'name' => $event->get('venue_short'), 'address' => $event->get('venue')],
                'url' => $event->route('home'),
            ]), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script>
        @endpush
    @endif

    <div x-data="availability(@js($availability), @js($event->route('availability', absolute: false)))">
        @include('home.hero')
        @include('home.tickets')
    </div>
</x-layouts.public>
