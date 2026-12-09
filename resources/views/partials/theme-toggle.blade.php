{{--
    Theme switch: a hanging light bulb with a pull cord (bulb on = light, off = dark).
    @include('partials.theme-toggle')                         inside the navbar's right <ul>
    @include('partials.theme-toggle', ['variant' => 'floating']) on pages without a navbar
    Styles: template/dist/css/theme-toggle.css (via partials.theme-styles)
    Script: template/dist/js/theme-toggle.js
--}}
@php $ttFloating = ($variant ?? 'navbar') === 'floating'; @endphp
@unless($ttFloating)<li class="nav-item tt-slot">@endunless
<div class="tt{{ $ttFloating ? ' tt-floating' : '' }}" data-theme-toggle>
    <svg class="tt-bulb" viewBox="0 0 34 46" aria-hidden="true" focusable="false">
        <defs>
            <radialGradient id="ttGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0" stop-color="#ffdc5a" stop-opacity=".75"/>
                <stop offset=".4" stop-color="#ffd24a" stop-opacity=".32"/>
                <stop offset="1" stop-color="#ffd24a" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="ttGlassOn" cx="45%" cy="58%" r="62%">
                <stop offset="0" stop-color="#fffbe8"/>
                <stop offset=".45" stop-color="#ffe680"/>
                <stop offset="1" stop-color="#f4c21a"/>
            </radialGradient>
            <radialGradient id="ttGlassOff" cx="42%" cy="55%" r="65%">
                <stop offset="0" stop-color="#7d8882"/>
                <stop offset="1" stop-color="#48524d"/>
            </radialGradient>
            <linearGradient id="ttCap" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" class="tt-cap-stop-2"/>
                <stop offset=".45" class="tt-cap-stop-1"/>
                <stop offset="1" class="tt-cap-stop-2"/>
            </linearGradient>
            <linearGradient id="ttKnob" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" class="tt-knob-stop-1"/>
                <stop offset="1" class="tt-knob-stop-2"/>
            </linearGradient>
        </defs>
        <circle class="tt-glow" cx="17" cy="28" r="20" fill="url(#ttGlow)"/>
        <g class="tt-rays" stroke-width="1.4">
            <line x1="28.06" y1="36.75" x2="30.93" y2="38.76"/>
            <line x1="21.62" y1="41.69" x2="22.81" y2="44.98"/>
            <line x1="12.38" y1="41.69" x2="11.19" y2="44.98"/>
            <line x1="5.94" y1="36.75" x2="3.07" y2="38.76"/>
            <line x1="3.5" y1="29" x2="0" y2="29"/>
            <line x1="4.77" y1="23.29" x2="1.6" y2="21.8"/>
        </g>
        <line class="tt-wire" x1="17" y1="-4" x2="17" y2="7.5" stroke-width="1.4"/>
        <path class="tt-wire" d="M22 11.5H29a1.5 1.5 0 0 1 1.5 1.5" fill="none" stroke-width="1.2" stroke-linecap="round"/>
        <path class="tt-glass" d="M13.5 16H20.5C20.5 19 27 21.5 27 28.5A10 10 0 0 1 7 28.5C7 21.5 13.5 19 13.5 16Z" fill="url(#ttGlassOn)" stroke-width=".8"/>
        <path class="tt-filament" d="M15 16.5V22l1 2.5 1-2 1 2 1-2.5v-5.5" fill="none" stroke-width="1.1" stroke-linejoin="round" stroke-linecap="round"/>
        <ellipse class="tt-shine" cx="12.3" cy="27" rx="1.5" ry="3.3" transform="rotate(18 12.3 27)"/>
        <rect x="12" y="7" width="10" height="9.5" rx="1.6" fill="url(#ttCap)"/>
        <line class="tt-cap-line" x1="12.4" y1="10.2" x2="21.6" y2="10.2" stroke-width=".8"/>
        <line class="tt-cap-line" x1="12.4" y1="13.2" x2="21.6" y2="13.2" stroke-width=".8"/>
    </svg>
    <button type="button" class="tt-cord" role="switch" aria-checked="false" aria-label="Dark mode" title="Pull the cord to switch to dark mode">
        <svg viewBox="0 0 22 44" aria-hidden="true" focusable="false">
            <g class="tt-swing">
                <g class="tt-spring">
                    <line class="tt-string" x1="11" y1="0" x2="11" y2="34"/>
                    <g class="tt-knob" transform="translate(11 38)">
                        <ellipse rx="3.2" ry="4.6" fill="url(#ttKnob)"/>
                        <ellipse cx="-1" cy="-1.6" rx=".9" ry="1.6" fill="#fff" fill-opacity=".7"/>
                    </g>
                </g>
            </g>
        </svg>
    </button>
    <span class="tt-bubble" aria-hidden="true">Pull me!</span>
</div>
@unless($ttFloating)</li>@endunless
<script src="{{ asset('template/dist/js/theme-toggle.js') }}?v={{ @filemtime(public_path('template/dist/js/theme-toggle.js')) }}" defer></script>
