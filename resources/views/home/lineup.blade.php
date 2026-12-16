<section id="lineup" class="bg-midnight-900 py-20 sm:py-28">
    <div class="wrap">
        <h2 class="section-title reveal">On the night</h2>
        <ul class="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($artists as $artist)
                <li class="reveal">
                    @if ($artist->image_path)
                        <img src="{{ Storage::disk('public')->url($artist->image_path) }}" alt="{{ $artist->name }}" loading="lazy" class="mb-5 aspect-4/5 w-full rounded-sm object-cover">
                    @endif
                    <div class="border-t border-gold-400 pt-4">
                        <h3 class="font-display text-3xl font-medium">{{ $artist->name }}</h3>
                        @if ($artist->role || $artist->plays_at)
                            <p class="mt-1 text-gold-300">{{ collect([$artist->role, $artist->plays_at ? 'from '.date('g:i A', strtotime($artist->plays_at)) : null])->filter()->implode(', ') }}</p>
                        @endif
                        @if ($artist->bio)
                            <p class="mt-3 leading-relaxed text-ivory-100/80">{{ $artist->bio }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
