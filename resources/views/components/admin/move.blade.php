{{-- Earlier and later buttons for a list in display order. --}}
@props(['action', 'first', 'last', 'name'])
<form method="POST" action="{{ $action }}" class="inline-flex gap-1">
    @csrf
    @method('PATCH')
    <button name="earlier" value="1" @disabled($first) class="btn btn-outline size-11 min-h-0 p-0" aria-label="Move {{ $name }} earlier">&uarr;</button>
    <button name="earlier" value="0" @disabled($last) class="btn btn-outline size-11 min-h-0 p-0" aria-label="Move {{ $name }} later">&darr;</button>
</form>
