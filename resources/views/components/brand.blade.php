{{-- The official logo once it has been downloaded, a text wordmark until then. --}}
@if (file_exists(public_path('images/brand/logo-white.png')))
    <img src="{{ asset('images/brand/logo-white.png') }}" alt="MaRadha Colombo" {{ $attributes->class('h-12 w-auto') }}>
@else
    <span {{ $attributes->class('inline-flex flex-col leading-none') }}>
        <span class="font-display text-2xl font-semibold">MaRadha</span>
        <span class="mt-0.5 text-[0.625rem] font-medium tracking-[0.2em]">COLOMBO</span>
    </span>
@endif
