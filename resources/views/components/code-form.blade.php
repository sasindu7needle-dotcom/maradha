{{-- The six code boxes. Goes inside an element with x-data="otpForm(...)". --}}
@props(['action'])
@php($codeError = $errors->first('code'))
<form method="POST" action="{{ $action }}" x-ref="form" @submit="submit($event)" class="mt-8">
    @csrf
    <fieldset @if ($codeError) aria-describedby="code-error" @endif>
        <legend class="mb-3 text-sm font-medium">6-digit code</legend>
        <div class="flex max-w-sm gap-2" @paste.prevent="fill(0, $event.clipboardData.getData('text'))">
            @for ($i = 0; $i < 6; $i++)
                <input
                    type="text" name="digits[]" inputmode="numeric" aria-label="Digit {{ $i + 1 }} of 6" required
                    autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" @if ($i === 0) autofocus @endif
                    data-digit @input="fill({{ $i }}, $el.value)" @focus="$el.select()"
                    @keydown.backspace="back({{ $i }}, $event)" @keydown.left="move({{ $i - 1 }})" @keydown.right="move({{ $i + 1 }})"
                    class="field h-14 min-w-0 flex-1 px-0 text-center text-2xl font-semibold tabular-nums {{ $codeError ? 'border-berry-600' : '' }}"
                >
            @endfor
        </div>
    </fieldset>
    @if ($codeError)
        <p id="code-error" role="alert" class="mt-3 max-w-sm rounded-sm bg-berry-600 px-3 py-2 text-sm text-ivory-50">{{ $codeError }}</p>
    @endif
    <button class="btn btn-gold mt-6 w-full max-w-sm" :disabled="sending" :aria-busy="sending">Confirm</button>
</form>
