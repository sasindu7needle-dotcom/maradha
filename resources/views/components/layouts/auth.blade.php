@props(['title', 'intro' => null])
<x-layouts.document :$title class="grid place-items-center bg-midnight-900 px-5 py-10 text-ivory-100">
    <main class="w-full max-w-sm">
        <a href="{{ $event->route('home') }}" aria-label="MaRadha Colombo, home"><x-brand /></a>
        <h1 class="mt-10 font-display text-4xl font-medium">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-2 text-sm leading-relaxed text-ivory-100/75">{{ $intro }}</p>
        @endif
        <x-status :message="session('status')" class="mt-6" />
        <div class="mt-8">{{ $slot }}</div>
    </main>
</x-layouts.document>
