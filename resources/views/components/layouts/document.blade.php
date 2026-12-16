{{-- The <html> shell shared by every layout. --}}
@props(['title' => null, 'description' => null, 'image' => null, 'script' => 'app', 'index' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1426">
    @unless ($index)
        <meta name="robots" content="noindex, nofollow">
    @endunless
    <title>{{ $title ? $title.' | ' : '' }}{{ $event->name() }} at MaRadha Colombo</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
        <meta property="og:title" content="{{ $event->name() }} at MaRadha Colombo">
        <meta property="og:description" content="{{ $description }}">
        @if ($image)
            <meta property="og:image" content="{{ url($image) }}">
            <meta name="twitter:card" content="summary_large_image">
        @endif
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
    @endif
    <link rel="icon" href="{{ file_exists(public_path('images/brand/favicon.png')) ? asset('images/brand/favicon.png') : asset('favicon.svg') }}">
    @fonts
    @vite(['resources/css/app.css', "resources/js/{$script}.js"])
    @stack('head')
</head>
<body {{ $attributes->class('min-h-dvh font-sans antialiased') }}>
    {{ $slot }}
</body>
</html>
