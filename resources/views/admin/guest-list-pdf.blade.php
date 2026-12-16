{{-- For the door, on paper, if phones or the internet fail. DomPDF: CSS 2.1 only. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Guest list</title>
    <style>
        @page { margin: 14mm 12mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #0b1426; }
        h1 { font-size: 15pt; margin: 0; }
        p { margin: 1mm 0 5mm; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { text-align: left; vertical-align: top; padding: 2mm 1.5mm; border-bottom: 0.2mm solid #999; }
        .box { width: 4mm; height: 4mm; border: 0.3mm solid #0b1426; display: inline-block; margin-right: 1mm; }
        .foot { position: fixed; bottom: -9mm; font-size: 7.5pt; color: #555; }
    </style>
</head>
<body>
    <div class="foot">Personal data: keep this list with staff and destroy it after the event.</div>
    <h1>{{ $event->name() }}: guest list</h1>
    <p>{{ $tickets->sum('admits') }} people on {{ $tickets->count() }} tickets. Printed {{ now()->format('j M Y, g:i A') }}. Tick one box per person let in; filled ones were already inside.</p>
    <table>
        <thead><tr><th>Name</th><th>Reference</th><th>Ticket</th><th>Phone</th><th>People</th></tr></thead>
        <tbody>
            @foreach ($tickets as $ticket)
                <tr>
                    <td><strong>{{ $ticket->reservation->guest->name }}</strong>@if ($ticket->reservation->additional_guests)<br>{{ implode(', ', $ticket->reservation->additional_guests) }}@endif</td>
                    <td>{{ $ticket->reference }}</td>
                    <td>{{ $ticket->reservation->ticketType->name }}</td>
                    <td>{{ $ticket->reservation->guest->maskedPhone() }}</td>
                    <td style="width: 38mm">@if ($ticket->admits > 12){{ $ticket->admits }}, {{ $ticket->checked_in_count }} inside @else @for ($i = 0; $i < $ticket->admits; $i++)<span class="box" @if ($i < $ticket->checked_in_count) style="background: #0b1426" @endif></span>@endfor @endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
