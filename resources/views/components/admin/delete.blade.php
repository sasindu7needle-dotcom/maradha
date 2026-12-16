@props(['action', 'question', 'label' => 'Delete'])
<form method="POST" action="{{ $action }}" onsubmit="return confirm({{ Js::from($question) }})">
    @csrf
    @method('DELETE')
    <button class="btn cursor-pointer px-4 text-berry-600 underline underline-offset-4">{{ $label }}</button>
</form>
