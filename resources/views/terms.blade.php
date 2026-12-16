<x-layouts.public title="Terms and refund policy">
    <div class="wrap min-h-[70dvh] pt-32 pb-20">
        <h1 class="section-title">Terms and refund policy</h1>
        <div class="mt-8 max-w-prose text-lg leading-relaxed text-ivory-100/90">
            @if ($terms = $event->get('terms'))
                {!! nl2br(e($terms)) !!}
            @else
                <p>The full terms will be published here before online booking opens. Until then, please contact the hotel with any questions.</p>
            @endif
        </div>
    </div>
</x-layouts.public>
