@props(['name', 'label', 'options', 'value' => null, 'empty' => null])
<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class('field pr-10') }}>
        @if ($empty !== null)<option value="">{{ $empty }}</option>@endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-2 rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $message }}</p>@enderror
</div>
