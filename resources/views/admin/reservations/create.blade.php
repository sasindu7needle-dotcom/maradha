<x-layouts.admin title="Add booking">
    <form method="POST" action="{{ $event->route('admin.reservations.store') }}" class="max-w-2xl space-y-6">
        @csrf
        <p>For walk-ins, VIPs and guests who pay the hotel directly. The ticket is made straight away.</p>
        <x-admin.select name="ticket_type_id" label="Ticket" :options="$types->mapWithKeys(fn ($type) => [$type->id => $type->name.', '.App\Support\Money::format($type->price).', '.$type->remaining().' left'])" required />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="quantity" label="How many people?" type="number" min="1" value="1" required />
            <x-admin.select name="method" label="Paid by" :options="['cash' => 'Cash', 'bank' => 'Bank transfer', 'complimentary' => 'Free of charge']" required />
        </div>
        @include('admin.reservations.guest-fields')
        <x-admin.check name="send" label="Send the ticket on WhatsApp and by email" checked />
        <p class="text-sm text-midnight-600">If the guest has booked with this number before, their name and email are updated. Without a number, they need an email or an admin to get in at the gate.</p>
        <button class="btn btn-gold">Make the ticket</button>
    </form>
</x-layouts.admin>
