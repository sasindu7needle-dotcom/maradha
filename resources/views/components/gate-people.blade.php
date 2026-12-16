{{-- How many of the group are here. Goes inside x-data="admission(...)". --}}
@props(['left', 'id'])
@if ($left > 1)
    <div>
        <label for="{{ $id }}" class="block font-semibold">How many are here? <span class="font-normal text-white/75">{{ $left }} can still come in</span></label>
        <div class="mt-2 grid grid-cols-[4.5rem_1fr_4.5rem] gap-3">
            <button type="button" @click="people = Math.max(1, people - 1)" class="btn btn-outline min-h-16 text-3xl" aria-label="One fewer">&minus;</button>
            <input id="{{ $id }}" name="people" type="number" min="1" max="{{ $left }}" value="{{ $left }}" x-model.number="people" required class="min-h-16 rounded-sm border-0 bg-white text-center text-3xl font-semibold text-midnight-950">
            <button type="button" @click="people = Math.min(max, people + 1)" class="btn btn-outline min-h-16 text-3xl" aria-label="One more">+</button>
        </div>
        <x-gate-error name="people" />
    </div>
@else
    <input type="hidden" name="people" value="1">
@endif
