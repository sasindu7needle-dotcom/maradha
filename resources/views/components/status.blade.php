@props(['message' => null])
@if ($message)
    <p role="status" {{ $attributes->class('rounded-sm bg-pine-800 px-4 py-3 text-sm text-ivory-100') }}>{{ $message }}</p>
@endif
