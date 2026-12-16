@props(['tabs', 'current'])
<nav aria-label="Sections" class="mb-8 flex gap-6 overflow-x-auto border-b border-ivory-200">
    @foreach ($tabs as $key => [$label, $url])
        <a href="{{ $url }}" @if ($key === $current) aria-current="page" @endif @class(['-mb-px border-b-2 py-3 whitespace-nowrap', 'border-gold-400 font-semibold' => $key === $current, 'border-transparent text-midnight-600 hover:text-midnight-900' => $key !== $current])>{{ $label }}</a>
    @endforeach
</nav>
