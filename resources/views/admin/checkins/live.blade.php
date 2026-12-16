<p><strong class="text-3xl font-semibold tabular-nums">{{ number_format($totals['inside']) }}</strong> of {{ number_format($totals['sold']) }} guests are inside</p>
@if ($gates)
    <x-admin.table class="mt-6 max-w-2xl" :headings="['Gate', 'People', 'Check-ins', 'Without a code']">
        @foreach ($gates as $gate)
            <tr class="tabular-nums"><td class="font-semibold">{{ $gate['gate'] }}</td><td>{{ $gate['people'] }}</td><td>{{ $gate['checkins'] }}</td><td @class(['font-semibold text-berry-600' => $gate['overrides']])>{{ $gate['overrides'] }}</td></tr>
        @endforeach
    </x-admin.table>
@endif
<x-admin.table class="mt-8" :headings="['Time', 'Guest', 'People', 'Gate', 'By', 'Entry']" :rows="$checkins" empty="Nobody yet.">
    @foreach ($checkins as $checkin)
        @php($override = $checkin->method === App\Enums\CheckinMethod::Override)
        <tr @class(['bg-gold-200/40' => $override])>
            <td class="whitespace-nowrap">{{ $checkin->created_at->format('j M, g:i A') }}</td>
            <td><a href="{{ $event->route('admin.reservations.show', $checkin->ticket->reservation) }}" class="font-semibold underline underline-offset-4">{{ $checkin->ticket->reservation->guest->name }}</a><br><span class="text-midnight-600">{{ $checkin->ticket->reference }}, {{ $checkin->ticket->reservation->ticketType->name }}</span></td>
            <td class="tabular-nums">{{ $checkin->people_count }}</td>
            <td>{{ $checkin->gate_name ?? 'No gate' }}</td>
            <td>{{ $checkin->gatekeeper->name }}</td>
            <td>@if ($override)<strong>Without a code</strong>, allowed by {{ $checkin->approver?->name }}: {{ $checkin->override_reason }}@else With code @endif</td>
        </tr>
    @endforeach
</x-admin.table>
