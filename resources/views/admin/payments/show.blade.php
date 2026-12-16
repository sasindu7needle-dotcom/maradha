<x-layouts.admin title="Payment">
    @if ($owed)<p class="mb-6 max-w-2xl border-l-4 border-berry-600 bg-white p-5">The money arrived, but this booking isn't valid. The guest is owed a refund.</p>@endif
    <dl class="grid max-w-3xl grid-cols-2 gap-5 rounded-sm bg-white p-5 sm:grid-cols-3">
        <div><dt class="text-sm text-midnight-600">Status</dt><dd class="mt-1"><x-admin.badge :status="$payment->status" /></dd></div>
        @foreach (['Amount' => App\Support\Money::format($payment->amount), 'Method' => Str::headline($payment->method->value), 'Gateway' => $payment->gateway, 'Gateway reference' => $payment->gateway_ref, 'Started' => $payment->created_at->format('j M Y, g:i:s A'), 'Paid' => $payment->paid_at?->format('j M Y, g:i:s A')] as $label => $value)
            @if (filled($value))<div><dt class="text-sm text-midnight-600">{{ $label }}</dt><dd class="mt-1 font-semibold break-all">{{ $value }}</dd></div>@endif
        @endforeach
        <div><dt class="text-sm text-midnight-600">Booking</dt><dd class="mt-1"><a href="{{ $event->route('admin.reservations.show', $payment->reservation) }}" class="font-semibold underline underline-offset-4">{{ $payment->reservation->guest->name }}</a></dd></div>
    </dl>
    <h2 class="mt-8 font-semibold">What the gateway sent</h2>
    <pre class="mt-3 max-w-3xl overflow-x-auto rounded-sm bg-midnight-900 p-5 text-sm text-ivory-100">{{ $payment->payload === null ? 'Nothing' : json_encode($payment->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
</x-layouts.admin>
