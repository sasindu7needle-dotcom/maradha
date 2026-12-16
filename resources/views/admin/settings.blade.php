@php($text = fn (string $key) => $event->get($key))
<x-layouts.admin title="Settings">
    <form method="POST" action="{{ $event->route('admin.settings.update') }}" class="max-w-3xl space-y-10">
        @csrf
        @method('PUT')
        @if ($errors->any() && ! $errors->has('test_phone'))<p role="alert" class="rounded-sm bg-berry-600 px-4 py-3 text-ivory-50">Some answers need another look. Nothing was saved.</p>@endif

        <section class="space-y-5">
            <h2 class="font-display text-2xl font-semibold">Sales and notices</h2>
            <x-admin.check name="sales_open" label="Tickets can be bought online" :checked="$event->flag('sales_open', true)" />
            <x-field name="banner" label="Notice across the bottom of the site (leave blank for none)" :value="$text('banner')" maxlength="200" />
        </section>

        <section class="space-y-5">
            <h2 class="font-display text-2xl font-semibold">The event</h2>
            <p class="text-sm text-midnight-600">These appear on the site, tickets and messages. Tickets already sent as PDFs keep the old details. A blank field goes back to the value set on the server, if there is one.</p>
            <x-field name="name" label="Name" :value="$text('name')" required maxlength="60" />
            <x-field name="hero_text" label="Text under the date on the landing page (optional)" :value="$text('hero_text')" maxlength="300" />
            <div class="grid gap-5 sm:grid-cols-3">
                <x-field name="date" label="Date" type="date" :value="$text('date')" required />
                <x-field name="start_time" label="Starts" type="time" :value="$text('start_time')" required />
                <x-field name="end_time" label="Ends (may be after midnight)" type="time" :value="$text('end_time')" />
            </div>
            <x-field name="venue" label="Venue and address" :value="$text('venue')" required maxlength="255" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="dress_code" label="Dress code" :value="$text('dress_code')" maxlength="100" />
                <x-field name="capacity" label="Most guests in the venue" type="number" min="1" :value="$text('capacity')" />
            </div>
            <x-admin.area name="terms" label="Terms and refund policy" :value="$text('terms')" rows="8" />
        </section>

        <section class="space-y-5">
            <h2 class="font-display text-2xl font-semibold">Contact and links</h2>
            @if ($event->party() !== App\Enums\Party::Christmas)<p class="text-sm text-midnight-600">These and the venue follow the Christmas party's settings until you change them here.</p>@endif
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="contact_phone" label="Phone" :value="$text('contact_phone')" />
                <x-field name="contact_whatsapp" label="WhatsApp" :value="$text('contact_whatsapp')" />
                <x-field name="contact_email" label="Email" type="email" :value="$text('contact_email')" />
                <x-field name="reel_url" label="Video link" type="url" :value="$text('reel_url')" />
                <x-field name="social_facebook" label="Facebook" type="url" :value="$text('social_facebook')" />
                <x-field name="social_instagram" label="Instagram" type="url" :value="$text('social_instagram')" />
                <x-field name="social_tiktok" label="TikTok" type="url" :value="$text('social_tiktok')" />
            </div>
        </section>

        <section class="space-y-5">
            <h2 class="font-display text-2xl font-semibold">Messages</h2>
            <x-admin.select name="otp_channel" label="Send codes and tickets by (both events)" :value="$text('otp_channel') ?? ($logOnly ? '' : config('messaging.otp_channel'))" :empty="$logOnly ? 'Test mode: nothing is sent on WhatsApp' : null" :options="['whatsapp' => 'WhatsApp, with the ticket by email too', 'email' => 'Email only']" />
            <x-admin.check name="email_fallback" label="Guests can ask for their code by email if WhatsApp doesn't arrive (both events)" :checked="$channels->emailFallback()" />
            <x-admin.check name="reminders_enabled" label="Remind guests who asked for updates, one day and three hours before" :checked="$event->flag('reminders_enabled', true)" />
        </section>

        <button class="btn btn-gold">Save settings</button>
    </form>

    <section class="mt-14 max-w-3xl border-t border-ivory-200 pt-8">
        <h2 class="font-display text-2xl font-semibold">WhatsApp connection</h2>
        <dl class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-2">
            <div><dt class="text-sm text-midnight-600">Token and number</dt><dd class="font-semibold">{{ $configured ? 'Set on the server' : 'Not set up yet' }}</dd></div>
            <div><dt class="text-sm text-midnight-600">Delivery updates</dt><dd class="font-semibold">{{ $webhook ? 'Set on the server' : 'Not set up yet' }}</dd></div>
            @foreach ($templates as $label => $template)
                <div><dt class="text-sm text-midnight-600">{{ $label }}</dt><dd class="font-semibold break-all">{{ $template }}</dd></div>
            @endforeach
        </dl>
        @if ($configured)
            <form method="POST" action="{{ $event->route('admin.settings.test') }}" class="mt-6 flex flex-wrap items-end gap-4">
                @csrf
                <x-field name="test_phone" label="Send a test code to (optional)" type="tel" />
                <button class="btn btn-outline">Test connection</button>
            </form>
        @else
            <p class="mt-4">Follow <code>docs/WHATSAPP.md</code> to connect it. These values are kept on the server, not here, because anyone with the token can send messages as the hotel.</p>
        @endif
    </section>
</x-layouts.admin>
