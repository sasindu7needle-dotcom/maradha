<x-layouts.admin title="Tickets and seats">
    <x-slot:actions><a href="{{ $event->route('admin.ticket-types.create') }}" class="btn btn-gold">Add ticket type</a></x-slot:actions>
    @error('type')<p role="alert" class="mb-6 rounded-sm bg-berry-600 px-4 py-3 text-ivory-50">{{ $message }}</p>@enderror
    @if ($types->isNotEmpty())
        <form method="POST" action="{{ $event->route('admin.ticket-types.seats') }}" class="mb-8 max-w-4xl rounded-sm bg-white p-5">
            @csrf
            @method('PUT')
            <h2 class="font-semibold">How many seats</h2>
            <p class="mt-1 text-sm text-midnight-600">For the {{ $event->name() }} only. Online sales stop at the total, even if a ticket has seats left. Leave the total blank to use only the numbers of each ticket.</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['capacity', 'capacity', 'Total for the event', $event->get('capacity'), $types->sum('taken')], ...$types->map(fn ($type) => ["quota.{$type->id}", "quota[{$type->id}]", $type->name, $type->quota, $type->taken])] as [$key, $name, $label, $value, $taken])
                    <div>
                        <label for="{{ $key }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                        <input id="{{ $key }}" name="{{ $name }}" type="number" min="{{ $key === 'capacity' ? max(1, (int) $taken) : (int) $taken }}" max="100000" value="{{ old($key, $value) }}" @required($key !== 'capacity') class="field">
                        <p class="mt-1 text-sm text-midnight-600">{{ (int) $taken }} sold or on hold</p>
                        @error($key)<p role="alert" class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <button class="btn btn-gold mt-5">Save seats</button>
        </form>
    @endif
    <x-admin.table :headings="['Name', 'Price', 'Sold or on hold', 'On sale', 'Order', '']" :rows="$types" empty="No ticket types yet. Nothing can be sold until you add one.">
        @foreach ($types as $type)
            <tr>
                <td class="font-semibold">{{ $type->name }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ App\Support\Money::format($type->price) }}</td>
                <td class="tabular-nums">{{ (int) $type->taken }} of {{ $type->quota }}</td>
                <td>{{ ! $type->is_active ? 'Switched off' : ($type->isOnSale() ? 'Yes' : ($type->sale_starts_at?->isFuture() ? 'From '.$type->sale_starts_at->format('j M, g:i A') : 'Ended '.$type->sale_ends_at->format('j M, g:i A'))) }}</td>
                <td><x-admin.move :action="$event->route('admin.ticket-types.move', $type)" :first="$loop->first" :last="$loop->last" :name="$type->name" /></td>
                <td><div class="flex gap-2"><a href="{{ $event->route('admin.ticket-types.edit', $type) }}" class="btn btn-outline">Edit</a>@if (! $type->reservations_count)<x-admin.delete :action="$event->route('admin.ticket-types.destroy', $type)" :question="'Delete '.$type->name.'?'" />@endif</div></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
