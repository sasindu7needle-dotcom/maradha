<x-layouts.admin title="Reservations">
    <x-slot:actions>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $event->route('admin.reservations.create') }}" class="btn btn-gold">Add booking</a>
            <a href="{{ $event->route('admin.export.guest-list') }}" class="btn btn-outline">Guest list for the door (PDF)</a>
            <x-admin.export table="reservations" :query="request()->except('page')" />
        </div>
    </x-slot:actions>

    <form method="GET" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto] xl:items-end">
        <x-field name="q" label="Reference, name, email or phone" type="search" :value="request('q')" />
        <x-admin.select name="status" label="Status" empty="Any" :value="request('status')" :options="collect(App\Enums\ReservationStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
        <x-admin.select name="type" label="Ticket" empty="Any" :value="request('type')" :options="$types" />
        <x-field name="date" label="Booked on" type="date" :value="request('date')" />
        <x-admin.select name="inside" label="Checked in" empty="Any" :value="request('inside')" :options="['yes' => 'Yes', 'no' => 'No']" />
        <button class="btn btn-outline">Search</button>
    </form>

    <x-admin.table class="mt-6" :headings="['Guest', 'Ticket', 'Status', 'Total', 'Inside', 'Booked', '']" :rows="$reservations" empty="No bookings match.">
        @foreach ($reservations as $reservation)
            <tr>
                <td><a href="{{ $event->route('admin.reservations.show', $reservation) }}" class="font-semibold underline underline-offset-4">{{ $reservation->guest->name ?? 'No name yet' }}</a><br><span class="text-midnight-600">{{ $reservation->ticket?->reference ?? $reservation->guest->phone_e164 }}</span></td>
                <td>{{ $reservation->ticketType ? $reservation->quantity.' × '.$reservation->ticketType->name : '' }}</td>
                <td><x-admin.badge :status="$reservation->status" /></td>
                <td class="whitespace-nowrap tabular-nums">{{ $reservation->ticket_type_id ? App\Support\Money::format($reservation->total) : '' }}</td>
                <td class="tabular-nums">{{ $reservation->ticket ? "{$reservation->ticket->checked_in_count} of {$reservation->ticket->admits}" : '' }}</td>
                <td class="whitespace-nowrap">{{ $reservation->created_at->format('j M, g:i A') }}</td>
                <td><x-admin.delete :action="$event->route('admin.reservations.destroy', $reservation)" :question="'Delete the booking for '.($reservation->guest->name ?? $reservation->guest->phone_e164 ?? 'this guest').' for good? This can\'t be undone.'" /></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
