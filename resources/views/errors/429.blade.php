@extends('errors.layout', ['title' => "Too many tries, too quickly"])
@section('text')
    @php($wait = (int) ($exception->getHeaders()['Retry-After'] ?? 60))
    <p>Wait {{ $wait > 90 ? ceil($wait / 60).' minutes' : 'a minute' }}, then try again. This keeps the site working for everyone.</p>
@endsection
