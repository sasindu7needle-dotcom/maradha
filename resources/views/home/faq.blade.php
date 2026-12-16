<section id="faq" class="bg-midnight-900 py-20 sm:py-28">
    <div class="wrap grid gap-10 lg:grid-cols-[1fr_2fr] lg:gap-16">
        <div class="reveal">
            <h2 class="section-title">Before you come</h2>
            @if ($whatsapp = $event->get('contact_whatsapp'))
                <p class="mt-4 text-ivory-100/85">Something else? <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener" class="text-gold-300 underline underline-offset-4">Ask us on WhatsApp</a></p>
            @endif
        </div>
        <div class="border-t border-ivory-100/20">
            {{-- Native accordion: the shared name keeps one answer open at a time. --}}
            @foreach ($faqs as $faq)
                <details name="faq" class="group border-b border-ivory-100/20">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-lg font-medium [&::-webkit-details-marker]:hidden">
                        {{ $faq->question }}
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" class="size-5 shrink-0 text-gold-300 transition-transform group-open:rotate-45"><path d="M10 3v14M3 10h14"/></svg>
                    </summary>
                    <p class="max-w-prose pb-6 leading-relaxed text-ivory-100/85">{!! nl2br(e($faq->answer)) !!}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
