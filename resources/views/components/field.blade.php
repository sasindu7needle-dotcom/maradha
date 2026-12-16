{{-- Label + input + error, wired together for screen readers. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'id' => null])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class(['field', 'border-berry-600' => $error]) }}
    >
    @if ($error)
        {{-- Boxed so the message is readable on both navy and ivory pages. --}}
        <p id="{{ $id }}-error" class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $error }}</p>
    @endif
</div>
