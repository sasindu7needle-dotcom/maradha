@switch($art)
    @case('rooftop')
        <rect width="320" height="220" fill="#14304a"/>
        <circle cx="246" cy="62" r="26" fill="#f7f1e3"/>
        <rect y="128" width="320" height="92" fill="#1f5358"/>
        <path d="M0 128v-36h30v-30h34v44h26v-70h24v58h30v34z" fill="#0b1426"/>
        <path d="M10 102h6v8h-6zM38 74h6v8h-6zM50 90h6v8h-6zM96 48h6v8h-6zM104 70h6v8h-6zM96 92h6v8h-6z" fill="#ecd9b0"/>
        <path d="M222 146h48M208 158h76M228 170h40" stroke="#f7f1e3" stroke-width="3" stroke-linecap="round" opacity=".6"/>
        <path d="M0 190h320v30H0z" fill="#0b1426"/>
        <path d="M0 170h320M30 170v22M90 170v22M150 170v22M210 170v22M270 170v22" stroke="#c9a45c" stroke-width="4"/>
        <path d="M0 22q80 44 160 14t160-16" fill="none" stroke="#0b1426" stroke-width="2"/>
        <g fill="#ecd9b0"><circle cx="36" cy="43" r="5"/><circle cx="84" cy="52" r="5"/><circle cx="134" cy="48" r="5"/><circle cx="186" cy="34" r="5"/><circle cx="290" cy="27" r="5"/></g>
        @break
    @case('turkey')
        <rect width="320" height="220" fill="#7c1327"/>
        <ellipse cx="160" cy="178" rx="138" ry="26" fill="#5c0d1c"/>
        <ellipse cx="160" cy="168" rx="138" ry="26" fill="#f7f1e3"/><ellipse cx="160" cy="165" rx="112" ry="18" fill="#eae0ca"/>
        @foreach ([68, 160, 252] as $x)
            <g transform="translate({{ $x }} 0)">
                <path d="M0 152V62" stroke="#dfc389" stroke-width="4" stroke-linecap="round"/><circle cy="58" r="7" fill="#c9a45c"/>
                <rect x="-31" y="140" width="62" height="20" rx="8" fill="#dfae62"/><path d="M-31 152h62v0q0 8-8 8h-46q-8 0-8-8z" fill="#b57c34"/>
                <path d="M-36 141q9-10 18-1t18 0 18 0 18 1z" fill="#1c6b51"/>
                <path d="M-29 138q-3-27 29-27t29 27z" fill="#b5652b"/><path d="M6 111q26 2 23 27H4q10-12 2-27z" fill="#8c4519"/>
                <path d="M-18 126q6-9 14-9" stroke="#e9a868" stroke-width="4" fill="none" stroke-linecap="round"/>
                <circle cy="100" r="12" fill="#9e1b32"/><circle cx="-4" cy="96" r="3" fill="#f0a3b0"/>
            </g>
        @endforeach
        @break
    @case('drinks')
        <rect width="320" height="220" fill="#0a2b20"/>
        <rect y="186" width="320" height="34" fill="#06190f"/>
        <path d="M62 60q6 62 54 66h8q48-4 54-66z" fill="#f7f1e3" opacity=".18"/>
        <path d="M66 78q10 42 50 45h8q40-3 50-45z" fill="#c9a45c"/><path d="M120 78h54q-10 42-50 45h-4z" fill="#a8803a"/>
        <ellipse cx="120" cy="78" rx="54" ry="7" fill="#ecd9b0"/>
        <path d="M62 60q6 62 54 66M124 126q48-4 54-66M116 126v58M124 126v58" fill="none" stroke="#f7f1e3" stroke-width="3"/>
        <ellipse cx="120" cy="60" rx="58" ry="8" fill="none" stroke="#f7f1e3" stroke-width="3"/><ellipse cx="120" cy="186" rx="34" ry="5" fill="#f7f1e3"/>
        <path d="M204 72l10 114h60l10-114z" fill="#f7f1e3" opacity=".18"/><path d="M207 100l7 82h60l7-82z" fill="#9e1b32"/><path d="M246 100h35l-7 82h-28z" fill="#7c1327"/>
        <ellipse cx="244" cy="100" rx="37" ry="5" fill="#e8697f"/>
        <path d="M204 72l10 114h60l10-114" fill="none" stroke="#f7f1e3" stroke-width="3"/><ellipse cx="244" cy="72" rx="40" ry="6" fill="none" stroke="#f7f1e3" stroke-width="3"/>
        <path d="M238 130L262 28" stroke="#1c6b51" stroke-width="5" stroke-linecap="round"/>
        <path d="M262 28l-16 10M259 42l-18 8M262 28l14 12M258 44l15 12" stroke="#3b9a77" stroke-width="5" stroke-linecap="round"/>
        @break
    @case('eve')
        <rect width="320" height="220" fill="#1e2f50"/>
        <g fill="#f7f1e3"><circle cx="40" cy="44" r="2"/><circle cx="92" cy="26" r="2.500"/><circle cx="250" cy="34" r="2"/><circle cx="286" cy="82" r="2.500"/><circle cx="58" cy="116" r="2"/><circle cx="226" cy="90" r="2"/></g>
        <path d="M0 196q80-22 160-10t160-6v40H0z" fill="#f7f1e3"/><path d="M0 206q100-10 200 0t120-4v18H0z" fill="#eae0ca"/>
        <path d="M152 172h16v24h-16z" fill="#7c5d22"/>
        <path d="M160 48l34 48h-14l28 38h-16l34 44H94l34-44h-16l28-38h-14z" fill="#1c6b51"/>
        <path d="M160 48l34 48h-14l28 38h-16l34 44h-66z" fill="#0f3d2e"/>
        <path d="M132 100q28 18 56 0M118 138q42 24 84 0M104 170q56 22 112 0" fill="none" stroke="#dfc389" stroke-width="3"/>
        <g fill="#d8405c"><circle cx="146" cy="122" r="6"/><circle cx="180" cy="158" r="6"/><circle cx="128" cy="162" r="6"/></g><g fill="#ecd9b0"><circle cx="176" cy="118" r="5"/><circle cx="154" cy="156" r="5"/></g>
        <path d="M160 22l6 16 17 1-13 11 4 17-14-9-14 9 4-17-13-11 17-1z" fill="#dfc389"/>
        @break
@endswitch
