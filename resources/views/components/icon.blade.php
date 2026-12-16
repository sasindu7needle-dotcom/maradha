{{-- A decorative icon. Give the link or button around it a text label. --}}
@props(['name'])
@php($phone = 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z')
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('size-5 shrink-0') }}>
    @switch($name)
        @case('phone')
            <path d="{{ $phone }}" />
            @break
        @case('whatsapp')
            <path d="M3 21l1.400-4.900a9 9 0 1 1 3.500 3.500z" />
            <path d="{{ $phone }}" transform="translate(7 7) scale(.42)" fill="currentColor" stroke="none" />
            @break
        @case('email')
            <rect x="2.5" y="4.5" width="19" height="15" rx="2" />
            <path d="M3 6.500l9 6.500 9-6.500" />
            @break
        @case('facebook')
            <path fill="currentColor" stroke="none" d="M14 22v-8h2.700l.5-3.200H14V8.700c0-.9.4-1.700 1.800-1.700h1.500V4.200S16 4 14.700 4c-2.700 0-4.400 1.600-4.400 4.500v2.300h-3V14h3v8z" />
            @break
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5" />
            <circle cx="12" cy="12" r="4.200" />
            <circle cx="17.200" cy="6.800" r="1.100" fill="currentColor" stroke="none" />
            @break
        @case('tiktok')
            <path fill="currentColor" stroke="none" transform="translate(2 2) scale(.84)" d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" />
            @break
    @endswitch
</svg>
