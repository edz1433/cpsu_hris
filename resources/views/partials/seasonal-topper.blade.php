{{-- Decoration that hangs on the login card's top-left corner, plus the greeting pill.
     Include as the first child of .login-card with $season from App\Support\SeasonalTheme. --}}
@if ($season)
<style>
    .season-topper {
        position: absolute;
        pointer-events: none;
        z-index: 2;
        filter: drop-shadow(0 10px 12px rgba(0, 0, 0, .35));
    }
    .login-card .season-greeting { margin-bottom: 18px; }

    /* Christmas: snow resting on top of the card + Santa hat */
    .season-christmas .login-card::before {
        content: "";
        position: absolute;
        top: -16px;
        left: 10px;
        right: 10px;
        height: 26px;
        background:
            linear-gradient(#fff, #fff) 0 100% / 100% 8px no-repeat,
            radial-gradient(circle at 8% 100%, #fff 14px, transparent 15px),
            radial-gradient(circle at 22% 90%, #fff 18px, transparent 19px),
            radial-gradient(circle at 40% 100%, #fff 15px, transparent 16px),
            radial-gradient(circle at 58% 85%, #fff 20px, transparent 21px),
            radial-gradient(circle at 76% 100%, #fff 15px, transparent 16px),
            radial-gradient(circle at 92% 92%, #fff 17px, transparent 18px);
        filter: drop-shadow(0 -2px 3px rgba(0, 0, 0, .12));
        pointer-events: none;
    }
    .topper-hat {
        top: -76px;
        left: -50px;
        width: 170px;
        transform: rotate(-37deg);
        transform-origin: 60.8% 89.5%;  /* centre of the brim's bottom edge */
        animation: topper-hat-sway 4s ease-in-out infinite;
    }
    @keyframes topper-hat-sway {
        0%, 100% { transform: rotate(-37deg); }
        50%      { transform: rotate(-33deg); }
    }

    /* New Year: party hat */
    .topper-party {
        top: -70px;
        left: -34px;
        width: 110px;
        transform: rotate(-28deg);
        transform-origin: 50% 95%;
        animation: topper-party-sway 3s ease-in-out infinite;
    }
    @keyframes topper-party-sway {
        0%, 100% { transform: rotate(-28deg); }
        50%      { transform: rotate(-22deg); }
    }

    /* Halloween: jack-o'-lantern sitting on the corner */
    .topper-pumpkin {
        top: -52px;
        left: -40px;
        width: 104px;
        animation: topper-bob 3.2s ease-in-out infinite;
    }
    .topper-pumpkin .face { animation: topper-flicker 2.4s steps(1) infinite; }
    @keyframes topper-flicker {
        0%, 100% { opacity: 1; }
        42%      { opacity: .7; }
        46%      { opacity: 1; }
        71%      { opacity: .82; }
    }

    /* Hearts month: beating heart */
    .topper-heart {
        top: -44px;
        left: -38px;
        width: 92px;
        transform: rotate(-14deg);
        animation: topper-beat 1.3s ease-in-out infinite;
    }
    @keyframes topper-beat {
        0%, 100% { transform: rotate(-14deg) scale(1); }
        15%      { transform: rotate(-14deg) scale(1.12); }
        30%      { transform: rotate(-14deg) scale(1); }
        45%      { transform: rotate(-14deg) scale(1.08); }
    }

    /* Independence Day: waving flag pin */
    .topper-flag {
        top: -62px;
        left: -26px;
        width: 108px;
        transform-origin: 6% 100%;
        animation: topper-wave 3s ease-in-out infinite;
    }
    @keyframes topper-wave {
        0%, 100% { transform: rotate(-12deg); }
        50%      { transform: rotate(-6deg); }
    }

    @keyframes topper-bob {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(-4px); }
    }
    @media (prefers-reduced-motion: reduce) {
        .season-topper, .topper-pumpkin .face { animation: none; }
    }
    @media (max-width: 560px) {
        .topper-hat     { width: 120px; top: -55px; left: -36px; }
        .topper-party   { width: 80px; top: -52px; left: -24px; }
        .topper-pumpkin { width: 76px; top: -38px; left: -28px; }
        .topper-heart   { width: 68px; top: -32px; left: -26px; }
        .topper-flag    { width: 80px; top: -46px; left: -18px; }
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .season-christmas .login-card::before {
            background: linear-gradient(var(--dm-surface), var(--dm-surface)) 0 100% / 100% 8px no-repeat,
            radial-gradient(circle at 8% 100%, var(--dm-surface) 14px, transparent 15px),
            radial-gradient(circle at 22% 90%, var(--dm-surface) 18px, transparent 19px),
            radial-gradient(circle at 40% 100%, var(--dm-surface) 15px, transparent 16px),
            radial-gradient(circle at 58% 85%, var(--dm-surface) 20px, transparent 21px),
            radial-gradient(circle at 76% 100%, var(--dm-surface) 15px, transparent 16px),
            radial-gradient(circle at 92% 92%, var(--dm-surface) 17px, transparent 18px);
        }
    }
    /* @dark-mode:end */
</style>

@switch($season['key'])
    @case('christmas')
        <svg class="season-topper topper-hat" viewBox="0 0 260 210" aria-hidden="true">
            <defs>
                <linearGradient id="hatRed" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff4a4a"/>
                    <stop offset=".55" stop-color="#d81b26"/>
                    <stop offset="1" stop-color="#8e0c14"/>
                </linearGradient>
                <linearGradient id="hatTip" x1="1" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#c3141f"/>
                    <stop offset="1" stop-color="#7a0910"/>
                </linearGradient>
                <radialGradient id="hatFur" cx=".4" cy=".3" r=".8">
                    <stop offset="0" stop-color="#ffffff"/>
                    <stop offset=".7" stop-color="#eef0f2"/>
                    <stop offset="1" stop-color="#c9cdd2"/>
                </radialGradient>
                <filter id="hatFluff" x="-20%" y="-30%" width="140%" height="160%">
                    <feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" seed="3" result="noise"/>
                    <feDisplacementMap in="SourceGraphic" in2="noise" scale="9" xChannelSelector="R" yChannelSelector="G"/>
                </filter>
            </defs>
            <path d="M74 160 C 80 80, 122 12, 178 10 C 226 8, 244 80, 248 160 Z" fill="url(#hatRed)"/>
            <path d="M130 150 C 138 100, 168 52, 208 40" stroke="rgba(255,255,255,.18)" stroke-width="6" fill="none" stroke-linecap="round"/>
            <path d="M184 12 C 116 2, 60 52, 34 150 L 58 156 C 80 84, 122 42, 186 40 Z" fill="url(#hatTip)"/>
            <rect x="58" y="138" width="200" height="50" rx="25" fill="url(#hatFur)" filter="url(#hatFluff)"/>
            <circle cx="40" cy="158" r="30" fill="url(#hatFur)" filter="url(#hatFluff)"/>
        </svg>
        @break

    @case('newyear')
        <svg class="season-topper topper-party" viewBox="0 0 120 150" aria-hidden="true">
            <defs>
                <linearGradient id="partyBody" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#7c4dff"/>
                    <stop offset="1" stop-color="#3d1a99"/>
                </linearGradient>
                <clipPath id="partyClip"><path d="M60 14 L104 132 L16 132 Z"/></clipPath>
            </defs>
            <path d="M60 14 L104 132 L16 132 Z" fill="url(#partyBody)"/>
            <g clip-path="url(#partyClip)" fill="#ffd23f">
                <path d="M0 58 L120 38 L120 50 L0 70 Z"/>
                <path d="M0 92 L120 72 L120 84 L0 104 Z"/>
                <circle cx="52" cy="118" r="4" fill="#ff8ad8"/>
                <circle cx="74" cy="112" r="3.5" fill="#7fe3ff"/>
                <circle cx="62" cy="80" r="3" fill="#ffffff"/>
            </g>
            <rect x="10" y="126" width="100" height="14" rx="7" fill="#ffd23f"/>
            <g fill="#ffd23f">
                <circle cx="60" cy="12" r="11"/>
                <path d="M60 0 l3 8 8 0 -6 5 2 8 -7 -5 -7 5 2 -8 -6 -5 8 0z" fill="#fff6c8"/>
            </g>
        </svg>
        @break

    @case('halloween')
        <svg class="season-topper topper-pumpkin" viewBox="0 0 120 110" aria-hidden="true">
            <defs>
                <radialGradient id="pumpkinSkin" cx=".4" cy=".35" r=".75">
                    <stop offset="0" stop-color="#ffb347"/>
                    <stop offset=".6" stop-color="#f57c00"/>
                    <stop offset="1" stop-color="#a84300"/>
                </radialGradient>
            </defs>
            <path d="M58 22 C 56 12, 60 4, 70 2 L 72 8 C 66 10, 64 15, 66 22 Z" fill="#4e6b2a"/>
            <ellipse cx="34" cy="64" rx="30" ry="38" fill="url(#pumpkinSkin)"/>
            <ellipse cx="86" cy="64" rx="30" ry="38" fill="url(#pumpkinSkin)"/>
            <ellipse cx="60" cy="64" rx="32" ry="42" fill="url(#pumpkinSkin)"/>
            <path d="M60 24 C 50 50, 50 80, 60 106 M60 24 C 70 50, 70 80, 60 106" stroke="rgba(120,40,0,.35)" stroke-width="2" fill="none"/>
            <g class="face" fill="#ffe066">
                <path d="M34 54 L46 44 L50 60 Z"/>
                <path d="M86 54 L74 44 L70 60 Z"/>
                <path d="M54 66 L60 58 L66 66 Z"/>
                <path d="M28 76 C 40 96, 80 96, 92 76 L 82 80 L 76 74 L 68 82 L 60 76 L 52 82 L 44 74 L 38 80 Z"/>
            </g>
        </svg>
        @break

    @case('love')
        <svg class="season-topper topper-heart" viewBox="0 0 100 92" aria-hidden="true">
            <defs>
                <linearGradient id="heartFill" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff6f9c"/>
                    <stop offset=".6" stop-color="#e91e63"/>
                    <stop offset="1" stop-color="#9c0d3f"/>
                </linearGradient>
            </defs>
            <path d="M50 88 C 18 66, 2 46, 4 26 C 6 8, 26 0, 40 8 C 45 11, 48 15, 50 19 C 52 15, 55 11, 60 8 C 74 0, 94 8, 96 26 C 98 46, 82 66, 50 88 Z" fill="url(#heartFill)"/>
            <path d="M20 22 C 24 14, 32 12, 38 15" stroke="rgba(255,255,255,.7)" stroke-width="5" fill="none" stroke-linecap="round"/>
        </svg>
        @break

    @case('independence')
        <svg class="season-topper topper-flag" viewBox="0 0 120 100" aria-hidden="true">
            <rect x="4" y="6" width="5" height="94" rx="2" fill="#c9b37a"/>
            <circle cx="6.5" cy="6" r="5" fill="#fcd116"/>
            <g transform="translate(9 10)">
                <path d="M0 0 C 30 -6, 70 8, 104 0 L 104 30 C 70 38, 30 24, 0 30 Z" fill="#0038a8"/>
                <path d="M0 30 C 30 24, 70 38, 104 30 L 104 60 C 70 68, 30 54, 0 60 Z" fill="#ce1126"/>
                <path d="M0 0 L 50 30 L 0 60 Z" fill="#ffffff"/>
                <circle cx="17" cy="30" r="7" fill="#fcd116"/>
                <g fill="#fcd116">
                    <circle cx="6" cy="9" r="2.4"/>
                    <circle cx="6" cy="51" r="2.4"/>
                    <circle cx="40" cy="30" r="2.4"/>
                </g>
            </g>
        </svg>
        @break
@endswitch

<span class="season-greeting">
    <i class="fas {{ $season['icons'][0] }}"></i> {{ $season['greeting'] }} <i class="fas {{ $season['icons'][1] }}"></i>
</span>
@endif
