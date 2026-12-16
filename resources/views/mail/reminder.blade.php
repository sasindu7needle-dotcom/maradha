<x-mail :title="$event->name().' starts '.$when">
    <p style="margin:0 0 20px">Hi {{ $guest->name }}, we're looking forward to seeing you at {{ $event->get('venue') }}.</p>
    <p style="margin:0 0 24px">Have your ticket <strong>{{ $ticket->reference }}</strong> ready, and bring the phone you booked with. We send it a code at the gate.</p>
    <p style="margin:0"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background:#c9a45c;color:#0b1426;font-weight:bold;text-decoration:none">Download ticket</a></p>
</x-mail>
