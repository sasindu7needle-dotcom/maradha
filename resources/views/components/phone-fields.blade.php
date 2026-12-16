@props(['countries'])
<div class="grid gap-5 sm:grid-cols-[15rem_1fr]">
    <div>
        <label for="country" class="mb-1.5 block text-sm font-medium">Country</label>
        <select id="country" name="country" autocomplete="country" class="field pr-10">
            @foreach ($countries as $iso => $label)
                <option value="{{ $iso }}" @selected(old('country', config('booking.default_country')) === $iso)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <x-field name="phone" label="WhatsApp number" type="tel" inputmode="tel" autocomplete="tel" placeholder="077 123 4567" required autofocus aria-describedby="phone-help" />
</div>
