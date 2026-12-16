{{-- A ticket on screen, laid out like the PDF. Expects reservation.guest and .ticketType to be loaded. --}}
@props(['ticket', 'qr'])
@php
    $reservation = $ticket->reservation;
    $event = $event->for($reservation->event); // "Find my ticket" lists both parties' tickets
@endphp
<article {{ $attributes->class('pass text-ivory-100') }}>
    <div class="pass-top rounded-t-md border-t-4 border-gold-400 bg-midnight-900 px-5 pt-5 pb-6 sm:p-8">
        <x-brand />
        <p class="mt-4 font-display text-3xl leading-none font-semibold text-balance text-gold-300 sm:mt-6 sm:text-4xl">{{ $event->name() }}</p>
        <p class="mt-2.5 max-sm:text-sm">{{ $event->startsAt()?->format("l j F Y, g:i\u{A0}A") }}</p>
        <p class="text-ivory-100/80 max-sm:text-sm">{{ $event->get('venue') }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-3 border-t border-ivory-100/15 pt-4 sm:mt-6 sm:gap-y-4 sm:pt-6">
            <div class="col-span-2"><dt class="text-xs text-ivory-100/75 sm:text-sm">Guest</dt><dd class="font-semibold break-words sm:text-lg">{{ $reservation->guest->name }}</dd></div>
            <div><dt class="text-xs text-ivory-100/75 sm:text-sm">Ticket</dt><dd class="font-semibold sm:text-lg">{{ $reservation->ticketType->name }}</dd></div>
            <div><dt class="text-xs text-ivory-100/75 sm:text-sm">Admits</dt><dd class="font-semibold sm:text-lg">{{ $ticket->admits }} {{ Str::plural('person', $ticket->admits) }}</dd></div>
        </dl>
    </div>
    <div class="pass-stub rounded-b-md bg-white px-5 pb-5 text-center text-midnight-900 sm:pb-6">
        <div class="border-t-2 border-dashed border-midnight-900/25 pt-4 sm:pt-6">
            <img src="{{ $qr }}" alt="QR code for ticket {{ $ticket->reference }}" width="224" height="224" class="mx-auto size-52 sm:size-56">
            <p class="mt-1 text-xl font-semibold whitespace-nowrap tabular-nums sm:mt-3 sm:text-2xl">{{ $ticket->reference }}</p>
            <p class="mt-0.5 text-sm text-midnight-700">Show this at the gate</p>
        </div>
    </div>
</article>
