<x-layouts.admin :title="$type->exists ? 'Edit '.$type->name : 'Add ticket type'">
    <form method="POST" action="{{ $type->exists ? $event->route('admin.ticket-types.update', $type) : $event->route('admin.ticket-types.store') }}" class="max-w-2xl space-y-6">
        @csrf
        @if ($type->exists) @method('PATCH') @endif
        <x-field name="name" label="Name" :value="$type->name" required maxlength="60" />
        <x-field name="description" label="Short description" :value="$type->description" maxlength="255" />
        <x-admin.area name="perks" label="What's included, one per line" :value="implode(PHP_EOL, $type->perks ?? [])" />
        <div class="grid gap-5 sm:grid-cols-3">
            <x-field name="price" label="Price per person (LKR)" type="number" step="0.01" min="1" :value="$type->price ? $type->price / 100 : null" required />
            <x-field name="quota" label="How many can be sold" type="number" min="0" :value="$type->quota" required />
            <x-field name="max_per_booking" label="Most in one booking" type="number" min="1" max="50" :value="$type->max_per_booking" required />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="sale_starts_at" label="On sale from (optional)" type="datetime-local" :value="$type->sale_starts_at?->format('Y-m-d\TH:i')" />
            <x-field name="sale_ends_at" label="On sale until (optional)" type="datetime-local" :value="$type->sale_ends_at?->format('Y-m-d\TH:i')" />
        </div>
        <x-admin.check name="is_active" label="Show this ticket on the site" :checked="$type->is_active" />
        <button class="btn btn-gold">Save</button>
    </form>
</x-layouts.admin>
