{{--
    The A5 ticket. DomPDF understands CSS 2.1 only: no flexbox, grid or Tailwind.
    The page is 148 x 210 mm. Everything must stay on one page, however long the names are.
--}}
@php
    $reservation = $ticket->reservation;
    $logo = public_path('images/brand/logo-white.png');
    $name = $reservation->guest->name;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $event->name() }} {{ $ticket->reference }}</title>
    <style>
        @font-face { font-family: 'Display'; font-weight: normal; src: url('{{ str_replace('\\', '/', resource_path('fonts/CormorantGaramond-SemiBold.ttf')) }}') format('truetype'); }
        @font-face { font-family: 'Inter'; font-weight: normal; src: url('{{ str_replace('\\', '/', resource_path('fonts/Inter-Regular.ttf')) }}') format('truetype'); }
        @font-face { font-family: 'Inter'; font-weight: bold; src: url('{{ str_replace('\\', '/', resource_path('fonts/Inter-SemiBold.ttf')) }}') format('truetype'); }
        @page { margin: 0; }
        * { margin: 0; padding: 0; }
        body { font-family: 'Inter', 'DejaVu Sans', sans-serif; font-size: 9.5pt; line-height: 1.35; color: #f7f1e3; background: #0b1426; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .frame { position: absolute; top: 6mm; left: 6mm; width: 135.4mm; height: 197.4mm; border: 0.3mm solid #c9a45c; }
        .top { position: absolute; top: 13mm; left: 15mm; width: 118mm; }
        .brand { font-family: 'Display', serif; font-size: 19pt; line-height: 1; }
        .city { font-size: 6.5pt; letter-spacing: 1.6pt; margin-top: 1mm; }
        .event { font-family: 'Display', serif; font-size: 38pt; line-height: 0.95; color: #dfc389; margin-top: 7mm; }
        .when { font-size: 12pt; font-weight: bold; margin-top: 4mm; }
        .where { margin-top: 1mm; color: #dcd8ce; }
        .facts { margin-top: 6mm; }
        .facts .long { font-size: 10pt; }
        .label { font-size: 8pt; color: #c3c4c6; }
        .value { font-size: 12.5pt; font-weight: bold; line-height: 1.2; }
        .stub { position: absolute; top: 121mm; left: 6.3mm; width: 135.4mm; height: 82.4mm; background: #ffffff; }
        .tear { position: absolute; top: 121mm; left: 6.3mm; width: 135.4mm; border-top: 0.6mm dashed #0b1426; }
        .notch { position: absolute; top: 117mm; width: 8mm; height: 8mm; border-radius: 4mm; background: #0b1426; }
        .qr { position: absolute; top: 127mm; left: 14mm; width: 54mm; height: 54mm; }
        .gate { position: absolute; top: 132mm; left: 74mm; width: 62mm; color: #0b1426; }
        .show { font-family: 'Display', serif; font-size: 21pt; line-height: 1; }
        .ref { font-size: 13.5pt; font-weight: bold; margin-top: 0.5mm; white-space: nowrap; }
        .terms { position: absolute; top: 185mm; left: 15mm; width: 118mm; font-size: 7.5pt; line-height: 1.4; color: #33476d; }
    </style>
</head>
<body>
    <div class="frame"></div>

    <div class="top">
        @if (file_exists($logo))
            <img src="{{ str_replace('\\', '/', $logo) }}" alt="MaRadha Colombo" style="height: 14mm">
        @else
            <div class="brand">MaRadha</div>
            <div class="city">COLOMBO</div>
        @endif

        <div class="event">{{ $event->name() }}</div>
        @if ($starts = $event->startsAt())
            <div class="when">{{ $starts->format('l j F Y, g:i A') }}</div>
        @endif
        <div class="where">{{ $event->get('venue') }}</div>

        <table class="facts">
            <tr><td colspan="2" style="padding-bottom: 4mm"><div class="label">Guest</div><div @class(["value", "long" => mb_strlen($name) > 36])>{{ Str::limit($name, 60) }}</div></td></tr>
            <tr>
                <td style="width: 65%; padding-right: 5mm"><div class="label">Ticket</div><div @class(["value", "long" => mb_strlen($reservation->ticketType->name) > 24])>{{ Str::limit($reservation->ticketType->name, 40) }}</div></td>
                <td><div class="label">Admits</div><div class="value">{{ $ticket->admits }} {{ Str::plural('person', $ticket->admits) }}</div></td>
            </tr>
        </table>
    </div>

    <div class="stub"></div>
    <div class="tear"></div>
    <div class="notch" style="left: 2.3mm"></div>
    <div class="notch" style="left: 137.7mm"></div>

    <img class="qr" src="{{ $qr }}" alt="">
    <div class="gate">
        <div class="show">Show this at the gate</div>
        <div style="margin-top: 7mm" class="label"><span style="color: #33476d">Reference</span></div>
        <div class="ref">{{ $ticket->reference }}</div>
        @if ($dress = $event->get('dress_code'))
            <div style="margin-top: 5mm" class="label"><span style="color: #33476d">Dress code</span></div>
            <div style="font-weight: bold">{{ $dress }}</div>
        @endif
    </div>

    <div class="terms">
        This code lets in {{ $ticket->admits }} {{ Str::plural('person', $ticket->admits) }} in total. Keep it private: whoever uses it first gets in.
        @if ($phone = $event->get('contact_phone')) Questions? Call {{ $phone }}. @endif
        Full terms: {{ preg_replace('#^https?://#', '', $event->route('terms')) }}
    </div>
</body>
</html>
