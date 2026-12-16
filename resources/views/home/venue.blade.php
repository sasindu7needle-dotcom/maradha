@php($mapQuery = urlencode("Hotel MaRadha, 31 St. Kilda's Lane, Colombo 03, Sri Lanka"))
<section id="venue" class="bg-ivory-100 text-midnight-900 lg:grid lg:grid-cols-2">
    <div class="px-5 py-20 sm:py-28 lg:pr-16 lg:pl-[max(2rem,calc((100vw-80rem)/2+2rem))]">
        <h2 class="section-title reveal">Find us on the 9th floor</h2>
        <dl class="reveal mt-8 max-w-prose space-y-6 text-lg leading-relaxed">
            <div>
                <dt class="font-semibold">Address</dt>
                <dd class="text-midnight-700">{{ $event->get('venue') }}</dd>
            </div>
            @if ($dress = $event->get('dress_code'))
                <div>
                    <dt class="font-semibold">Dress code</dt>
                    <dd class="text-midnight-700">{{ $dress }}</dd>
                </div>
            @endif
            @if ($phone = $event->get('contact_phone'))
                <div>
                    <dt class="font-semibold">Parking and access</dt>
                    <dd class="text-midnight-700">Call the hotel on <a href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}" class="whitespace-nowrap underline underline-offset-4">{{ $phone }}</a> and the team will help you plan your arrival.</dd>
                </div>
            @endif
        </dl>
        <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $mapQuery }}" target="_blank" rel="noopener" class="btn mt-9 bg-midnight-900 text-ivory-100 hover:bg-midnight-700">Get directions</a>
    </div>
    <iframe title="Map showing MaRadha Colombo" src="https://www.google.com/maps?q={{ $mapQuery }}&amp;z=16&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="block h-96 w-full border-0 bg-ivory-200 lg:h-full"></iframe>
</section>
