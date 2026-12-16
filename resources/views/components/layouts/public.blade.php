@props(['title' => null, 'description' => null, 'image' => null])
@php
    // $links comes from AppServiceProvider.
    $home = request()->routeIs($event->routeName('home')) ? '' : $event->route('home');
@endphp
<x-layouts.document :$title :$description :$image index class="bg-midnight-900 text-ivory-100">
    <a href="#main" class="sr-only z-50 bg-gold-400 px-4 py-3 text-midnight-900 focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Skip to content</a>

    <header
        x-data="{ open: false, scrolled: false }"
        x-init="scrolled = window.scrollY > 24"
        @scroll.window.passive="scrolled = window.scrollY > 24"
        @keydown.escape.window="open = false"
        :class="{ 'bg-midnight-900 shadow-lg shadow-midnight-950/40': scrolled || open }"
        class="fixed inset-x-0 top-0 z-40 transition-colors duration-300"
    >
        <nav aria-label="Main" class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-6 px-5 lg:px-8">
            <a href="{{ $event->route('home') }}" aria-label="MaRadha Colombo, home"><x-brand /></a>

            <ul class="hidden items-center gap-7 text-sm lg:flex">
                @foreach ($links as $label => $anchor)
                    <li><a href="{{ $home.$anchor }}" class="py-2 text-ivory-100/85 transition-colors hover:text-gold-300">{{ $label }}</a></li>
                @endforeach
            </ul>

            <div class="flex items-center gap-2">
                <a href="{{ $home }}#tickets" class="btn btn-gold min-h-11 px-4 py-2 whitespace-nowrap max-[22rem]:px-3 sm:px-6">Reserve now</a>
                <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-menu" class="grid size-11 cursor-pointer place-items-center lg:hidden">
                    <span class="sr-only">Menu</span>
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path x-show="! open" stroke-linecap="round" d="M4 8h16M4 16h16" />
                        <path x-show="open" x-cloak stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>
        </nav>

        <ul id="mobile-menu" x-show="open" x-cloak x-transition.opacity class="border-t border-ivory-100/10 px-5 pb-5 lg:hidden">
            @foreach ($links as $label => $anchor)
                <li><a href="{{ $home.$anchor }}" @click="open = false" class="block border-b border-ivory-100/10 py-3.5">{{ $label }}</a></li>
            @endforeach
        </ul>
    </header>

    <main id="main">{{ $slot }}</main>

    @if ($notice = $event->get('banner'))
        <p role="status" class="sticky bottom-0 z-30 bg-gold-400 px-5 py-3 text-center font-medium text-midnight-900">{{ $notice }}</p>
    @endif

    {{-- On phones: logo and social icons on one row, then contact buttons. From sm up: text columns. --}}
    <footer id="contact" class="bg-midnight-950">
        <div class="mx-auto grid max-w-7xl gap-x-4 gap-y-5 px-5 pt-8 pb-6 max-sm:grid-cols-[1fr_auto] max-sm:items-center sm:grid-cols-2 sm:gap-10 sm:py-14 lg:grid-cols-[2fr_1fr_1fr] lg:px-8">
            <div class="max-sm:contents">
                <x-brand class="max-sm:justify-self-start" />
                <div class="max-sm:order-1 max-sm:col-span-2">
                    <p class="font-display text-xl text-ivory-100/90 italic sm:mt-5">{{ $event->get('hotel_tagline') }}</p>
                    <p class="mt-1 max-w-sm text-sm leading-relaxed text-ivory-100/70 sm:mt-3">{{ $event->get('venue') }}</p>
                </div>
            </div>

            <div class="max-sm:order-2 max-sm:col-span-2">
                <h2 class="text-sm font-semibold text-gold-300 max-sm:sr-only">Talk to us</h2>
                <ul class="text-sm text-ivory-100/80 max-sm:flex max-sm:gap-2 sm:mt-3 sm:space-y-1">
                    @foreach (array_filter([
                        ['phone', 'Call', $phone = $event->get('contact_phone'), 'tel:'.preg_replace('/[^+\d]/', '', (string) $phone)],
                        ['whatsapp', 'WhatsApp', $whatsapp = $event->get('contact_whatsapp'), 'https://wa.me/'.preg_replace('/\D/', '', (string) $whatsapp)],
                        ['email', 'Email', $email = $event->get('contact_email'), 'mailto:'.$email],
                    ], fn ($contact) => filled($contact[2])) as [$icon, $label, $value, $url])
                        <li class="max-sm:flex-auto">
                            <a href="{{ $url }}" @if ($icon === 'whatsapp') target="_blank" rel="noopener" @endif class="inline-block py-1.5 hover:text-gold-300 max-sm:flex max-sm:min-h-12 max-sm:items-center max-sm:justify-center max-sm:gap-1.5 max-sm:rounded-sm max-sm:px-2 max-sm:border max-sm:border-ivory-100/20 max-sm:font-medium max-sm:text-ivory-100">
                                <x-icon :name="$icon" class="text-gold-300 sm:hidden" />
                                <span class="sm:hidden">{{ $label }}</span>
                                <span class="max-sm:hidden">{{ $icon === 'whatsapp' ? 'WhatsApp ' : '' }}{{ $value }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-gold-300 max-sm:sr-only">Follow</h2>
                <ul class="text-sm text-ivory-100/80 max-sm:-mr-3 max-sm:flex sm:mt-3 sm:space-y-1">
                    @foreach (['Facebook' => 'social_facebook', 'Instagram' => 'social_instagram', 'TikTok' => 'social_tiktok'] as $network => $key)
                        @if ($url = $event->get($key))
                            <li>
                                <a class="inline-block py-1.5 hover:text-gold-300 max-sm:grid max-sm:size-11 max-sm:place-items-center" href="{{ $url }}" target="_blank" rel="noopener">
                                    <x-icon :name="strtolower($network)" class="sm:hidden" />
                                    <span class="max-sm:sr-only">{{ $network }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-ivory-100/10">
            <div class="wrap flex flex-wrap items-center justify-between gap-x-6 text-sm text-ivory-100/70 max-sm:pt-1 max-sm:pb-4 sm:py-4">
                <p class="max-sm:order-1 max-sm:text-xs">&copy; {{ date('Y') }} MaRadha Colombo</p>
                <div class="flex flex-wrap gap-x-6 max-sm:w-full max-sm:justify-between">
                    <a href="{{ $event->route('my-ticket') }}" class="py-3 hover:text-gold-300">Find my ticket</a>
                    <a href="{{ $event->route('terms') }}" class="py-3 hover:text-gold-300">Terms and refund policy</a>
                </div>
            </div>
        </div>
    </footer>
</x-layouts.document>
