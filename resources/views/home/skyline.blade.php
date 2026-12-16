{{--
    The view from the rooftop, drawn: the ocean to the left, Colombo to the right,
    two drinks on the ledge. Shown until there are party photos for the slideshow.
    It fills the hero on large screens and sits below the words on small ones, where
    only the right-hand part shows: the moon, the Lotus Tower and the glasses.
--}}
@php
    // [x, width, height] of each building, measured up from the shoreline at y=650.
    $far = [[900, 46, 60], [950, 38, 96], [992, 54, 72], [1050, 40, 120], [1094, 60, 84], [1300, 44, 130], [1350, 58, 92], [1412, 40, 150], [1456, 62, 104], [1522, 78, 128]];
    $near = [[870, 60, 40], [934, 52, 70], [1012, 44, 104], [1060, 70, 62], [1134, 38, 190], [1178, 38, 190], [1222, 56, 80], [1284, 48, 112], [1336, 66, 66], [1406, 46, 128], [1456, 70, 84], [1530, 70, 150]];
    $lit = fn (int $x, int $y) => ($x * 7 + $y * 13 + intdiv($x * $y, 9)) % 10 < 4; // fixed pattern, same on every load
    $windows = '';
    foreach ($near as [$x, $w, $h]) {
        for ($wy = 650 - $h + 10; $wy < 634; $wy += 13) {
            for ($wx = $x + 7; $wx < $x + $w - 8; $wx += 11) {
                $windows .= $lit($wx, $wy) ? "M{$wx} {$wy}h4v6h-4z" : '';
            }
        }
    }
    // Bulbs along a sagging cable between two points.
    $bulbs = fn (int $x1, int $y1, int $x2, int $y2, int $sag, int $n) => collect(range(1, $n - 1))->map(fn ($i) => [
        round($x1 + ($x2 - $x1) * $i / $n),
        round($y1 + ($y2 - $y1) * $i / $n + 4 * $sag * ($i / $n) * (1 - $i / $n)),
    ]);
@endphp
<svg viewBox="0 0 1600 900" preserveAspectRatio="xMaxYMax slice" aria-hidden="true" class="absolute inset-x-0 bottom-0 h-84 w-full sm:h-108 lg:h-full">
    <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b1426"/><stop offset=".62" stop-color="#14304a"/><stop offset="1" stop-color="#2f6a68"/></linearGradient>
        <linearGradient id="sea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f5358"/><stop offset="1" stop-color="#0a1a2c"/></linearGradient>
        <radialGradient id="glow"><stop offset="0" stop-color="#ecd9b0" stop-opacity=".5"/><stop offset="1" stop-color="#ecd9b0" stop-opacity="0"/></radialGradient>
        <radialGradient id="city"><stop offset="0" stop-color="#c9a45c" stop-opacity=".45"/><stop offset="1" stop-color="#c9a45c" stop-opacity="0"/></radialGradient>
        <linearGradient id="amber" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f0b860"/><stop offset="1" stop-color="#b5541f"/></linearGradient>
        <linearGradient id="berry" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d8405c"/><stop offset="1" stop-color="#7c1327"/></linearGradient>
    </defs>

    <rect width="1600" height="900" fill="url(#sky)"/>
    <g fill="#f7f1e3">
        @foreach ([[90, 210, 1.6], [210, 330, 1.1], [330, 150, 1.3], [470, 280, 1], [600, 190, 1.7], [720, 350, 1.1], [820, 240, 1.4], [960, 330, 1], [1040, 220, 1.5], [1180, 290, 1.1], [1270, 200, 1.4], [1340, 340, 1], [1570, 330, 1.4]] as [$x, $y, $r])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" opacity=".7"/>
        @endforeach
    </g>
    <circle cx="1460" cy="300" r="150" fill="url(#glow)"/>
    <circle cx="1460" cy="300" r="44" fill="#f7f1e3"/>
    <circle cx="1446" cy="290" r="9" fill="#eae0ca"/><circle cx="1474" cy="314" r="13" fill="#eae0ca"/><circle cx="1470" cy="278" r="5" fill="#eae0ca"/>

    {{-- New Year only: fireworks over the city. [x, y, radius, colour] --}}
    @if ($newYear)
        @foreach ([[1105, 190, 104, '#dfc389'], [1330, 150, 74, '#f0a3b0'], [930, 300, 66, '#f7f1e3'], [1545, 170, 56, '#dfc389']] as [$cx, $cy, $r, $colour])
            <g stroke="{{ $colour }}" fill="{{ $colour }}" stroke-linecap="round" stroke-width="2.500">
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r * 1.4 }}" fill="url(#glow)" stroke="none" opacity=".6"/>
                @foreach (range(0, 345, 15) as $i => $angle)
                    @php
                        $reach = $i % 2 ? $r * 0.68 : $r;
                        [$dx, $dy] = [cos(deg2rad($angle)), sin(deg2rad($angle))];
                        $at = fn (float $d) => round($cx + $dx * $d, 1).' '.round($cy + $dy * $d + $d * $d / ($r * 8), 1); // sparks sag
                    @endphp
                    <path d="M{{ $at($reach * 0.35) }}L{{ $at($reach * 0.85) }}" opacity=".75"/>
                    <circle cx="{{ Str::before($at($reach), ' ') }}" cy="{{ Str::after($at($reach), ' ') }}" r="2.500" stroke="none"/>
                @endforeach
            </g>
        @endforeach
    @endif

    <ellipse cx="1230" cy="650" rx="520" ry="210" fill="url(#city)"/>
    <rect y="650" width="1600" height="250" fill="url(#sea)"/>

    <g fill="#1b3b55">
        @foreach ($far as [$x, $w, $h])
            <rect x="{{ $x }}" y="{{ 650 - $h }}" width="{{ $w }}" height="{{ $h }}"/>
        @endforeach
    </g>

    {{-- Lotus Tower --}}
    <g>
        <path d="M1254 650L1259 420H1269L1274 650Z" fill="#2c6b57"/>
        <path d="M1264 420H1269L1274 650H1264Z" fill="#1c4f42"/>
        <path d="M1222 372C1226 412 1250 424 1264 424S1302 412 1306 372C1296 384 1288 386 1284 364C1277 384 1270 384 1264 356C1258 384 1251 384 1244 364C1240 386 1232 384 1222 372Z" fill="#9e1b32"/>
        <path d="M1264 356C1270 384 1277 384 1284 364C1288 386 1296 384 1306 372C1302 412 1278 424 1264 424Z" fill="#7c1327"/>
        <path d="M1264 362V262" stroke="#dfc389" stroke-width="3"/>
        <circle cx="1264" cy="260" r="4" fill="#f0a3b0"/>
    </g>

    <g fill="#0d1d33">
        @foreach ($near as [$x, $w, $h])
            <rect x="{{ $x }}" y="{{ 650 - $h }}" width="{{ $w }}" height="{{ $h }}"/>
        @endforeach
        {{-- The twin towers' crowns, and the shoreline --}}
        <path d="M1134 460L1153 438L1172 460ZM1178 460L1197 438L1216 460Z"/>
        <path d="M800 650Q840 640 880 640H1600V662H860Q820 662 800 650Z"/>
    </g>
    <path fill="#ecd9b0" opacity=".85" d="{{ $windows }}"/>

    {{-- Moonlight and city lights on the water --}}
    <g stroke-linecap="round" fill="none">
        <path stroke="#f7f1e3" stroke-width="3" opacity=".55" d="M1428 668h64M1442 678h38"/>
        <path stroke="#c9a45c" stroke-width="2.500" opacity=".5" d="M900 674h40M960 690h70M1080 676h52M1140 702h84M1250 682h40M1010 722h60M1300 726h70M880 708h34M1180 742h50"/>
        <path stroke="#7fb5ae" stroke-width="2" opacity=".3" d="M60 690h120M260 672h80M420 712h140M640 684h90M120 742h90M340 752h130M600 742h110M780 762h70"/>
    </g>

    {{-- String lights --}}
    @foreach ([[1130, -14, 1610, 190, 45, 9], [1370, -14, 1610, 84, 22, 5]] as [$x1, $y1, $x2, $y2, $sag, $n])
        <path d="M{{ $x1 }} {{ $y1 }}Q{{ ($x1 + $x2) / 2 }} {{ ($y1 + $y2) / 2 + 2 * $sag }} {{ $x2 }} {{ $y2 }}" fill="none" stroke="#060c18" stroke-width="2.500"/>
        @foreach ($bulbs($x1, $y1, $x2, $y2, $sag, $n) as [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y + 11 }}" r="26" fill="url(#glow)"/>
            <path d="M{{ $x - 3 }} {{ $y - 1 }}h6v6h-6z" fill="#060c18"/>
            <circle cx="{{ $x }}" cy="{{ $y + 11 }}" r="6.500" fill="#ecd9b0"/>
        @endforeach
    @endforeach

    {{-- The ledge --}}
    <rect y="838" width="1600" height="62" fill="#0a2b20"/>
    <rect y="838" width="1600" height="5" fill="#1c6b51"/>

    {{-- Coupe --}}
    <ellipse cx="1404" cy="846" rx="62" ry="7" fill="#060c18" opacity=".5"/>
    <path d="M1322 684Q1330 752 1392 758H1400Q1462 752 1470 684Z" fill="#f7f1e3" opacity=".16"/>
    <path d="M1327 702Q1338 750 1392 754H1400Q1454 750 1465 702Z" fill="url(#berry)"/>
    <ellipse cx="1396" cy="702" rx="69" ry="9" fill="#e8697f"/>
    <path d="M1322 684Q1330 752 1392 758M1400 758Q1462 752 1470 684" fill="none" stroke="#f7f1e3" stroke-width="2.500" opacity=".8"/>
    <ellipse cx="1396" cy="684" rx="74" ry="10" fill="none" stroke="#f7f1e3" stroke-width="2.500" opacity=".85"/>
    <path d="M1392 758V836M1400 758V836" stroke="#f7f1e3" stroke-width="2" opacity=".75"/>
    <ellipse cx="1396" cy="838" rx="42" ry="6" fill="#f7f1e3" opacity=".35"/>
    <path d="M1342 700Q1348 734 1374 744" fill="none" stroke="#f7f1e3" stroke-width="4" stroke-linecap="round" opacity=".5"/>
    <path d="M1440 690l34-46" stroke="#1c6b51" stroke-width="4" stroke-linecap="round"/>
    <g fill="#9e1b32"><circle cx="1458" cy="660" r="8"/><circle cx="1470" cy="646" r="7"/></g>

    {{-- Cut-glass tumbler --}}
    <path d="M1496 744L1506 838H1576L1586 744Z" fill="#f7f1e3" opacity=".14"/>
    <path d="M1500 774L1507 832H1575L1582 774Z" fill="url(#amber)"/>
    <ellipse cx="1541" cy="774" rx="41" ry="6" fill="#f6d08a"/>
    <path d="M1524 766l26-8 12 22-27 9z" fill="#fff" opacity=".4"/>
    <path d="M1514 790V832M1528 792V832M1541 792V832M1554 792V832M1568 790V832" stroke="#fff" stroke-width="2" opacity=".28"/>
    <path d="M1496 744L1506 838H1576L1586 744" fill="none" stroke="#f7f1e3" stroke-width="2.500" opacity=".8"/>
    <ellipse cx="1541" cy="744" rx="45" ry="7" fill="none" stroke="#f7f1e3" stroke-width="2.500" opacity=".85"/>
</svg>
{{-- Keeps the words readable where they cross the drawing. --}}
<div class="absolute inset-0 hidden bg-linear-to-r from-midnight-900/80 via-midnight-900/20 to-transparent lg:block"></div>
