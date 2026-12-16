@php($images = $gallery->map(fn ($image) => [
    'src' => $image->url(),
    'srcset' => $image->srcset(),
    'alt' => $image->alt,
    'caption' => $image->caption,
])->values())
<section id="gallery" class="bg-midnight-950 py-20 sm:py-28" x-data="lightbox(@js($images))">
    <div class="wrap">
        <h2 class="section-title reveal">Moments from past nights at MaRadha</h2>
        <ul class="mt-12 gap-3 sm:gap-4 {{ $gallery->count() > 3 ? 'columns-2 lg:columns-3' : 'grid sm:grid-cols-'.$gallery->count() }}">
            @foreach ($gallery as $i => $image)
                <li class="mb-3 break-inside-avoid sm:mb-4">
                    <button type="button" @click="open({{ $i }})" class="group block w-full cursor-zoom-in overflow-hidden rounded-sm" aria-label="View larger: {{ $image->caption ?: $image->alt }}">
                        <img
                            src="{{ $image->url($image->widths[0]) }}" srcset="{{ $image->srcset() }}" sizes="(min-width: 1024px) 400px, 50vw"
                            width="{{ $image->width }}" height="{{ $image->height }}" alt="" loading="lazy" decoding="async"
                            class="h-auto w-full transition-transform duration-500 group-hover:scale-[1.03]"
                        >
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    <dialog
        x-ref="dialog"
        aria-label="Photo viewer"
        @click.self="$el.close()"
        @keydown.arrow-left.prevent="step(-1)"
        @keydown.arrow-right.prevent="step(1)"
        @touchstart.passive="touchX = $event.changedTouches[0].clientX"
        @touchend.passive="swipe($event.changedTouches[0].clientX)"
        class="m-0 size-full max-h-none max-w-none bg-midnight-950 p-0 text-ivory-100"
    >
        <div class="pointer-events-none flex h-full flex-col">
            <div class="flex items-center justify-between p-4">
                <p x-text="`${index + 1} of ${images.length}`" aria-live="polite"></p>
                <button type="button" @click="$refs.dialog.close()" class="btn btn-outline pointer-events-auto">Close</button>
            </div>
            <figure class="flex min-h-0 flex-1 flex-col items-center justify-center px-4">
                <img :src="image.src" :srcset="image.srcset" sizes="100vw" :alt="image.alt" class="pointer-events-auto min-h-0 max-w-full object-contain">
                <figcaption x-show="image.caption" x-text="image.caption" class="pt-3 text-center"></figcaption>
            </figure>
            <div x-show="images.length > 1" class="flex justify-center gap-3 p-4">
                <button type="button" @click="step(-1)" class="btn btn-outline pointer-events-auto">Previous</button>
                <button type="button" @click="step(1)" class="btn btn-outline pointer-events-auto">Next</button>
            </div>
        </div>
    </dialog>
</section>
