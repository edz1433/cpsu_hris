<!-- Installable app (PWA) -->
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#146a3b">
<link rel="apple-touch-icon" href="{{ asset('app-icons/apple-touch-icon.png') . '?v=2' }}">
{{--
    Install popup: a small card in the corner, like a notification, offered
    whenever this browser profile can install HRIS (Chrome / Edge fire
    beforeinstallprompt only while the app is NOT installed in that profile, so
    every Chrome profile / signed-in account is offered it on its own).
    "Not now" hides it for SNOOZE_DAYS in that profile. Never shown inside the
    installed app, or while the required setup card (partials/push) is open.
--}}
<style>
    /* Out of the way while a dialog is open; it comes back when the dialog closes. */
    body.modal-open .hrisi { display: none; }
    .hrisi {
        position: fixed; right: 20px; bottom: 20px; z-index: 19000;
        width: 360px; max-width: calc(100vw - 32px);
        display: flex; gap: 14px; padding: 16px 16px 14px;
        border-radius: 16px; background: #fff; color: #1c2b24;
        box-shadow: 0 18px 48px -10px rgba(5, 30, 18, .42), 0 0 0 1px rgba(20, 106, 59, .08);
        font-family: inherit; font-size: 14px; line-height: 1.45;
    }
    .hrisi[hidden] { display: none; }
    .hrisi-icon { flex: 0 0 48px; width: 48px; height: 48px; border-radius: 12px; }
    .hrisi-text { flex: 1 1 auto; min-width: 0; }
    .hrisi-title { margin: 1px 24px 2px 0; font-size: 15px; font-weight: 700; }
    .hrisi-lead { margin: 0; color: #56655d; font-size: 13px; }
    .hrisi-actions { display: flex; gap: 8px; margin-top: 12px; }
    .hrisi-btn {
        height: 36px; padding: 0 16px; border-radius: 10px; border: 0;
        font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;
    }
    .hrisi-btn:focus-visible, .hrisi-x:focus-visible { outline: 3px solid #9ad3b3; outline-offset: 2px; }
    .hrisi-install { background: #146a3b; color: #fff; }
    .hrisi-install:hover { background: #0f5a32; }
    .hrisi-later { background: #f0f4f2; color: #2c3d34; }
    .hrisi-later:hover { background: #e3ebe6; }
    .hrisi-x {
        position: absolute; top: 8px; right: 8px; width: 30px; height: 30px;
        border: 0; border-radius: 8px; background: none; color: #8a978f;
        font-size: 20px; line-height: 1; cursor: pointer;
    }
    .hrisi-x:hover { background: #f4f7f5; color: #1c2b24; }
    @keyframes hrisi-in { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: no-preference) { .hrisi { animation: hrisi-in .3s cubic-bezier(.2, .8, .2, 1); } }
    @media (max-width: 575.98px) {
        .hrisi { right: 12px; left: 12px; bottom: calc(12px + env(safe-area-inset-bottom)); width: auto; max-width: none; }
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .hrisi {
            background: var(--dm-surface);
            color: var(--dm-text);
            box-shadow: 0 18px 48px -10px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(0, 0, 0, 0.272);
        }
        html[data-theme="dark"] .hrisi-lead {
            color: var(--dm-text-2);
        }
        html[data-theme="dark"] .hrisi-install {
            background: #146a3b;
            color: #fff;
        }
        html[data-theme="dark"] .hrisi-install:hover {
            background: #0f5a32;
        }
        html[data-theme="dark"] .hrisi-later {
            background: var(--dm-surface-2);
            color: var(--dm-text);
        }
        html[data-theme="dark"] .hrisi-later:hover {
            background: var(--dm-surface-3);
        }
        html[data-theme="dark"] .hrisi-x {
            background: none;
            color: var(--dm-text-muted);
        }
        html[data-theme="dark"] .hrisi-x:hover {
            background: var(--dm-surface-2);
            color: var(--dm-text);
        }
    }
    /* @dark-mode:end */
</style>
<script>
    (function () {
        var SNOOZE_DAYS = 7;
        var SNOOZE_KEY = 'hrisInstallSnoozeUntil';
        var ICON = @json(asset('app-icons/icon-192.png') . '?v=2');

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {});
            });
        }

        var deferredPrompt = null;

        function isStandalone() {
            return window.navigator.standalone === true
                || window.matchMedia('(display-mode: standalone)').matches
                || window.matchMedia('(display-mode: window-controls-overlay)').matches
                || window.matchMedia('(display-mode: minimal-ui)').matches;
        }

        // Shared with the navbar "Install App" card (partials/push).
        window.hrisPwa = {
            isStandalone: isStandalone,
            canPrompt: function () { return !!deferredPrompt; },
            prompt: function () {
                if (!deferredPrompt) return Promise.resolve('unavailable');
                var p = deferredPrompt;
                deferredPrompt = null;
                hidePopup();
                p.prompt();
                return p.userChoice.then(function (choice) { return choice.outcome; });
            }
        };

        // ---------- Popup ----------
        function snoozed() {
            try { return Number(localStorage.getItem(SNOOZE_KEY) || 0) > Date.now(); } catch (e) { return false; }
        }
        function snooze() {
            try { localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_DAYS * 86400000)); } catch (e) {}
        }

        function hidePopup() {
            var el = document.getElementById('hrisInstallPopup');
            if (el) el.remove();
        }

        function showPopup() {
            if (!deferredPrompt || isStandalone() || snoozed() || document.getElementById('hrisInstallPopup')) return;
            // Wait while the required notification card is on screen.
            if (document.getElementById('hrisSetup')) return setTimeout(showPopup, 2000);

            var box = document.createElement('div');
            box.className = 'hrisi';
            box.id = 'hrisInstallPopup';
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-labelledby', 'hrisiTitle');
            box.innerHTML =
                '<img class="hrisi-icon" alt="" src="' + ICON + '">' +
                '<div class="hrisi-text">' +
                    '<p class="hrisi-title" id="hrisiTitle">Install CPSU HRIS</p>' +
                    '<p class="hrisi-lead">Open HRIS like any app, from your desktop, Start menu or home screen, with notifications even when the browser is closed.</p>' +
                    '<div class="hrisi-actions">' +
                        '<button type="button" class="hrisi-btn hrisi-install">Install</button>' +
                        '<button type="button" class="hrisi-btn hrisi-later">Not now</button>' +
                    '</div>' +
                '</div>' +
                '<button type="button" class="hrisi-x" aria-label="Close">&times;</button>';

            box.querySelector('.hrisi-install').addEventListener('click', function () {
                window.hrisPwa.prompt().then(function (outcome) {
                    if (outcome !== 'accepted') snooze();
                });
            });
            box.querySelector('.hrisi-later').addEventListener('click', function () { snooze(); hidePopup(); });
            box.querySelector('.hrisi-x').addEventListener('click', function () { snooze(); hidePopup(); });

            document.body.appendChild(box);
        }

        // ---------- Browser events ----------
        // Fired only while HRIS is installable and not installed in this browser profile.
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPrompt = e;
            document.dispatchEvent(new Event('hris:installable'));
            // Let the page settle (and any required card open) before offering.
            var later = function () { setTimeout(showPopup, 2500); };
            document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', later) : later();
        });

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            hidePopup();
            document.dispatchEvent(new Event('hris:installed'));
            if (window.toastr) toastr.success('CPSU HRIS is installed. You can open it from your desktop, Start menu or home screen.');
        });
    })();
</script>
