@php
    $byEmail = $otp?->channel === App\Enums\OtpChannel::Email;
    $resend = $emailOnly ? 'Resend by email' : 'Resend on WhatsApp';
@endphp
<x-layouts.booking title="Enter your code" :step="2">
    <div x-data="otpForm({{ $wait }}, @js($failed), @js($event->route('reserve.verify.status', absolute: false)), @js($otp?->whatsappMessage?->status?->value))">
        @if ($developmentCode)
            <p class="mb-6 border-2 border-dashed border-berry-600 px-4 py-3 text-sm">Development only: your code is <strong class="text-base tabular-nums">{{ $developmentCode }}</strong>. Nothing was sent on WhatsApp.</p>
        @endif

        <p>We sent a 6-digit code to <strong class="whitespace-nowrap">{{ $byEmail ? $otp->destination : $phone }}</strong> {{ $byEmail ? 'by email' : 'on WhatsApp' }}.</p>

        @unless ($emailOnly)
        <div x-show="failed" @unless ($failed) x-cloak @endunless role="alert" class="mt-6 bg-berry-600 px-4 py-3 text-ivory-50">
            We couldn't reach this number on WhatsApp. Check that it's right and that it has WhatsApp{{ $emailFallback ? ', or get your code by email below' : '' }}.
        </div>
        @endunless

        <x-code-form :action="$event->route('reserve.verify.store')" />

        <section class="mt-12 border-t border-midnight-900/15 pt-8">
            <h2 class="font-semibold">Didn't get it?</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="POST" action="{{ $event->route('reserve.verify.resend') }}">
                    @csrf
                    <button class="btn btn-outline" :disabled="wait > 0" @disabled($wait > 0)>
                        <span x-text="wait > 0 ? `{{ $resend }} in ${wait}s` : '{{ $resend }}'">{{ $resend }}</span>
                    </button>
                </form>
                <form method="POST" action="{{ $event->route('reserve.restart') }}">
                    @csrf
                    <button class="btn btn-outline">Change number</button>
                </form>
            </div>

            @if ($emailFallback)
                <details class="mt-6" @if ($failed || $errors->has('email')) open @endif :open="failed || $el.open">
                    <summary class="inline-block cursor-pointer py-2 underline underline-offset-4">Get the code by email instead</summary>
                    <form method="POST" action="{{ $event->route('reserve.verify.email') }}" class="mt-3 max-w-sm space-y-4">
                        @csrf
                        <x-field name="email" label="Email" type="email" required autocomplete="email" />
                        <button class="btn btn-outline">Email me a code</button>
                    </form>
                </details>
            @endif
        </section>
    </div>
</x-layouts.booking>
