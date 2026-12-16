{{-- The pretend payment provider's page. Never reachable in production. --}}
@php($amount = App\Support\Money::format($payment->amount))
<x-layouts.document title="Test payment" class="bg-ivory-200 text-midnight-900">
    <p class="bg-berry-600 px-5 py-2.5 text-center text-sm font-semibold text-ivory-50">Test mode. Don't enter a real card: no money is taken.</p>

    <main x-data="mockCheckout" class="mx-auto my-6 max-w-md px-4 sm:my-12">
        <div class="relative overflow-hidden rounded-sm bg-white">
            <header class="flex items-end justify-between gap-4 bg-midnight-900 px-6 py-5 text-ivory-100">
                <x-brand />
                <p class="text-right text-2xl font-semibold tabular-nums">{{ $amount }}</p>
            </header>

            <form method="POST" action="{{ request()->getRequestUri() }}" @submit.prevent="pay($el)" class="space-y-5 px-6 py-7">
                @csrf
                <div>
                    <h1 class="text-lg font-semibold">Pay by card</h1>
                    <p class="text-sm text-midnight-700">{{ $payment->reservation->quantity }} × {{ $payment->reservation->ticketType->name }}, {{ $event->name() }}</p>
                </div>
                <x-field name="card" label="Card number" inputmode="numeric" autocomplete="off" placeholder="4242 4242 4242 4242" required @input="spaced($event)" class="tabular-nums" />
                <div class="grid grid-cols-2 gap-4">
                    <x-field name="expiry" label="Expiry (MM/YY)" inputmode="numeric" autocomplete="off" placeholder="12/28" required @input="expiry($event)" class="tabular-nums" />
                    <x-field name="cvv" label="CVV" inputmode="numeric" autocomplete="off" placeholder="123" maxlength="4" required class="tabular-nums" />
                </div>
                <x-field name="holder" label="Name on card" autocomplete="off" required />
                <button class="btn btn-gold w-full" :disabled="processing">Pay {{ $amount }}</button>
                <p class="text-center"><a href="{{ $event->route('reserve.payment') }}" class="inline-block py-2 text-sm underline underline-offset-4">Cancel and go back</a></p>
            </form>

            <div x-show="processing" x-cloak role="status" class="absolute inset-0 grid place-content-center justify-items-center gap-5 bg-white text-center">
                <span class="size-12 animate-spin rounded-full border-4 border-ivory-200 border-t-gold-400" aria-hidden="true"></span>
                <p class="font-semibold">Processing your payment</p>
                <p class="text-sm text-midnight-700">Please don't close this page.</p>
            </div>
        </div>

        <dl class="mt-6 space-y-1 text-sm">
            <div class="flex justify-between gap-4"><dt>Payment succeeds</dt><dd class="font-semibold tabular-nums">4242 4242 4242 4242</dd></div>
            <div class="flex justify-between gap-4"><dt>Payment is declined</dt><dd class="font-semibold tabular-nums">4000 0000 0000 0002</dd></div>
        </dl>
        <p class="mt-2 text-sm text-midnight-700">Use any future expiry date, CVV and name.</p>
    </main>
</x-layouts.document>
