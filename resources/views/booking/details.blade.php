@php
    $oldNames = old('additional_guests', $reservation->additional_guests ?? []);
    $terms = old('terms', $reservation->terms_accepted_at);
@endphp
<x-layouts.booking title="Your details" :step="3">
    @if (! $selected)
        <p class="text-lg leading-relaxed">Sorry, tickets sold out while you were booking. If someone's hold runs out, seats may open up again in the next few minutes.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $event->route('reserve.details') }}" class="btn btn-gold">Check again</a>
            <a href="{{ $event->route('home') }}" class="btn btn-outline">Back to the event</a>
        </div>
    @else
    <form method="POST" action="{{ $event->route('reserve.details.store') }}" x-data="detailsForm(@js($tickets), @js(old('ticket', $selected)), {{ (int) old('quantity', $reservation->quantity) }}, @js(array_values((array) $oldNames)))" class="space-y-10">
        @csrf

        <fieldset>
            <legend class="font-display text-2xl font-semibold">Ticket</legend>
            <div class="mt-4 space-y-3">
                @foreach ($tickets as $ticket)
                    <label @class(['flex min-h-16 items-center gap-4 rounded-sm border-2 bg-white px-4 py-3 has-checked:border-gold-400', 'cursor-pointer border-ivory-200' => $ticket['available'], 'border-transparent opacity-60' => ! $ticket['available']])>
                        <input type="radio" name="ticket" value="{{ $ticket['slug'] }}" x-model="slug" @checked(old('ticket', $selected) === $ticket['slug']) @disabled(! $ticket['available']) class="size-5 text-gold-700 focus:ring-gold-400">
                        <span class="flex-1 font-semibold">{{ $ticket['name'] }}</span>
                        <span class="tabular-nums">{{ $ticket['available'] ? App\Support\Money::format($ticket['price']) : 'Not available' }}</span>
                    </label>
                @endforeach
            </div>
            @error('ticket')<p role="alert" class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror

            <div class="mt-5">
                <label for="quantity" class="mb-1.5 block text-sm font-medium">How many people?</label>
                <select id="quantity" name="quantity" x-model.number="quantity" class="field w-28">
                    @for ($n = 1; $n <= max($tickets->max('max'), 1); $n++)
                        <option value="{{ $n }}" x-show="{{ $n }} <= max" :disabled="{{ $n }} > max" @selected((int) old('quantity', $reservation->quantity) === $n)>{{ $n }}</option>
                    @endfor
                </select>
                @error('quantity')<p role="alert" class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="font-display text-2xl font-semibold">You</legend>
            <x-field name="name" label="Full name" :value="$guest->name" required autocomplete="name" maxlength="100" />
            <x-field name="email" label="Email, for a copy of your ticket" type="email" :value="$guest->email" required autocomplete="email" />
            <div>
                <p class="text-sm font-medium">WhatsApp number</p>
                <p class="mt-1">{{ $phone }}@if ($reservation->verified_by !== App\Enums\OtpChannel::Email) <span class="font-medium text-pine-600">Verified</span>@endif</p>
            </div>
            @if (config('booking.ask_nic'))
                <x-field name="nic" label="NIC or passport number (optional)" autocomplete="off" maxlength="30" />
            @endif
        </fieldset>

        <fieldset x-show="quantity > 1" x-cloak class="space-y-4">
            <legend class="font-display text-2xl font-semibold">Your guests (optional)</legend>
            <template x-for="i in Math.max(0, quantity - 1)" :key="i">
                <div>
                    <label :for="`guest-${i}`" class="mb-1.5 block text-sm font-medium" x-text="`Guest ${i + 1}`"></label>
                    <input :id="`guest-${i}`" type="text" name="additional_guests[]" maxlength="100" x-model="names[i - 1]" autocomplete="off" class="field">
                </div>
            </template>
        </fieldset>

        <div>
            <label for="special_requests" class="mb-1.5 block text-sm font-medium">Special requests (optional)</label>
            <textarea id="special_requests" name="special_requests" rows="3" maxlength="500" placeholder="Allergies, accessibility needs, a celebration" class="field py-3">{{ old('special_requests', $reservation->special_requests) }}</textarea>
            @error('special_requests')<p role="alert" class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
        </div>

        @if (config('booking.promo_codes'))
            <div class="max-w-xs">
                <x-field name="promo_code" label="Promo code (optional)" :value="$reservation->promoCode?->code" maxlength="40" autocomplete="off" />
                <p class="mt-1.5 text-sm text-midnight-700">The discount is taken off on the next page.</p>
            </div>
        @endif

        <div class="space-y-2">
            <label class="flex min-h-11 items-center gap-3">
                <input type="checkbox" name="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in', $guest->whatsapp_opt_in)) class="size-5 shrink-0 rounded-sm text-gold-700 focus:ring-gold-400">
                Send me event updates on WhatsApp
            </label>
            <label class="flex min-h-11 items-center gap-3">
                <input type="checkbox" name="terms" value="1" required @checked($terms) class="size-5 shrink-0 rounded-sm text-gold-700 focus:ring-gold-400">
                <span>I accept the <a href="{{ $event->route('terms') }}" target="_blank" class="underline underline-offset-4">terms and refund policy</a></span>
            </label>
            @error('terms')<p role="alert" class="rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-5 bg-midnight-900 p-6 text-ivory-100">
            <p aria-live="polite">
                <span class="block text-sm text-ivory-100/80" x-text="`${quantity} × ${ticket?.name ?? ''}`"></span>
                <span class="text-3xl font-semibold tabular-nums" x-text="total"></span>
            </p>
            <button class="btn btn-gold w-full sm:w-auto">Hold my seats</button>
            <p class="w-full text-sm text-ivory-100/80">We'll keep your seats for {{ config('booking.hold_minutes') }} minutes while you pay.</p>
        </div>
    </form>
    @endif
</x-layouts.booking>
