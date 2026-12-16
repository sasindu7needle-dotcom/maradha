<x-layouts.page title="Find my ticket">
    <form method="POST" action="{{ $event->route('my-ticket.send') }}" class="space-y-5">
        @csrf
        <x-phone-fields :$countries />
        <p id="phone-help" class="text-midnight-700">Enter the number you booked with. {{ $emailOnly ? "We'll email a 6-digit code to the address on the booking." : "We'll send it a 6-digit code on WhatsApp." }}</p>
        <button class="btn btn-gold w-full sm:w-auto">Send my code</button>
    </form>
</x-layouts.page>
