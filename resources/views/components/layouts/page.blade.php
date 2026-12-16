{{-- A simple ivory page with a heading, outside the booking steps. --}}
@props(['title'])
<x-layouts.public :$title>
    <div class="bg-ivory-100 text-midnight-900">
        <div class="h-18 bg-midnight-900"></div>
        <div class="mx-auto min-h-[60dvh] max-w-2xl px-5 py-10 sm:py-14">
            <h1 class="font-display text-4xl font-semibold text-balance sm:text-5xl">{{ $title }}</h1>
            <x-status :message="session('status')" class="mt-6" />
            <div class="mt-6">{{ $slot }}</div>
        </div>
    </div>
</x-layouts.public>
