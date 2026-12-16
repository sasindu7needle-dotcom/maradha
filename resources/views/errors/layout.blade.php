{{-- Stands alone on purpose: no database, no built CSS, no layout. It has to work when those don't. --}}
@php
    [$link, $label] = match (true) {
        request()->is('admin', 'admin/*') => ['/admin', 'Back to the dashboard'],
        request()->is('gate', 'gate/*') => ['/gate', 'Back to the gate'],
        request()->is('staff/*') => ['/staff/login', 'Staff sign in'],
        request()->is('new-year/reserve', 'new-year/reserve/*') => ['/new-year/reserve', 'Back to booking'],
        request()->is('new-year', 'new-year/*') => ['/new-year', 'Back to the party'],
        request()->is('reserve', 'reserve/*') => ['/reserve', 'Back to booking'],
        request()->is('my-ticket', 'my-ticket/*') => ['/my-ticket', 'Back to my ticket'],
        default => ['/', 'Back to the party'],
    };
    $whatsapp = preg_replace('/\D/', '', (string) config('event.contact_whatsapp'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0B1426">
    <title>{{ $title }} | MaRadha Colombo</title>
    <link rel="icon" href="/favicon.svg">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #0b1426; color: #f7f1e3; font: 1.0625rem/1.6 Inter, system-ui, sans-serif; }
        header { padding: 1.5rem; }
        .brand { font: 600 1.5rem/1 'Cormorant Garamond', Georgia, serif; color: inherit; text-decoration: none; }
        .brand small { display: block; margin-top: .35rem; font: 500 .6875rem/1 Inter, system-ui, sans-serif; letter-spacing: .2em; }
        main { flex: 1; width: min(100% - 3rem, 34rem); margin: auto; padding: 3rem 0 6rem; }
        h1 { margin: 0 0 1rem; font: 600 clamp(2.25rem, 9vw, 3.5rem)/1.05 'Cormorant Garamond', Georgia, serif; text-wrap: balance; }
        p { margin: 0 0 1rem; }
        nav { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.5rem; margin-top: 2rem; }
        nav a { color: inherit; padding: .75rem 0; text-underline-offset: 4px; }
        nav a:first-child { background: #c9a35a; color: #0b1426; padding: .75rem 1.5rem; border-radius: 2px; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 2px solid #e3c98f; outline-offset: 3px; }
    </style>
</head>
<body>
    <header><a class="brand" href="/">MaRadha<small>COLOMBO</small></a></header>
    <main>
        <h1>{{ $title }}</h1>
        @yield('text')
        <nav aria-label="Where to next">
            <a href="{{ $link }}">{{ $label }}</a>
            @if ($whatsapp && ! request()->is('admin*', 'gate*', 'staff*'))<a href="https://wa.me/{{ $whatsapp }}">Ask us on WhatsApp</a>@endif
        </nav>
    </main>
</body>
</html>
