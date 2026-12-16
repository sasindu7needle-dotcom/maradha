@php
    $tabs = ['activity' => 'Staff and changes', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'codes' => 'Codes'];
    $mails = ['OtpMail' => 'Code', 'TicketMail' => 'Ticket', 'ReminderMail' => 'Reminder', 'PaymentFailedMail' => 'Payment failed', 'BookingCancelledMail' => 'Cancellation'];
@endphp
<x-layouts.admin title="Logs">
    <x-admin.tabs :current="$tab" :tabs="collect($tabs)->map(fn ($label, $key) => [$label, $event->route('admin.logs.index', ['tab' => $key])])->all()" />

    @if (in_array($tab, ['whatsapp', 'email']))
        <form method="GET" class="mb-6 flex items-end gap-4">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-admin.select name="status" label="Status" empty="Any" :value="request('status')" :options="$tab === 'email' ? ['sent' => 'Sent', 'failed' => 'Failed'] : ['queued' => 'Queued', 'sent' => 'Sent', 'delivered' => 'Delivered', 'read' => 'Read', 'failed' => 'Failed']" />
            <button class="btn btn-outline">Filter</button>
        </form>
    @endif

    @switch($tab)
        @case('activity')
            <x-admin.table :headings="['When', 'Who', 'What', 'Changes']" :rows="$rows">
                @foreach ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap">{{ $row->created_at->format('j M, g:i:s A') }}</td>
                        <td>{{ $row->causer?->name ?? 'Guest or system' }}</td>
                        <td>{{ Str::ucfirst($row->description) }}{{ $row->subject_type ? ', '.Str::lower(Str::headline(class_basename($row->subject_type))).' '.($row->subject?->name ?? $row->subject?->key ?? $row->subject_id) : '' }}</td>
                        <td class="max-w-md text-sm break-words">
                            @foreach ($row->properties['attributes'] ?? [] as $key => $new)
                                @php($old = $row->properties['old'][$key] ?? null)
                                @php($show = fn ($value) => match (true) { is_bool($value) => $value ? 'yes' : 'no', in_array($key, ['total', 'price', 'amount']) => App\Support\Money::format((int) $value), is_scalar($value) => Str::limit((string) $value, 80), default => Str::limit(json_encode($value), 80) })
                                <div>{{ str_replace('_', ' ', $key) }}: {{ $old === null ? '' : $show($old).' → ' }}{{ $new === null ? 'none' : $show($new) }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            @break
        @case('whatsapp')
            <x-admin.table :headings="['Created', 'To', 'Template', 'Status', 'Delivered', 'Read', 'Problem', '']" :rows="$rows">
                @foreach ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap">{{ $row->created_at->format('j M, g:i:s A') }}</td>
                        <td class="whitespace-nowrap">{{ $row->guest?->maskedPhone() ?? '…'.substr($row->phone_e164, -2) }}</td>
                        <td>{{ $row->template }}</td>
                        <td><x-admin.badge :status="$row->status" /></td>
                        <td class="whitespace-nowrap">{{ $row->delivered_at?->format('g:i:s A') }}</td>
                        <td class="whitespace-nowrap">{{ $row->read_at?->format('g:i:s A') }}</td>
                        <td>{{ $row->error_message }}{{ $row->error_code ? " ({$row->error_code})" : '' }}</td>
                        <td>@if ($row->status === App\Enums\MessageStatus::Failed && $row->purpose === 'ticket')<form method="POST" action="{{ $event->route('admin.logs.retry', $row) }}">@csrf<button class="btn btn-outline">Send again</button></form>@endif</td>
                    </tr>
                @endforeach
            </x-admin.table>
            @break
        @case('email')
            <x-admin.table :headings="['When', 'To', 'Email', 'Status', 'Problem']" :rows="$rows">
                @foreach ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap">{{ $row->created_at->format('j M, g:i:s A') }}</td>
                        <td class="break-all">{{ $row->recipient }}</td>
                        <td>{{ $mails[$row->mailable] ?? $row->mailable }}</td>
                        <td><x-admin.badge :status="$row->status" /></td>
                        <td class="max-w-md break-words">{{ Str::limit($row->error, 200) }}</td>
                    </tr>
                @endforeach
            </x-admin.table>
            @break
        @case('codes')
            <x-admin.table :headings="['Sent', 'Guest', 'For', 'By', 'Wrong tries', 'Result']" :rows="$rows">
                @foreach ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap">{{ $row->created_at->format('j M, g:i:s A') }}</td>
                        <td>{{ $row->guest?->name ?? $row->guest?->maskedPhone() }}</td>
                        <td>{{ ['reservation' => 'Booking', 'my_ticket' => 'Find my ticket', 'gate_checkin' => 'Gate'][$row->purpose->value] }}</td>
                        <td>{{ Str::headline($row->channel->value) }}</td>
                        <td class="tabular-nums">{{ $row->attempts }}</td>
                        <td><x-admin.badge :status="match (true) { $row->consumed_at !== null => 'verified', $row->locked_until !== null => 'locked', $row->whatsappMessage?->status === App\Enums\MessageStatus::Failed => 'failed', $row->expires_at->isPast() => 'expired', default => 'waiting' }" /></td>
                    </tr>
                @endforeach
            </x-admin.table>
            @break
    @endswitch
</x-layouts.admin>
