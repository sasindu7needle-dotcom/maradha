<x-layouts.page title="Enter your code">
    <div x-data="otpForm({{ $wait }}, false, null, null)">
        @if ($developmentCode)
            <p class="mb-6 border-2 border-dashed border-berry-600 px-4 py-3 text-sm">Development only: your code is <strong class="text-base tabular-nums">{{ $developmentCode }}</strong>. Nothing was sent.</p>
        @endif

        {{-- Worded the same for every number, so it can't be used to find out who is coming. --}}
        <p>If <strong class="whitespace-nowrap">{{ $phone }}</strong> has a ticket, a 6-digit code is on its way {{ $emailOnly ? 'to the email address on the booking' : 'on WhatsApp' }}.</p>

        <x-code-form :action="$event->route('my-ticket.verify')" />

        <section class="mt-12 border-t border-midnight-900/15 pt-8">
            <h2 class="font-semibold">Didn't get it?</h2>
            <p class="mt-2 max-w-prose text-midnight-700">Check that this is the number the booking was made with.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="POST" action="{{ $event->route('my-ticket.resend') }}">
                    @csrf
                    <button class="btn btn-outline" :disabled="wait > 0" @disabled($wait > 0)>
                        <span x-text="wait > 0 ? `Resend in ${wait}s` : 'Resend'">Resend</span>
                    </button>
                </form>
                @if ($emailFallback)
                    <form method="POST" action="{{ $event->route('my-ticket.resend') }}">
                        @csrf
                        <input type="hidden" name="email" value="1">
                        <button class="btn btn-outline">Email it to me instead</button>
                    </form>
                @endif
                <form method="POST" action="{{ $event->route('my-ticket.leave') }}">
                    @csrf
                    <button class="btn btn-outline">Change number</button>
                </form>
            </div>
        </section>
    </div>
</x-layouts.page>
