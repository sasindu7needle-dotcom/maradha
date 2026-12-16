<x-layouts.booking title="You're booked" :step="5">
    <div class="flex items-center gap-3 sm:gap-4">
        <svg viewBox="0 0 48 48" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" @class(['size-11 shrink-0 sm:size-14 stroke-pine-600', 'tick' => session('justPaid')])>
            <circle cx="24" cy="24" r="21" pathLength="1" transform="rotate(-90 24 24)" />
            <path d="M15 25l6.500 6.500L34 18" pathLength="1" />
        </svg>
        <p class="min-w-0 sm:text-lg">
            We're sending your ticket to
            @if ($phone)
                <strong class="whitespace-nowrap">{{ $phone }}</strong> on WhatsApp and to
            @endif
            <strong class="break-words">{{ $reservation->guest->email }}</strong>.
        </p>
    </div>

    <x-ticket-pass :$ticket :qr="$pdf->qr($ticket)" @class(['mx-auto mt-6 max-w-md sm:mt-8', 'pass-in' => session('justPaid')]) />

    <div class="mx-auto mt-5 flex max-w-md flex-wrap gap-3">
        <a href="{{ $pdf->downloadUrl($ticket) }}" class="btn btn-gold flex-1 px-3 whitespace-nowrap">Download PDF</a>
        @if ($calendar = $pdf->calendarUrl($ticket))
            <a href="{{ $calendar }}" target="_blank" rel="noopener" class="btn btn-outline flex-1 px-3 whitespace-nowrap">Add to calendar</a>
        @endif
    </div>

    <p class="mx-auto mt-6 max-w-md text-midnight-700 max-sm:text-sm">Lost it later? Get it back any time from <a href="{{ $event->route('my-ticket') }}" class="underline underline-offset-4">Find my ticket</a> with your phone number.</p>
</x-layouts.booking>
