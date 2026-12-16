<x-layouts.admin title="Payments">
    <x-slot:actions><x-admin.export table="payments" /></x-slot:actions>
    @if ($owed)
        <p class="mb-6 max-w-2xl border-l-4 border-berry-600 bg-white p-5"><strong>{{ $owed }} {{ Str::plural('payment', $owed) }} to check.</strong> The money arrived, but the booking was cancelled or never got its seats. Refund the guest, then open the booking and mark it as refunded. <a href="{{ $event->route('admin.payments.index', ['status' => 'owed']) }}" class="underline underline-offset-4">Show them</a></p>
    @endif
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <x-admin.select name="status" label="Status" empty="Any" :value="request('status')" :options="['paid' => 'Paid', 'owed' => 'Paid, booking not valid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded']" />
        <x-field name="ref" label="Gateway reference" type="search" :value="request('ref')" />
        <button class="btn btn-outline">Filter</button>
    </form>
    <x-admin.table class="mt-6" :headings="['Date', 'Guest', 'Amount', 'Status', 'Method', 'Gateway reference', '']" :rows="$payments">
        @foreach ($payments as $payment)
            <tr>
                <td class="whitespace-nowrap">{{ ($payment->paid_at ?? $payment->created_at)->format('j M, g:i A') }}</td>
                <td><a href="{{ $event->route('admin.reservations.show', $payment->reservation) }}" class="font-semibold underline underline-offset-4">{{ $payment->reservation->guest->name }}</a></td>
                <td class="whitespace-nowrap tabular-nums">{{ App\Support\Money::format($payment->amount) }}</td>
                <td><x-admin.badge :status="$payment->status" /></td>
                <td>{{ Str::headline($payment->method->value) }}</td>
                <td class="break-all">{{ $payment->gateway_ref }}</td>
                <td><a href="{{ $event->route('admin.payments.show', $payment) }}" class="underline underline-offset-4">Details<span class="sr-only"> of payment {{ $payment->id }}</span></a></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
