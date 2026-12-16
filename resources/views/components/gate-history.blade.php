@props(['checkins'])
<div {{ $attributes }}>
    <h2 class="font-semibold">Already let in</h2>
    <ul class="mt-1 divide-y divide-white/25">
        @foreach ($checkins as $checkin)
            <li class="py-2.5">{{ $checkin->people_count }} {{ Str::plural('person', $checkin->people_count) }} at {{ $checkin->created_at->format('g:i A, j M') }} by {{ $checkin->gatekeeper->name }}{{ $checkin->gate_name ? ', '.$checkin->gate_name : '' }}</li>
        @endforeach
    </ul>
</div>
