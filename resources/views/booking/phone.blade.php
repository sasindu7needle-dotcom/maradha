<x-layouts.booking title="What's your WhatsApp number?" :step="1">
    @if ($onSale)
        @if ($ticket)
            <p class="mb-6">You chose <strong>{{ $ticket->name }}</strong>, {{ App\Support\Money::format($ticket->price) }} per person. You can change it later.</p>
        @endif
        <form method="POST" action="{{ $event->route('reserve.phone') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="ticket" value="{{ $ticket?->slug }}">
            <input type="hidden" name="quantity" value="{{ $quantity }}">
            <x-phone-fields :$countries />
            @if ($emailOnly)
                <x-field name="email" label="Email" type="email" required autocomplete="email" />
            @endif
            <p id="phone-help" class="text-midnight-700">{{ $emailOnly ? "We'll send a 6-digit code to your email." : "We'll send a 6-digit code to this number on WhatsApp." }} Country not listed? Type the full number starting with +.</p>
            <button class="btn btn-gold w-full sm:w-auto">Send my code</button>
        </form>
        <p class="mt-8">Already booked? <a href="{{ $event->route('my-ticket') }}" class="inline-block py-2 underline underline-offset-4">Find my ticket</a></p>
    @else
        <p class="text-lg leading-relaxed">Tickets aren't on sale at the moment. They may have sold out, or sales may have closed.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            @if ($whatsapp = $event->get('contact_whatsapp'))
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener" class="btn btn-gold">Ask us on WhatsApp</a>
            @endif
            <a href="{{ $event->route('home') }}#tickets" class="btn btn-outline">Back to tickets</a>
        </div>
    @endif
</x-layouts.booking>
