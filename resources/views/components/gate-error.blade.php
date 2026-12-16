{{-- An error from the server's page, or from a background submit inside admission(). --}}
@props(['name'])
@error($name)
    <p x-show="! errors.{{ $name }}" role="alert" class="mt-3 bg-deny px-4 py-3">{{ $message }}</p>
@enderror
<p x-show="errors.{{ $name }}" x-text="errors.{{ $name }}?.[0]" x-cloak role="alert" class="mt-3 bg-deny px-4 py-3"></p>
