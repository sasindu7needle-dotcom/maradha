@extends('errors.layout', ['title' => "We can't find that page"])
@section('text')
    <p>The link may be mistyped or out of date. If you were looking for your ticket, enter your number at <a href="/my-ticket" style="color: inherit">Find my ticket</a>.</p>
@endsection
