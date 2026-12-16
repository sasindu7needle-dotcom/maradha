<x-layouts.admin title="Promo codes">
    <form method="POST" action="{{ $event->route('admin.promo-codes.store') }}" class="grid max-w-4xl gap-5 rounded-sm bg-white p-5 sm:grid-cols-3">
        @csrf
        <x-field name="code" label="Code" required maxlength="40" autocomplete="off" />
        <x-admin.select name="type" label="Discount" :options="['percent' => 'Percent', 'fixed' => 'LKR off the total']" />
        <x-field name="value" label="Amount" type="number" step="0.01" min="1" required />
        <x-field name="usage_limit" label="Most uses (optional)" type="number" min="1" />
        <x-field name="expires_at" label="Ends (optional)" type="datetime-local" />
        <div class="flex items-end"><button class="btn btn-gold">Add code</button></div>
    </form>
    <x-admin.table class="mt-8" :headings="['Code', 'Discount', 'Used', 'Ends', '']" :rows="$codes">
        @foreach ($codes as $code)
            <tr>
                <td class="font-semibold">{{ $code->code }}</td>
                <td>{{ $code->type === App\Enums\DiscountType::Percent ? $code->value.'%' : App\Support\Money::format($code->value) }}</td>
                <td class="tabular-nums">{{ $code->uses }}{{ $code->usage_limit ? " of {$code->usage_limit}" : '' }}</td>
                <td>{{ $code->expires_at?->format('j M Y, g:i A') }}</td>
                <td><form method="POST" action="{{ $event->route('admin.promo-codes.update', $code) }}">@csrf @method('PATCH')<button name="is_active" value="{{ $code->is_active ? 0 : 1 }}" class="btn btn-outline">{{ $code->is_active ? 'Switch off' : 'Switch on' }}</button></form></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
