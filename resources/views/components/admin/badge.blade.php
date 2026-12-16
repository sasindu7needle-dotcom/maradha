@props(['status'])
@php
    $value = $status instanceof BackedEnum ? $status->value : (string) $status;
    $tone = match ($value) {
        'paid', 'delivered', 'read', 'sent', 'valid', 'verified' => 'bg-pine-800 text-ivory-50',
        'failed', 'cancelled', 'refunded', 'locked' => 'bg-berry-600 text-ivory-50',
        'held', 'pending_payment', 'pending', 'queued' => 'bg-gold-200 text-midnight-900',
        default => 'bg-ivory-200 text-midnight-900',
    };
@endphp
<span {{ $attributes->class("inline-block rounded-sm px-2 py-0.5 text-sm font-medium whitespace-nowrap {$tone}") }}>{{ Str::ucfirst(str_replace('_', ' ', $value)) }}</span>
