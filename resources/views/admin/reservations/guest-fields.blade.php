@props(['guest' => null, 'reservation' => null])
<div class="grid gap-5 sm:grid-cols-2">
    <x-field name="name" label="Name" :value="$guest?->name" required maxlength="100" autocomplete="off" />
    <x-field name="phone" label="WhatsApp number" type="tel" :value="$guest?->phone_e164" autocomplete="off" />
    <x-field name="email" label="Email" type="email" :value="$guest?->email" autocomplete="off" />
</div>
<x-admin.area name="additional_guests" label="Other guests, one per line" :value="implode(PHP_EOL, $reservation?->additional_guests ?? [])" />
<x-admin.area name="special_requests" label="Special requests" :value="$reservation?->special_requests" rows="2" maxlength="500" />
