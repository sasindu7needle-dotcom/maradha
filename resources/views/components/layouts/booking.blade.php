{{-- Every step of the booking wizard. --}}
@props(['title', 'step'])
@php($steps = ['Number', 'Code', 'Details', 'Payment', 'Ticket'])
<x-layouts.public :$title>
    <div class="bg-ivory-100 text-midnight-900">
        <div class="bg-midnight-900 pt-24 pb-6 text-ivory-100">
            <nav aria-label="Booking progress" class="mx-auto max-w-2xl px-5">
                <ol class="grid grid-cols-5 gap-1.5 text-sm max-[22rem]:text-xs">
                    @foreach ($steps as $i => $name)
                        <li @if ($i + 1 === $step) aria-current="step" @endif @class(['border-t-4 pt-2', 'border-gold-400' => $i < $step, 'border-midnight-600' => $i >= $step, 'font-semibold' => $i + 1 === $step, 'text-ivory-100/75' => $i + 1 !== $step])>
                            {{ $name }}@if ($i + 1 < $step)<span class="sr-only"> (done)</span>@endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        </div>
        <div class="mx-auto min-h-[60dvh] max-w-2xl px-5 py-10 sm:py-14">
            <h1 class="font-display text-4xl font-semibold text-balance sm:text-5xl">{{ $title }}</h1>
            <x-status :message="session('status')" class="mt-6" />
            <div class="mt-6">{{ $slot }}</div>
        </div>
    </div>
</x-layouts.public>
