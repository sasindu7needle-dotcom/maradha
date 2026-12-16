<x-layouts.admin title="Guests">
    <x-slot:actions><x-admin.export table="guests" /></x-slot:actions>
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <x-field name="q" label="Name, email or phone" type="search" :value="request('q')" />
        <x-admin.select name="blocked" label="Show" empty="Everyone" :value="request('blocked')" :options="['1' => 'Blocked only']" />
        <button class="btn btn-outline">Search</button>
    </form>
    <x-admin.table class="mt-6" :headings="['Name', 'Phone', 'Email', 'Bookings', 'Tickets', 'People', '']" :rows="$guests" empty="No guests match.">
        @foreach ($guests as $guest)
            <tr>
                <td><a href="{{ $event->route('admin.guests.show', $guest) }}" class="font-semibold underline underline-offset-4">{{ $guest->name ?? 'No name yet' }}</a></td>
                <td class="whitespace-nowrap">{{ $guest->phone_e164 }}</td>
                <td>{{ $guest->email }}</td>
                <td class="tabular-nums">{{ $guest->reservations_count }}</td>
                <td class="tabular-nums">{{ $guest->tickets_count }}</td>
                <td class="tabular-nums">{{ (int) $guest->people }}</td>
                <td>@if ($guest->is_blocked)<strong class="text-berry-600">Blocked</strong>@endif</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
