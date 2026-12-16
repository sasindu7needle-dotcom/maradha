@extends('errors.layout', ['title' => "Something went wrong on our side"])
@section('text')
    <p>It isn't anything you did, and we keep a record so we can fix it.</p>
    @if (request()->is('reserve*', 'payments*'))<p>If you were paying, don't pay twice. Check <a href="/my-ticket" style="color: inherit">Find my ticket</a> in a few minutes, or message us.</p>@endif
@endsection
