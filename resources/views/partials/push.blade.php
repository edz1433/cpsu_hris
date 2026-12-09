{{-- Web push subscription for signed-in pages (layouts/master). Needs partials/pwa (registers sw.js). --}}
@if(\App\Services\WebPush\PushSender::enabled())
@php
    $setupUser = auth()->guard('web')->user() ?? auth()->guard('employee')->user();
    $setupUserName = $setupUser ? ucwords(strtolower(trim($setupUser->fname . ' ' . $setupUser->lname))) : '';
@endphp
{{--
    Notifications are REQUIRED; installing the app is OPTIONAL.

    - Until this device allows notifications, a card covers the page and can't
      be closed (signing out is the only other way out).
    - iPhone is the one exception where installing is needed: Safari only
      gives push to the app added to the Home Screen, so the required card
      starts with that step there.
    - "Install app" in the navbar (#hrisSetupNavItem in layouts/master) offers
      installing to anyone whose browser can do it; that card can be closed.
    - Browsers with no push support at all (e.g. some in-app browsers) are
      never blocked, since they could never comply.
--}}
<style>
    /* Navbar entry (optional install) */
    .hs-nav { position: relative; display: flex; align-items: center; }
    .hs-nav-pill {
        display: inline-flex; align-items: center; gap: 6px;
        height: 30px; padding: 0 12px; border-radius: 999px;
        background: #146a3b; color: #fff; font-size: 13px; font-weight: 600; line-height: 1;
        box-shadow: 0 2px 6px rgba(20, 106, 59, .25);
        transition: background-color .15s ease, transform .05s ease;
    }
    .hs-nav:hover .hs-nav-pill { background: #0f5a32; }
    .hs-nav:active .hs-nav-pill { transform: translateY(1px); }
    .hs-nav:focus-visible { outline: none; }
    .hs-nav:focus-visible .hs-nav-pill { outline: 3px solid #9ad3b3; outline-offset: 2px; }
    @media (max-width: 575.98px) { .hs-nav-pill { width: 30px; padding: 0; justify-content: center; } }

    /* Card */
    .hs-overlay {
        position: fixed; inset: 0; z-index: 20000;
        display: flex; align-items: center; justify-content: center;
        padding: 16px;
        background: rgba(11, 34, 23, .58);
        -webkit-backdrop-filter: blur(3px); backdrop-filter: blur(3px);
    }
    .hs-card {
        position: relative;
        width: 100%; min-width: 0; max-width: 440px; max-height: calc(100vh - 32px); overflow-x: hidden; overflow-y: auto;
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 24px 60px -12px rgba(5, 30, 18, .45);
        color: #1c2b24; font-size: 14px; line-height: 1.5;
    }
    .hs-card button { font-family: inherit; }
    .hs-close {
        position: absolute; top: 12px; right: 12px;
        width: 34px; height: 34px; border: 0; border-radius: 10px;
        background: none; color: #8a978f; font-size: 16px;
    }
    .hs-close:hover { background: #f4f7f5; color: #1c2b24; }
    .hs-close:focus-visible { outline: 3px solid #9ad3b3; }
    .hs-close[hidden] { display: none; }
    .hs-head {
        display: flex; align-items: center; gap: 10px;
        padding: 18px 56px 0 22px;
    }
    .hs-head img { width: 34px; height: 34px; border-radius: 9px; }
    .hs-brand { font-weight: 700; font-size: 14px; line-height: 1.1; }
    .hs-brand small { display: block; font-weight: 500; font-size: 12px; color: #56655d; margin-top: 2px; }

    /* Stepper (iPhone only: install, then notifications) */
    .hs-steps { display: flex; align-items: center; gap: 8px; margin: 18px 22px 0; padding: 0; list-style: none; }
    .hs-steps:empty { display: none; }
    .hs-step { display: flex; align-items: center; gap: 8px; flex: 0 1 auto; min-width: 0; font-size: 12.5px; font-weight: 600; color: #8a978f; }
    .hs-step + .hs-step { flex: 1 1 auto; }
    .hs-step + .hs-step::before { content: ''; flex: 1 1 auto; min-width: 16px; height: 2px; border-radius: 2px; background: #e4ebe7; margin-right: 2px; }
    .hs-step-dot {
        flex: 0 0 26px; height: 26px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        border: 2px solid #d5dfd9; background: #fff; font-size: 12px; font-weight: 700; color: #8a978f;
    }
    .hs-step span:last-child { min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .hs-step.is-current { color: #146a3b; }
    .hs-step.is-current .hs-step-dot { border-color: #146a3b; background: #146a3b; color: #fff; box-shadow: 0 0 0 4px #e3f2e9; }
    .hs-step.is-done { color: #146a3b; }
    .hs-step.is-done .hs-step-dot { border-color: #23955a; background: #e3f2e9; color: #146a3b; }
    .hs-step.is-done + .hs-step::before { background: #23955a; }

    .hs-body { padding: 22px 22px 8px; text-align: center; }
    .hs-icon {
        width: 72px; height: 72px; margin: 0 auto 14px; border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 30px; color: #146a3b;
        background: linear-gradient(135deg, #e3f2e9 0%, #f2f8f4 100%);
    }
    .hs-icon.is-warn { color: #a8322a; background: linear-gradient(135deg, #fde0dd 0%, #fdf0ee 100%); }
    .hs-title { margin: 0 0 6px; font-size: 20px; font-weight: 700; letter-spacing: -.01em; }
    .hs-lead { margin: 0 auto; max-width: 340px; color: #56655d; }

    .hs-howto {
        margin: 18px 0 0; padding: 14px 16px; list-style: none; counter-reset: hs;
        text-align: left; border-radius: 12px; background: #f4f7f5;
    }
    .hs-howto li { position: relative; padding-left: 32px; counter-increment: hs; overflow-wrap: anywhere; }
    .hs-howto li + li { margin-top: 10px; }
    .hs-howto li::before {
        content: counter(hs);
        position: absolute; left: 0; top: 0;
        width: 22px; height: 22px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 11.5px; font-weight: 700; background: #fff; color: #146a3b; border: 1px solid #d9eee2;
    }
    .hs-chip {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 0 7px; height: 22px; border-radius: 6px; vertical-align: 1px;
        background: #fff; border: 1px solid #d5dfd9; font-size: 12px; font-weight: 600; white-space: nowrap;
    }

    .hs-actions { padding: 18px 22px 18px; }
    .hs-btn {
        width: 100%; height: 48px; border: 0; border-radius: 12px;
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        background: #146a3b; color: #fff; font-size: 15px; font-weight: 600;
        transition: background-color .15s ease, transform .05s ease;
    }
    .hs-btn:hover { background: #0f5a32; }
    .hs-btn:active { transform: translateY(1px); }
    .hs-btn:focus-visible { outline: 3px solid #9ad3b3; outline-offset: 2px; }
    .hs-btn:disabled { opacity: .6; cursor: progress; }
    .hs-btn .hs-spin { width: 16px; height: 16px; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: hs-spin .7s linear infinite; }
    .hs-alt {
        display: block; margin: 8px auto 0; padding: 6px 10px; border: 0; background: none; border-radius: 8px;
        font-size: 13.5px; font-weight: 600; color: #56655d;
    }
    .hs-alt:hover { color: #146a3b; background: #f4f7f5; }
    .hs-alt[hidden] { display: none; }
    .hs-note { margin: 8px 0 0; font-size: 12.5px; color: #a8322a; text-align: center; }
    .hs-note:empty { display: none; }

    .hs-foot {
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
        padding: 12px 22px 16px; border-top: 1px solid #e4ebe7;
        font-size: 12.5px; color: #56655d;
    }
    .hs-foot[hidden] { display: none; }
    .hs-foot b { color: #1c2b24; font-weight: 600; }
    .hs-signout { border: 0; background: none; padding: 0; font-weight: 600; color: #146a3b; font-size: 12.5px; }
    .hs-signout:hover { text-decoration: underline; }

    @keyframes hs-spin { to { transform: rotate(360deg); } }
    @keyframes hs-in { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: no-preference) {
        .hs-card { animation: hs-in .28s cubic-bezier(.2, .8, .2, 1); }
    }

    /* Phones: a bottom sheet that's easy to reach with a thumb. */
    @media (max-width: 575.98px) {
        .hs-overlay { align-items: flex-end; padding: 0; }
        .hs-card {
            max-width: none; max-height: 92vh; border-radius: 20px 20px 0 0;
            padding-bottom: env(safe-area-inset-bottom);
        }
        .hs-title { font-size: 19px; }
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .hs-nav-pill {
            background: #146a3b;
            color: #fff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
        }
        html[data-theme="dark"] .hs-nav:hover .hs-nav-pill {
            background: #0f5a32;
        }
        html[data-theme="dark"] .hs-overlay {
            background: rgba(11, 34, 23, .58);
        }
        html[data-theme="dark"] .hs-card {
            background: var(--dm-surface);
            box-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.6);
            color: var(--dm-text);
        }
        html[data-theme="dark"] .hs-close {
            background: none;
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .hs-close:hover {
            background: var(--dm-surface-2);
            color: var(--dm-text);
        }
        html[data-theme="dark"] .hs-brand small {
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .hs-step {
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .hs-step + .hs-step::before {
            background: var(--dm-surface-3);
        }
        html[data-theme="dark"] .hs-step-dot {
            border: 2px solid var(--dm-border-strong);
            background: var(--dm-surface);
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .hs-step.is-current {
            color: #7ee7ae;
        }
        html[data-theme="dark"] .hs-step.is-current .hs-step-dot {
            border-color: #146a3b;
            background: #146a3b;
            color: #fff;
            box-shadow: 0 0 0 4px #e3f2e9;
        }
        html[data-theme="dark"] .hs-step.is-done {
            color: #7ee7ae;
        }
        html[data-theme="dark"] .hs-step.is-done .hs-step-dot {
            border-color: #23955a;
            background: #274634;
            color: #7ee7ae;
        }
        html[data-theme="dark"] .hs-step.is-done + .hs-step::before {
            background: #23955a;
        }
        html[data-theme="dark"] .hs-icon {
            color: #7ee7ae;
            background: linear-gradient(135deg, #274634 0%, #22372b 100%);
        }
        html[data-theme="dark"] .hs-icon.is-warn {
            color: #e08a85;
            background: linear-gradient(135deg, #4c261e 0%, #38261d 100%);
        }
        html[data-theme="dark"] .hs-lead {
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .hs-howto {
            background: var(--dm-surface-2);
        }
        html[data-theme="dark"] .hs-howto li::before {
            background: var(--dm-surface);
            color: #7ee7ae;
            border: 1px solid #2e5b42;
        }
        html[data-theme="dark"] .hs-chip {
            background: var(--dm-surface);
            border: 1px solid var(--dm-border-strong);
        }
        html[data-theme="dark"] .hs-btn {
            background: #146a3b;
            color: #fff;
        }
        html[data-theme="dark"] .hs-btn:hover {
            background: #0f5a32;
        }
        html[data-theme="dark"] .hs-btn .hs-spin {
            border: 2px solid rgba(255,255,255,.4);
            border-top-color: var(--dm-surface);
        }
        html[data-theme="dark"] .hs-alt {
            background: none;
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .hs-alt:hover {
            color: #7ee7ae;
            background: var(--dm-surface-2);
        }
        html[data-theme="dark"] .hs-note {
            color: #e08a85;
        }
        html[data-theme="dark"] .hs-foot {
            border-top: 1px solid var(--dm-border);
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .hs-foot b {
            color: var(--dm-text);
        }
        html[data-theme="dark"] .hs-signout {
            background: none;
            color: #7ee7ae;
        }
    }
    /* @dark-mode:end */
</style>
{{-- This partial sits in <head>, so the card is a template added to <body> when needed. --}}
<template id="hrisSetupTpl">
    <div class="hs-overlay" id="hrisSetup" role="dialog" aria-modal="true" aria-labelledby="hsTitle" aria-describedby="hsLead">
        <div class="hs-card">
            <button type="button" class="hs-close" id="hsClose" aria-label="Close"><i class="fas fa-times"></i></button>
            <div class="hs-head">
                <img src="{{ asset('app-icons/icon-192.png') . '?v=2' }}" alt="">
                <div class="hs-brand">CPSU HRIS<small>Set up this device</small></div>
            </div>
            <ol class="hs-steps" id="hsSteps" aria-label="Setup steps"></ol>
            <div class="hs-body">
                <div class="hs-icon" id="hsIcon"><i class="fas fa-bell"></i></div>
                <h2 class="hs-title" id="hsTitle"></h2>
                <p class="hs-lead" id="hsLead"></p>
                <div id="hsHowto"></div>
            </div>
            <div class="hs-actions">
                <button type="button" class="hs-btn" id="hsBtn"></button>
                <button type="button" class="hs-alt" id="hsAlt" hidden></button>
                <p class="hs-note" id="hsNote" aria-live="polite"></p>
            </div>
            <div class="hs-foot" id="hsFoot" hidden>
                <span>Signed in as <b>{{ $setupUserName }}</b></span>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="hs-signout">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</template>
<script>
    (function () {
        var VAPID_KEY = @json(config('webpush.public_key'));
        var SUBSCRIBE_URL = @json(route('push.subscribe'));
        var UNSUBSCRIBE_URL = @json(route('push.unsubscribe'));
        var LOGOUT_PATH = new URL(@json(route('logout'))).pathname;

        // ---------- What this device / browser can do ----------
        var ua = navigator.userAgent;
        var isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        var isAndroid = /Android/i.test(ua);
        var isFirefox = /Firefox|FxiOS/i.test(ua);
        var isEdge = /Edg\//.test(ua);
        var isSamsung = /SamsungBrowser/i.test(ua);
        var isChromium = !isFirefox && /Chrome|CriOS|Edg\/|SamsungBrowser|OPR\//.test(ua);
        var isMacSafari = !isIos && /Macintosh/.test(ua) && /Safari/.test(ua) && !isChromium && !isFirefox;
        var safariVersion = parseInt((ua.match(/Version\/(\d+)/) || [])[1] || '0', 10);
        var isInAppBrowser = /FBAN|FBAV|Instagram|Line\/|MicroMessenger|; wv\)/i.test(ua);
        var pushSupported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

        // True only inside the installed app's own window.
        function isInstalled() {
            return window.navigator.standalone === true
                || window.matchMedia('(display-mode: standalone)').matches
                || window.matchMedia('(display-mode: window-controls-overlay)').matches
                || window.matchMedia('(display-mode: minimal-ui)').matches;
        }

        var canInstall = !isInAppBrowser && (isIos || isAndroid || isChromium || (isMacSafari && safariVersion >= 17));
        // iPhone in a Safari tab: notifications only exist in the installed app.
        var iosNeedsInstall = isIos && !pushSupported && canInstall && !isInstalled();

        // ---------- Push subscription ----------
        function csrf() {
            var m = document.querySelector('meta[name="csrf-token"]');
            return m ? m.getAttribute('content') : '';
        }

        function post(url, body, keepalive) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: !!keepalive,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf()
                },
                body: JSON.stringify(body)
            });
        }

        function keyToBytes(base64) {
            var padded = (base64 + '===='.slice((base64.length % 4) || 4)).replace(/-/g, '+').replace(/_/g, '/');
            var raw = atob(padded), out = new Uint8Array(raw.length);
            for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
            return out;
        }

        function payload(sub) {
            var json = sub.toJSON();
            var encodings = PushManager.supportedContentEncodings || ['aesgcm'];
            json.contentEncoding = encodings.indexOf('aes128gcm') !== -1 ? 'aes128gcm' : 'aesgcm';
            return json;
        }

        var swReg = null;

        // A subscription made with older server keys can never receive anything
        // (Apple / Google reject every message), so it must be replaced.
        function madeWithCurrentKey(sub) {
            try {
                var key = sub.options && sub.options.applicationServerKey;
                if (!key) return true; // browser doesn't say: assume it's fine
                var a = new Uint8Array(key), b = keyToBytes(VAPID_KEY);
                if (a.length !== b.length) return false;
                for (var i = 0; i < a.length; i++) if (a[i] !== b[i]) return false;
                return true;
            } catch (e) {
                return true;
            }
        }

        // Errors say where they came from: 'browser' (the device refused or needs a tap,
        // e.g. iPhone) or 'server' (HRIS did not save the link; .status has the HTTP code).
        function failure(kind, detail) {
            var err = new Error(kind + ': ' + detail);
            err.kind = kind;
            err.status = typeof detail === 'number' ? detail : 0;
            return err;
        }

        function subscribe(reg) {
            return reg.pushManager.getSubscription().then(function (existing) {
                if (existing && !madeWithCurrentKey(existing)) {
                    return existing.unsubscribe().then(function () { return null; }, function () { return null; });
                }
                return existing;
            }).then(function (existing) {
                return existing || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(VAPID_KEY) })
                    .catch(function (e) { throw failure('browser', e && e.name || 'error'); });
            }).then(function (sub) {
                return post(SUBSCRIBE_URL, payload(sub)).then(function (res) {
                    if (!res.ok) throw failure('server', res.status);
                    return sub;
                }, function () { throw failure('server', 0); });
            });
        }

        function el(id) { return document.getElementById(id); }

        // ---------- Navbar "Install app" (optional) ----------
        // Shown in every browser tab that can install apps, even when HRIS is
        // already installed (another profile, or reinstalling): the card then
        // explains how to open it. Hidden only inside the installed app window.
        function refreshNav() {
            var nav = el('hrisSetupNavItem');
            if (nav) nav.style.display = (canInstall && !isInstalled() && !iosNeedsInstall) ? '' : 'none';
        }

        // ---------- Card ----------
        var required = false;
        var lastFocus = null;

        function openCard(isRequired) {
            required = isRequired;
            if (!el('hrisSetup')) {
                lastFocus = document.activeElement;
                document.body.appendChild(el('hrisSetupTpl').content.cloneNode(true));
                document.documentElement.style.overflow = 'hidden';
                var sheet = el('hrisSetup');
                sheet.addEventListener('mousedown', function (e) { if (e.target === sheet && !required) closeCard(); });
                el('hsClose').addEventListener('click', function () { if (!required) closeCard(); });
                sheet.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !required) return closeCard();
                    if (e.key !== 'Tab') return;
                    // Keep keyboard focus inside the card.
                    var items = sheet.querySelectorAll('button:not([disabled]):not([hidden])');
                    if (!items.length) return;
                    var first = items[0], last = items[items.length - 1];
                    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                });
            }
            el('hsClose').hidden = required;
            el('hsFoot').hidden = !required;
        }

        function closeCard() {
            var sheet = el('hrisSetup');
            if (sheet) sheet.remove();
            document.documentElement.style.overflow = '';
            refreshNav();
            if (lastFocus && lastFocus.focus) lastFocus.focus();
        }

        // screen: {required, steps, step, icon, warn, title, lead, howto[], button, onClick, alt:{label,onClick}}
        function show(screen) {
            openCard(!!screen.required);
            var steps = screen.steps || [];
            var current = steps.indexOf(screen.step);
            el('hsSteps').innerHTML = steps.map(function (label, i) {
                var state = i < current ? 'is-done' : (i === current ? 'is-current' : '');
                var dot = i < current ? '<i class="fas fa-check"></i>' : (i + 1);
                return '<li class="hs-step ' + state + '"' + (i === current ? ' aria-current="step"' : '') + '>'
                    + '<span class="hs-step-dot">' + dot + '</span><span>' + label + '</span></li>';
            }).join('');
            el('hsIcon').className = 'hs-icon' + (screen.warn ? ' is-warn' : '');
            el('hsIcon').innerHTML = '<i class="fas ' + screen.icon + '"></i>';
            el('hsTitle').textContent = screen.title;
            el('hsLead').innerHTML = screen.lead;
            el('hsHowto').innerHTML = screen.howto && screen.howto.length
                ? '<ol class="hs-howto">' + screen.howto.map(function (h) { return '<li>' + h + '</li>'; }).join('') + '</ol>'
                : '';
            var btn = el('hsBtn');
            btn.disabled = false;
            btn.innerHTML = screen.button;
            btn.onclick = screen.onClick;
            var alt = el('hsAlt');
            alt.hidden = !screen.alt;
            if (screen.alt) {
                alt.textContent = screen.alt.label;
                alt.onclick = screen.alt.onClick;
            }
            note('');
            btn.focus({ preventScroll: true });
        }

        function busy(on, label) {
            var btn = el('hsBtn');
            btn.disabled = on;
            if (on) btn.innerHTML = '<span class="hs-spin" aria-hidden="true"></span>' + label;
        }

        function note(text) { if (el('hsNote')) el('hsNote').textContent = text; }

        var chip = function (html) { return '<span class="hs-chip">' + html + '</span>'; };
        var IOS_STEPS = ['Install app', 'Allow notifications'];

        // ---------- Install (optional; required only on iPhone Safari) ----------
        function installSteps() {
            if (isIos) return [
                'Tap ' + chip('<i class="fas fa-share-square"></i> Share') + ' in Safari\'s toolbar.',
                'Scroll down and tap ' + chip('<i class="far fa-plus-square"></i> Add to Home Screen') + ', then ' + chip('Add') + '.',
                'Open <b>CPSU HRIS</b> from your Home Screen.'
            ];
            if (isAndroid && isSamsung) return [
                'Tap ' + chip('<i class="fas fa-bars"></i>') + ' at the bottom, then ' + chip('Add page to') + '.',
                'Choose ' + chip('Home screen') + ' and confirm.'
            ];
            if (isAndroid) return [
                'Tap ' + chip('<i class="fas fa-ellipsis-v"></i>') + ' at the top right.',
                'Tap ' + chip('Install app') + ' or ' + chip('Add to Home screen') + ', then ' + chip('Install') + '.'
            ];
            if (isMacSafari) return [
                'In the menu bar, choose ' + chip('File') + ' &rarr; ' + chip('Add to Dock') + '.'
            ];
            if (isEdge) return [
                'Click ' + chip('<i class="fas fa-ellipsis-h"></i>') + ' &rarr; ' + chip('Apps') + ' &rarr; ' + chip('Install this site as an app') + '.'
            ];
            return [
                'Click the install icon ' + chip('<i class="fas fa-desktop"></i>') + ' at the right end of the address bar,<br>or ' + chip('<i class="fas fa-ellipsis-v"></i>') + ' &rarr; ' + chip('Cast, save, and share') + ' &rarr; ' + chip('Install page as app') + '.'
            ];
        }

        // iPhone in Safari: required, because notifications only work in the installed app.
        function showIosInstall() {
            show({
                required: true, steps: IOS_STEPS, step: IOS_STEPS[0], icon: 'fa-mobile-alt',
                title: 'Add HRIS to your Home Screen',
                lead: 'HRIS notifications are required. On iPhone they only work from the app on your Home Screen:',
                howto: installSteps(),
                button: '<i class="fas fa-check"></i> I\'ve added it',
                onClick: function () {
                    note('Now open CPSU HRIS from its icon on your Home Screen to turn on notifications.');
                }
            });
        }

        // Where an installed HRIS is opened from, on this kind of device.
        function openInstalledHint() {
            if (isIos || isAndroid) return 'open <b>CPSU HRIS</b> from your home screen.';
            if (isMacSafari) return 'open <b>CPSU HRIS</b> from your Dock or Launchpad.';
            return 'open <b>CPSU HRIS</b> from your desktop or Start menu, or click '
                + chip('<i class="fas fa-external-link-alt"></i> Open in app') + ' at the right end of the address bar.';
        }

        // Everyone else: optional, from the navbar.
        function showInstall() {
            var oneTap = window.hrisPwa && window.hrisPwa.canPrompt();

            if (oneTap) {
                return show({
                    required: false, icon: 'fa-download',
                    title: 'Install the HRIS app',
                    lead: 'Open HRIS like any other app, straight from your desktop, Start menu or home screen, and get notifications even when the browser is closed.',
                    howto: [],
                    button: '<i class="fas fa-download"></i> Install CPSU HRIS',
                    onClick: function () {
                        busy(true, 'Installing&hellip;');
                        window.hrisPwa.prompt().then(function (outcome) {
                            if (outcome === 'accepted') {
                                closeCard();
                            } else {
                                showInstall();
                            }
                        });
                    },
                    alt: { label: 'Not now', onClick: closeCard }
                });
            }

            // The browser has no one-click install to offer: either HRIS is
            // already installed in this browser profile, or it must be done by hand.
            show({
                required: false, icon: 'fa-download',
                title: 'Install the HRIS app',
                lead: '<b>Already installed?</b> ' + openInstalledHint()
                    + '<br><br><b>Not yet?</b> Install it here:',
                howto: installSteps(),
                button: '<i class="fas fa-check"></i> Got it',
                onClick: closeCard
            });
        }

        // ---------- Notifications (required) ----------
        function notifySteps() { return isIos ? IOS_STEPS : null; }

        function showNotify() {
            show({
                required: true, steps: notifySteps(), step: IOS_STEPS[1], icon: 'fa-bell',
                title: 'Turn on notifications',
                lead: 'HRIS notifications are required. You\'ll be alerted right away when your leave or CTO moves, and when something is waiting for your approval.',
                button: '<i class="fas fa-bell"></i> Allow notifications',
                onClick: askPermission
            });
        }

        function siteSettingsStep() {
            return 'Click ' + chip('<i class="fas fa-lock"></i>') + ' at the left of the address bar &rarr; '
                + chip(isEdge ? 'Permissions for this site' : 'Site settings') + ', and set ' + chip('Notifications') + ' to <b>Allow</b>.';
        }

        function blockedSteps() {
            if (isIos) return ['Open iPhone ' + chip('Settings') + ' &rarr; ' + chip('Notifications') + '.', 'Tap <b>CPSU HRIS</b> and turn on ' + chip('Allow Notifications') + '.', 'Come back and tap <b>Check again</b>.'];
            if (isAndroid && isInstalled()) return ['Long-press the <b>CPSU HRIS</b> icon &rarr; ' + chip('<i class="fas fa-info-circle"></i> App info') + ' &rarr; ' + chip('Notifications') + '.', 'Turn notifications <b>on</b>.', 'Come back and tap <b>Check again</b>.'];
            if (isAndroid) return ['Tap ' + chip('<i class="fas fa-ellipsis-' + (isEdge ? 'h' : 'v') + '"></i>') + ' &rarr; ' + chip('Settings') + ' &rarr; ' + chip('Site settings') + ' (or ' + chip('Site permissions') + ') &rarr; ' + chip('Notifications') + '.', 'Set this site to <b>Allow</b>.', 'Come back and tap <b>Check again</b>.'];
            return [siteSettingsStep(), 'Click <b>Check again</b>.'];
        }

        // Edge (and Chrome) often show a permission request "quietly": no pop-up,
        // just a crossed-out bell in the address bar. Notification.permission then
        // stays "default", so without these steps the card came back on every page.
        function quietSteps() {
            if (isIos || isAndroid) return blockedSteps();
            return [
                'Click ' + chip('<i class="fas fa-bell-slash"></i>') + ' at the right end of the address bar and choose ' + chip('Allow') + '.',
                'No bell there? ' + siteSettingsStep(),
                'Click <b>Check again</b>.'
            ];
        }

        // Remember (for this tab) that the browser hid the request, so the next
        // page shows the steps that work instead of a button that seems to do nothing.
        function rememberQuiet(on) {
            try { on ? sessionStorage.setItem('hrisNotifyQuiet', '1') : sessionStorage.removeItem('hrisNotifyQuiet'); } catch (e) {}
        }
        function wasQuiet() {
            try { return sessionStorage.getItem('hrisNotifyQuiet') === '1'; } catch (e) { return false; }
        }

        // hidden: the browser answered without asking (true), or we're still waiting (false).
        function showQuiet(hidden) {
            show({
                required: true, steps: notifySteps(), step: IOS_STEPS[1], icon: 'fa-bell',
                title: hidden ? 'Your browser hid the request' : 'Allow notifications in your browser',
                lead: hidden
                    ? (isEdge ? 'Microsoft Edge' : 'Your browser') + ' kept the notification request quiet instead of asking you. To allow it:'
                    : 'Choose <b>Allow</b> when your browser asks. Don\'t see a pop-up? Your browser may have hidden it:',
                howto: quietSteps(),
                button: '<i class="fas fa-redo"></i> Check again',
                onClick: recheck,
                alt: { label: 'Ask again', onClick: askPermission }
            });
        }

        function showBlocked() {
            show({
                required: true, steps: notifySteps(), step: IOS_STEPS[1], icon: 'fa-bell-slash', warn: true,
                title: 'Notifications are blocked',
                lead: 'HRIS notifications are required, but this device is blocking them. To turn them on:',
                howto: blockedSteps().concat(isIos ? [] : ['In an <b>InPrivate</b> or <b>Incognito</b> window notifications can\'t be turned on. Open HRIS in a normal window instead.']),
                button: '<i class="fas fa-redo"></i> Check again',
                onClick: recheck
            });
        }

        var finishing = false;

        // Permission is granted: link this device, then let the user in.
        function finish() {
            if (finishing) return;
            finishing = true;
            rememberQuiet(false);
            if (el('hrisSetup')) busy(true, 'Finishing setup&hellip;');
            (swReg ? subscribe(swReg) : Promise.reject(failure('browser', 'no service worker'))).then(function () {
                finishing = false;
                if (!el('hrisSetup')) return;
                closeCard();
                if (window.toastr) toastr.success('All set! You\'ll get HRIS notifications on this device.');
            }, function (err) {
                finishing = false;
                if (err && err.kind === 'server') return showLinkProblem(err.status);
                showNotify();
                note(isIos
                    ? 'Tap the button to finish turning on notifications.'
                    : 'Notifications are allowed, but this device could not be linked. Please try again.');
            });
        }

        // HRIS itself did not save the link. Say so, but never lock anyone out over a server problem.
        function showLinkProblem(status) {
            show({
                required: false, icon: 'fa-bell', warn: true,
                title: 'This device isn\'t linked yet',
                lead: 'Notifications are allowed, but HRIS could not save this device'
                    + (status ? ' (error ' + status + ')' : ' (no connection)') + '. '
                    + (status === 419 ? 'The page was open for a long time; ' : '')
                    + 'Tap <b>Try again</b>. If it keeps happening, please tell the HRIS administrator.',
                button: '<i class="fas fa-redo"></i> Try again',
                onClick: finish,
                alt: { label: 'Later', onClick: closeCard }
            });
        }

        // iPhone / iPad: the sign-up must happen inside the tap itself (Safari refuses it
        // a moment later), and it is also what asks for permission. So call it first thing.
        function subscribeInThisTap() {
            var asked;
            try {
                asked = swReg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(VAPID_KEY) });
            } catch (e) {
                asked = Promise.reject(e);
            }
            return asked.then(function (sub) {
                return post(SUBSCRIBE_URL, payload(sub)).then(function (res) {
                    if (!res.ok) throw failure('server', res.status);
                }, function () { throw failure('server', 0); });
            }, function (e) {
                // Linked earlier with other server keys: replace it (subscribe() handles that).
                if (e && e.name === 'InvalidStateError') return subscribe(swReg);
                throw failure('browser', e && e.name || 'error');
            });
        }

        function recheck() {
            if (Notification.permission === 'granted') return finish();
            // Settings changes often need a reload to be seen.
            busy(true, 'Checking&hellip;');
            location.reload();
        }

        function askPermission() {
            busy(true, 'Waiting for your answer&hellip;');

            if (isIos && swReg) {
                subscribeInThisTap().then(finish, function (err) {
                    if (err && err.kind === 'server') return showLinkProblem(err.status);
                    if (Notification.permission === 'denied') return showBlocked();
                    if (Notification.permission === 'granted') {
                        showNotify();
                        return note('Almost done: tap the button once more.');
                    }
                    showNotify();
                    note('Choose Allow when your iPhone asks. Nothing appeared? Tap the button again.');
                });
                return;
            }

            var answered = false;
            // A quiet request never shows a pop-up and may never answer, so
            // after a few seconds show where the browser put it.
            var hint = setTimeout(function () { if (!answered) showQuiet(false); }, 4000);
            Promise.resolve(Notification.requestPermission()).then(function (permission) {
                answered = true;
                clearTimeout(hint);
                if (permission === 'granted') return finish();
                if (permission === 'denied') return showBlocked();
                // "default" right after asking: dismissed, or hidden by the browser.
                rememberQuiet(true);
                showQuiet(true);
            }).catch(function () {
                answered = true;
                clearTimeout(hint);
                showNotify();
                note('Something went wrong. Please try again.');
            });
        }

        function requireNotifications() {
            if (Notification.permission === 'granted') return finish();
            if (Notification.permission === 'denied') return showBlocked();
            return wasQuiet() ? showQuiet(true) : showNotify();
        }

        // Close the card as soon as the user allows from the address bar or site
        // settings, without needing "Check again" or a reload.
        function watchPermission() {
            var onChange = function () {
                if (!required || !el('hrisSetup')) return;
                if (Notification.permission === 'granted') finish();
                else if (Notification.permission === 'denied') showBlocked();
            };
            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({ name: 'notifications' }).then(function (status) {
                    status.onchange = onChange;
                }).catch(function () {});
            }
            window.addEventListener('focus', onChange);
            document.addEventListener('visibilitychange', function () { if (!document.hidden) onChange(); });
        }

        // "Send a test notification" (More menu on phones): links this device if needed,
        // then asks HRIS to push a test to every device of the signed-in account.
        window.hrisPush = {
            test: function () {
                var say = function (type, text) { if (window.toastr) toastr[type](text); else alert(text); };
                if (!pushSupported) {
                    return say('info', iosNeedsInstall || isIos
                        ? 'On iPhone, notifications only work in the HRIS app on your Home Screen. Open it from there and try again.'
                        : 'This browser can\'t receive notifications. Try Chrome, Edge, Safari or Firefox.');
                }
                if (Notification.permission !== 'granted') return requireNotifications();
                var link = swReg ? subscribe(swReg) : Promise.resolve();
                link.catch(function () {}).then(function () {
                    return post(@json(route('push.test')), {});
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) {
                        if (!res.ok) return say('error', data.message || ('Could not send a test (error ' + res.status + ').'));
                        if (!data.devices) return say('warning', data.message || 'No device is linked to your account yet.');
                        if (data.delivered === data.devices) {
                            return say('success', 'Test sent to ' + data.devices + ' device' + (data.devices > 1 ? 's' : '') + '. It should appear in a few seconds.');
                        }
                        say('warning', 'Sent to ' + data.delivered + ' of ' + data.devices + ' devices. The others could not be reached'
                            + ((data.failures || []).some(function (f) { return f.removed; }) ? ' and were unlinked; they re-link the next time HRIS is opened on them.' : '; please tell the HRIS administrator.'));
                    });
                }).catch(function () { say('error', 'Could not reach HRIS. Check your connection.'); });
            }
        };

        // Old versions stored this flag and hid the Install button for good, even after uninstalling.
        try { localStorage.removeItem('hrisInstalled'); } catch (e) {}

        document.addEventListener('DOMContentLoaded', function () {
            // Navbar "Install app" opens the optional install card.
            document.addEventListener('click', function (e) {
                if (e.target.closest('#hrisSetupBtn')) {
                    e.preventDefault();
                    if (!required) showInstall();
                }
            });
            // An open install card switches to one-click install once the browser offers it.
            document.addEventListener('hris:installable', function () {
                if (el('hrisSetup') && !required) showInstall();
            });
            document.addEventListener('hris:installed', function () {
                if (el('hrisSetup') && !required) closeCard();
            });

            refreshNav();

            if (iosNeedsInstall) return showIosInstall();
            if (!pushSupported) return; // can't receive push here at all, so never block

            navigator.serviceWorker.ready.then(function (reg) {
                swReg = reg;
                if (Notification.permission === 'granted') {
                    rememberQuiet(false);
                    // Re-link this device to the account now signed in (shared PCs, key changes).
                    subscribe(reg).catch(function (err) {
                        if (err && err.kind === 'browser') {
                            // iPhone: a new link can only be made from a tap, so ask for one.
                            watchPermission();
                            return showNotify();
                        }
                        // HRIS did not save it: mention it once per visit, without blocking.
                        try {
                            if (sessionStorage.getItem('hrisLinkWarned')) return;
                            sessionStorage.setItem('hrisLinkWarned', '1');
                        } catch (e) {}
                        if (window.toastr) toastr.warning('This device could not be linked for notifications' + (err && err.status ? ' (error ' + err.status + ')' : '') + '. It will try again on the next page.');
                    });
                } else {
                    watchPermission();
                    requireNotifications();
                }

                // Signing out stops this device getting the account's alerts: HRIS forgets the
                // link. The browser keeps its subscription on purpose, so the next sign-in can
                // re-link it without a tap (iPhone only allows a brand-new one from a tap).
                document.addEventListener('submit', function (e) {
                    var form = e.target;
                    if (!form || !form.action || form.dataset.pushCleared || new URL(form.action, location.href).pathname !== LOGOUT_PATH) return;
                    e.preventDefault();
                    form.dataset.pushCleared = '1';

                    var done = function () { form.submit(); };
                    var timer = setTimeout(done, 1500);

                    reg.pushManager.getSubscription().then(function (sub) {
                        if (!sub) return;
                        return post(UNSUBSCRIBE_URL, { endpoint: sub.endpoint }, true);
                    }).catch(function () {}).then(function () {
                        clearTimeout(timer);
                        done();
                    });
                }, true);
            });
        });
    })();
</script>
@endif
