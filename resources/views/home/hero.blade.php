@php
    // The event artwork opens the slideshow and gallery photos follow it. Without its
    // files, the photos are used alone, and without those, the drawn skyline.
    $srcset = fn (string $name, array $widths) => collect($widths)
        ->map(fn (int $width) => asset("{$folder}/hero-{$name}-{$width}.webp")." {$width}w")->implode(', ');
    $offset = $artwork ? 1 : 0;
    $slides = $hero->count() + $offset;
    // New Year's phone artwork has an empty sky on top: the words go there, centred, and
    // the booking button sits at the bottom over the party scene. Desktop is unchanged.
    $centred = $newYear && $artwork;
    $mobile = fn (string $centredClasses, string $otherwise = '') => $centred ? $centredClasses : $otherwise;
@endphp
<section class="relative isolate flex min-h-dvh flex-col overflow-hidden" @if ($slides) x-data="slideshow({{ $slides }})" @endif>
    <div class="parallax absolute inset-x-0 -top-[2%] -z-10 h-[104%]">
        @if ($artwork)
            {{-- Small screens: the rooftop sits below the words and its sky fades into the page. --}}
            <div :class="current === 0 ? 'opacity-100' : 'opacity-0'" class="absolute inset-0 transition-opacity duration-1500">
                <picture>
                    <source media="(min-width: 64rem)" srcset="{{ $srcset('desktop', [960, 1672]) }}" sizes="100vw" width="1672" height="941">
                    <img
                        src="{{ asset("{$folder}/hero-mobile-941.webp") }}" srcset="{{ $srcset('mobile', [480, 720, 941]) }}"
                        sizes="100vw" alt="" width="941" height="1672" fetchpriority="high"
                        class="absolute inset-x-0 bottom-0 w-full mask-t-from-70% mask-t-to-100% lg:h-full lg:mask-none lg:object-cover lg:object-bottom"
                    >
                </picture>
                <div aria-hidden="true" class="absolute inset-0 hidden bg-linear-to-r from-midnight-950/85 via-midnight-950/45 via-45% to-transparent to-70% lg:block"></div>
                <div aria-hidden="true" class="absolute inset-x-0 bottom-0 {{ $mobile('h-56 from-midnight-950/90', 'h-24 from-midnight-900') }} lg:h-12 lg:from-midnight-900 bg-linear-to-t to-transparent"></div>
            </div>
        @endif
        @foreach ($hero as $i => $image)
            @php($slide = $i + $offset)
            <div :class="current === {{ $slide }} ? 'opacity-100' : 'opacity-0'" class="absolute inset-0 transition-opacity duration-1500 {{ $slide === 0 ? '' : 'opacity-0' }}">
                <img
                    @if ($slide === 0)
                        src="{{ $image->url() }}" srcset="{{ $image->srcset() }}" fetchpriority="high"
                    @else
                        :src="loaded && @js($image->url())" :srcset="loaded && @js($image->srcset())"
                    @endif
                    sizes="100vw" alt="" width="{{ $image->width }}" height="{{ $image->height }}" class="size-full object-cover"
                >
                <div aria-hidden="true" class="absolute inset-0 bg-linear-to-t from-midnight-900 via-midnight-900/60 to-midnight-900/50"></div>
            </div>
        @endforeach
        @if (! $slides)
            @include('home.skyline')
        @endif
    </div>
    <canvas data-snow="{{ $newYear ? 'gold' : 'white' }}" aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 size-full"></canvas>

    <div class="wrap flex flex-1 flex-col pt-28 {{ $centred ? 'items-center pb-10 text-center lg:items-start lg:text-left' : ($artwork ? 'pb-[104vw]' : ($slides ? 'pb-28' : 'pb-88 sm:pb-108')) }} sm:pt-32 lg:justify-center lg:pt-24 lg:pb-40">
        {{-- The lockup follows the event poster: wide serif title, then month | day | time. --}}
        <h1 class="font-display {{ $mobile('text-[clamp(3rem,14vw,5rem)]', 'text-[clamp(3.5rem,16vw,5.5rem)]') }} leading-[0.88] font-medium uppercase lg:text-[8.5rem]">{!! str_replace(' ', '<br>', e($event->name())) !!}</h1>

        @if ($start)
            <p class="{{ $mobile('mt-6', 'mt-7') }} flex items-center text-base sm:text-xl lg:mt-7">
                <time datetime="{{ $start->toIso8601String() }}" class="flex items-center">
                    <span class="pr-4 sm:pr-5">{{ $start->format('F') }}</span>
                    <span class="border-x border-gold-400 px-4 text-4xl font-medium text-gold-300 sm:px-5 sm:text-5xl">{{ $start->format('j') }}</span>
                    <span class="pl-4 sm:pl-5">at {{ $start->format('g:i A') }}</span>
                </time>
            </p>
        @endif

        {{-- Only the place name here. The full address is in the footer. --}}
        <p class="{{ $mobile('mt-2', 'mt-4') }} text-lg sm:text-xl lg:mt-4">
            <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ urlencode("Hotel MaRadha, 31 St. Kilda's Lane, Colombo 03, Sri Lanka") }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2.5 underline-offset-4 hover:underline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-5 shrink-0 text-gold-300"><path d="M12 21s7-6.1 7-11.5a7 7 0 0 0-14 0C5 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                {{ $event->get('venue_short') }}<span class="sr-only">, get directions</span>
            </a>
        </p>

        @if ($text = $event->get('hero_text'))
            <p class="mt-5 max-w-md text-lg leading-relaxed text-pretty {{ $mobile('mx-auto lg:mx-0') }}">{{ $text }}</p>
        @endif

        {{-- On New Year's phone layout this comes last, at the foot of the screen. --}}
        <div class="{{ $mobile('order-last mt-auto flex w-full max-w-sm flex-col items-center pt-10 lg:order-none lg:mt-7 lg:max-w-none lg:items-start lg:pt-0', 'mt-7') }}">
            <div class="flex flex-wrap items-center gap-3 {{ $mobile('w-full justify-center') }}">
                <a href="#tickets" class="btn btn-gold {{ $mobile('w-full text-base shadow-lg shadow-midnight-950/60 lg:w-auto lg:text-sm lg:shadow-none') }}">Reserve your spot</a>
            </div>

            <p class="mt-4 text-sm font-medium text-gold-200 {{ $mobile('[text-shadow:0_1px_6px_rgb(0_0_0/0.8)] lg:[text-shadow:none]') }}" x-show="left > 0" x-text="left + (left === 1 ? ' ticket left' : ' tickets left')" @if (! $availability['left']) x-cloak @endif>{{ $availability['left'] }} {{ Str::plural('ticket', $availability['left']) }} left</p>
        </div>

        @if ($start?->isFuture())
            @php($diff = (int) now()->diffInSeconds($start))
            <div x-data="countdown(@js($start->toIso8601String()))" class="{{ $mobile('mt-7', 'mt-8') }} lg:mt-8">
                <div x-show="left > 0" role="timer" aria-label="Time until the party"><dl class="flex gap-6 tabular-nums sm:gap-9 {{ $mobile('justify-center lg:justify-start') }}">
                    @foreach (['days' => intdiv($diff, 86400), 'hours' => intdiv($diff % 86400, 3600), 'minutes' => intdiv($diff % 3600, 60), 'seconds' => $diff % 60] as $unit => $value)
                        <div class="flex min-w-12 flex-col-reverse">
                            <dt class="mt-1 text-sm text-ivory-100/80">{{ ucfirst($unit) }}</dt>
                            <dd class="text-3xl font-medium sm:text-4xl" x-text="{{ $unit }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl></div>
                <p x-show="left === 0" x-cloak class="font-display text-3xl text-gold-200 italic">The party has started.</p>
            </div>
        @endif
    </div>

    @if ($slides > 1)
        <button type="button" x-show="loaded" x-cloak @click="toggle()" class="btn btn-outline absolute right-5 bottom-6 min-h-11 bg-midnight-900/50 px-4 py-2" x-text="playing ? 'Pause slideshow' : 'Play slideshow'"></button>
    @endif
</section>
