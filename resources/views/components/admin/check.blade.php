@props(['name', 'label', 'checked' => false])
<label class="flex min-h-11 items-center gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes->class('size-5 shrink-0 rounded-sm text-pine-800 focus:ring-gold-400') }}>
    <span>{{ $label }}</span>
</label>
