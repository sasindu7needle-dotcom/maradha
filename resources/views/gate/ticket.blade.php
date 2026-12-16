@php
    $left = $ticket->remainingEntries();
    $payment = $reservation->payments->firstWhere('status', App\Enums\PaymentStatus::Paid);
    $status = $delivery['status'] ?? null;
    $canSend = $byWhatsApp || $byEmail;
@endphp
<x-layouts.gate :title="$ticket->reference">
    <a href="{{ route('gate.index') }}" class="-mt-3 self-start py-3 text-white/80 underline underline-offset-4">Back</a>

    <section class="rounded-sm bg-midnight-800 p-5">
        <div class="flex items-start justify-between gap-3">
            <h1 class="min-w-0 text-3xl leading-tight font-semibold break-words">{{ $guest->name }}</h1>
            <p class="shrink-0 bg-allow px-3 py-1 font-semibold text-midnight-950">Paid</p>
        </div>
        <p class="mt-1 text-white/80">{{ $event->name() }}, {{ $ticket->reference }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-4">
            <div><dt class="text-base text-white/75">Ticket</dt><dd class="font-semibold">{{ $reservation->ticketType->name }}</dd></div>
            <div><dt class="text-base text-white/75">Admits</dt><dd class="font-semibold">{{ $ticket->admits }}{{ $ticket->checked_in_count ? ", {$ticket->checked_in_count} inside" : '' }}</dd></div>
            <div><dt class="text-base text-white/75">WhatsApp</dt><dd class="text-base font-semibold whitespace-nowrap tabular-nums">{{ $guest->maskedPhone() ?? 'None' }}</dd></div>
            @if ($payment)
                <div><dt class="text-base text-white/75">Paid by</dt><dd class="font-semibold">{{ Str::headline($payment->method->value) }}</dd></div>
            @endif
            @if ($reservation->additional_guests)
                <div class="col-span-2"><dt class="text-base text-white/75">With</dt><dd>{{ implode(', ', $reservation->additional_guests) }}</dd></div>
            @endif
        </dl>
        @if ($ticket->checkins->isNotEmpty())
            <x-gate-history :checkins="$ticket->checkins" class="mt-5 border-t border-white/15 pt-4 text-base" />
        @endif
    </section>

    @if ($developmentCode)
        <p class="mt-5 border-2 border-dashed border-gold-400 px-4 py-3 text-base">Development only: the code is <strong id="dev-code" class="tabular-nums">{{ $developmentCode }}</strong>. Nothing was sent.</p>
    @endif

    <section x-data="delivery(@js($delivery), {{ $wait }}, @js(route('gate.code.status', $ticket->token, absolute: false)))" class="mt-6">
        @if (! $otp && $canSend)
            <p class="mb-3">We send a 6-digit code to the guest. They read it out to you.</p>
        @elseif ($delivery)
            {{-- The tick, double tick and colour follow WhatsApp, which staff already know. --}}
            <p role="status" class="flex items-center gap-3 text-xl font-semibold" :class="{ 'bg-deny px-4 py-3': current.status === 'failed' }">
                <span aria-hidden="true" x-show="current.status !== 'failed'" :class="current.status === 'read' ? 'text-[#53bdeb]' : 'text-white'" x-text="{ queued: '…', sent: '✓', delivered: '✓✓', read: '✓✓' }[current.status]"></span>
                <span x-text="current.text">{{ $delivery['text'] }}</span>
            </p>
        @endif

        @error('send')
            <p role="alert" class="mt-3 bg-deny px-4 py-3">{{ $message }}</p>
        @enderror

        @if ($otp)
            <form method="POST" action="{{ route('gate.admit', $ticket->token) }}" x-data="admission({{ $left }})" @submit.prevent="submit($el)" class="mt-6 space-y-6">
                @csrf
                <x-gate-people :$left id="people" />
                <div>
                    <label for="code" class="block font-semibold">Code from the guest</label>
                    <input id="code" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autocomplete="off" enterkeyhint="go"
                        class="mt-2 min-h-20 w-full rounded-sm border-0 bg-white text-center text-4xl font-semibold tracking-[0.3em] text-midnight-950 tabular-nums focus:ring-4 focus:ring-gold-400">
                    <x-gate-error name="code" />
                    <x-gate-error name="general" />
                </div>
                <button :disabled="busy" class="btn min-h-20 w-full bg-allow text-2xl text-midnight-950">Check and let in</button>
                <x-gate-flash />
            </form>
        @endif

        <div @class(['grid gap-3', 'mt-4' => ! $otp, 'mt-10' => $otp])>
            @if ($byWhatsApp)
                <form method="POST" action="{{ route('gate.code', $ticket->token) }}">
                    @csrf
                    <button :disabled="wait > 0" @class(['btn w-full', 'btn-gold min-h-20 text-xl' => ! $otp, 'btn-outline min-h-14 text-lg' => $otp])>
                        @if ($otp)
                            <span x-text="wait > 0 ? `Send again in ${wait}s` : 'Send again on WhatsApp'">Send again on WhatsApp</span>
                        @else
                            Send code on WhatsApp
                        @endif
                    </button>
                </form>
            @endif
            @if ($byEmail)
                <form method="POST" action="{{ route('gate.code', $ticket->token) }}" @if ($byWhatsApp && $otp?->channel !== App\Enums\OtpChannel::Email) x-show="current" @if (! $otp) x-cloak @endif @endif>
                    @csrf
                    <input type="hidden" name="email" value="1">
                    <button @class(['btn w-full', 'btn-gold min-h-20 text-xl' => ! $byWhatsApp && ! $otp, 'btn-outline min-h-14 text-lg' => $byWhatsApp || $otp])>{{ $byWhatsApp ? 'Send by email instead' : 'Send code by email' }}</button>
                </form>
            @endif
            @unless ($canSend)
                <p>This guest has no number or email, so use entry without a code.</p>
            @endunless
        </div>
    </section>

    <details class="mt-10 border-t border-white/15 pt-3" @if (! $canSend || $errors->hasAny(['reason', 'pin'])) open @endif>
        <summary class="cursor-pointer py-3 underline underline-offset-4">Let in without a code</summary>
        <form method="POST" action="{{ route('gate.override', $ticket->token) }}" x-data="admission({{ $left }})" @submit.prevent="submit($el)" class="mt-3 space-y-6 pb-4">
            @csrf
            <p>Check the guest's ID first. This is recorded with your name.</p>
            <x-gate-people :$left id="override-people" />
            <div>
                <label for="reason" class="block font-semibold">Why is there no code?</label>
                <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="255" required autocomplete="off" placeholder="Phone battery is dead, ID checked" class="mt-2 min-h-14 w-full rounded-sm border-0 bg-white px-4 text-lg text-midnight-950 focus:ring-4 focus:ring-gold-400">
                <x-gate-error name="reason" />
            </div>
            @unless (auth()->user()->isAdmin())
                <div>
                    <label for="pin" class="block font-semibold">Admin PIN</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" required autocomplete="off" class="mt-2 min-h-14 w-full rounded-sm border-0 bg-white px-4 text-2xl text-midnight-950 focus:ring-4 focus:ring-gold-400">
                    <x-gate-error name="pin" />
                </div>
            @endunless
            <x-gate-error name="general" />
            <button :disabled="busy" class="btn btn-outline min-h-16 w-full text-xl">Let in without a code</button>
            <x-gate-flash />
        </form>
    </details>
</x-layouts.gate>
