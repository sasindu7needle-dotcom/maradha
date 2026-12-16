<x-layouts.admin :title="$guest->name ?? 'Guest'">
    <x-slot:actions>
        <form method="POST" action="{{ $event->route('admin.guests.block', $guest) }}">
            @csrf
            @method('PATCH')
            <button name="blocked" value="{{ $guest->is_blocked ? 0 : 1 }}" class="btn btn-outline">{{ $guest->is_blocked ? 'Unblock guest' : 'Block guest' }}</button>
        </form>
    </x-slot:actions>
    @if ($guest->is_blocked)<p class="mb-6 max-w-2xl border-l-4 border-berry-600 bg-white p-5">Blocked: this guest can't book online for either event. Tickets they already have still work until you cancel them.</p>@endif
    <dl class="grid max-w-3xl gap-5 rounded-sm bg-white p-5 sm:grid-cols-2">
        <div><dt class="text-sm text-midnight-600">Phone</dt><dd class="mt-1 font-semibold">{{ $guest->phone_e164 ?? 'None' }}{{ $guest->phone_verified_at ? ', verified' : '' }}</dd></div>
        <div><dt class="text-sm text-midnight-600">Email</dt><dd class="mt-1 font-semibold break-words">{{ $guest->email ?? 'None' }}{{ $guest->email_verified_at ? ', verified' : '' }}</dd></div>
        <div><dt class="text-sm text-midnight-600">Wants updates on WhatsApp</dt><dd class="mt-1 font-semibold">{{ $guest->whatsapp_opt_in ? 'Yes' : 'No' }}</dd></div>
        <div><dt class="text-sm text-midnight-600">First seen</dt><dd class="mt-1 font-semibold">{{ $guest->created_at->format('j M Y, g:i A') }}</dd></div>
    </dl>
    <h2 class="mt-8 mb-3 font-semibold">Bookings</h2>
    <x-admin.table :headings="['Booked', 'Event', 'Ticket', 'Reference', 'Status', 'Total', '']" :rows="$reservations">
        @foreach ($reservations as $reservation)
            <tr>
                <td class="whitespace-nowrap">{{ $reservation->created_at->format('j M, g:i A') }}</td>
                <td>{{ $reservation->event->label() }}</td>
                <td>{{ $reservation->ticketType ? $reservation->quantity.' × '.$reservation->ticketType->name : 'Not chosen' }}</td>
                <td class="whitespace-nowrap">{{ $reservation->ticket?->reference }}</td>
                <td><x-admin.badge :status="$reservation->status" /></td>
                <td class="whitespace-nowrap tabular-nums">{{ App\Support\Money::format($reservation->total) }}</td>
                <td><a href="{{ $event->for($reservation->event)->route('admin.reservations.show', $reservation) }}" class="underline underline-offset-4">Open</a></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
