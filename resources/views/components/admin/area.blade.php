@props(['name', 'label', 'value' => null, 'rows' => 3, 'id' => null])
@php($id ??= $name)
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->class('field py-3') }}>{{ old($name, $value) }}</textarea>
    @error($name)<p class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
</div>
