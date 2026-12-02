{{--
    Phone navigation (< 768px): an app-style bottom tab bar plus a "More" sheet,
    replacing the sidebar. Styles: template/dist/css/mobile-app.css.

    The tabs are read from the sidebar menu (partials/control) so each account
    sees exactly the pages it may open; the first four of PRIORITY that the
    account has become tabs, everything else goes into "More".
--}}
@php
    $mnUser = auth()->guard($guard)->user();
    $mnProfile = $mnUser && $mnUser->profile && file_exists(public_path('Profile/Employee/' . $mnUser->profile))
        ? asset('Profile/Employee/' . $mnUser->profile)
        : asset('Profile/Employee/default.png');
    $mnName = $mnUser ? ucwords(strtolower(trim($mnUser->fname . ' ' . $mnUser->lname))) : '';
    $mnRole = $guard == 'employee'
        ? ($mnUser->emp_status == 1 ? $mnUser->position : 'Employee')
        : ucfirst($mnUser->role);
    $mnPriority = [
        route('dashboard'), route('empPDS'), route('leavesReadEmp'), route('dtr-read'),
        route('emp_list'), route('leavesRead', 1), route('drive'),
    ];
@endphp

<nav class="bnav" id="bnav" aria-label="Main navigation">
    <div class="bnav-track" id="bnavTrack">
        <span class="bnav-pill is-none" id="bnavPill" aria-hidden="true"></span>
    </div>
</nav>

<div class="bsheet" id="bsheet" aria-hidden="true">
    <div class="bsheet-backdrop" data-bsheet-close></div>
    <div class="bsheet-panel" id="bsheetPanel" role="dialog" aria-modal="true" aria-label="Menu" tabindex="-1">
        <div class="bsheet-grip" aria-hidden="true"></div>

        <div class="bsheet-user">
            <img src="{{ $mnProfile }}" alt="">
            <div class="bsheet-user-text">
                <span class="bsheet-user-name">{{ $mnName }}</span>
                <span class="bsheet-user-role">{{ $mnRole }}</span>
            </div>
        </div>

        <div id="bsheetMenu"></div>

        <div class="bsheet-list">
            <a href="#" class="bsheet-row" data-toggle="modal" data-target="#dataPrivacyModal" data-bsheet-close>
                <i class="fas fa-shield-halved"></i> Data Privacy Policy
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bsheet-row is-danger">
                    <i class="fas fa-arrow-right-from-bracket"></i> Sign out
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        var PRIORITY = @json($mnPriority);
        var TABS = 4;
        var phone = window.matchMedia('(max-width: 767.98px)');

        // ---------- Menu items from the sidebar ----------
        function norm(url) { return String(url).replace(/[?#].*$/, '').replace(/\/+$/, ''); }
        var seen = {};
        var items = [];
        document.querySelectorAll('#mainSidebar .nav-sidebar a.nav-link').forEach(function (a) {
            var href = a.getAttribute('href');
            if (!href || href === '#' || href.indexOf('javascript:') === 0) return;
            var key = norm(a.href);
            if (seen[key]) return;
            seen[key] = true;
            var p = a.querySelector('p');
            var label = (p ? p.childNodes[0].textContent : a.textContent).trim();
            var icon = a.querySelector('.nav-icon');
            items.push({
                href: a.href, key: key,
                label: label,
                short: label === 'Dashboard' ? 'Home' : label,
                icon: icon ? icon.className.replace(/\b(nav-icon|pt-1)\b/g, '').trim() : 'fas fa-circle',
                active: a.classList.contains('active')
            });
        });

        var rank = function (it) { var i = PRIORITY.map(norm).indexOf(it.key); return i < 0 ? 100 + items.indexOf(it) : i; };
        var ordered = items.slice().sort(function (a, b) { return rank(a) - rank(b); });
        var tabs = ordered.slice(0, TABS);
        var more = items.filter(function (it) { return tabs.indexOf(it) < 0; });

        // ---------- Tab bar ----------
        var track = document.getElementById('bnavTrack');
        var pill = document.getElementById('bnavPill');
        var n = tabs.length + 1;
        track.style.setProperty('--n', n);

        function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
        function tabHtml(it, i) {
            return '<a class="bnav-item' + (it.active ? ' is-active' : '') + '" href="' + esc(it.href) + '" data-i="' + i + '"'
                + (it.active ? ' aria-current="page"' : '') + '>'
                + '<span class="bnav-ico"><i class="' + esc(it.icon) + '"></i></span>'
                + '<span class="bnav-label">' + esc(it.short) + '</span></a>';
        }
        track.insertAdjacentHTML('beforeend', tabs.map(tabHtml).join('')
            + '<button type="button" class="bnav-item" id="bnavMore" data-i="' + tabs.length + '" aria-haspopup="dialog" aria-controls="bsheet" aria-expanded="false">'
            + '<span class="bnav-ico"><i class="fas fa-grip"></i></span><span class="bnav-label">More</span></button>');

        var moreBtn = document.getElementById('bnavMore');
        var activeIndex = tabs.findIndex(function (it) { return it.active; });
        if (activeIndex < 0 && more.some(function (it) { return it.active; })) {
            activeIndex = tabs.length;
            moreBtn.classList.add('is-active');
        }
        function movePill(i) {
            pill.classList.toggle('is-none', i < 0);
            if (i >= 0) track.style.setProperty('--i', i);
        }
        movePill(activeIndex);

        // Tapping a tab slides the highlight there right away, before the page loads.
        track.addEventListener('click', function (e) {
            var tab = e.target.closest('a.bnav-item');
            if (!tab || e.metaKey || e.ctrlKey || e.shiftKey) return;
            track.querySelectorAll('.bnav-item').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
            movePill(Number(tab.dataset.i));
        });

        // ---------- "More" sheet ----------
        var sheet = document.getElementById('bsheet');
        var panel = document.getElementById('bsheetPanel');
        var menu = document.getElementById('bsheetMenu');
        if (more.length) {
            menu.innerHTML = '<p class="bsheet-title">Menu</p><div class="bsheet-grid">'
                + more.map(function (it, i) {
                    return '<a class="bsheet-tile' + (it.active ? ' is-active' : '') + '" href="' + esc(it.href) + '" style="--d:' + i + '">'
                        + '<span class="bsheet-tile-ico"><i class="' + esc(it.icon) + '"></i></span>'
                        + '<span>' + esc(it.label) + '</span></a>';
                }).join('') + '</div>';
        }

        var lastFocus = null;
        function openSheet() {
            lastFocus = document.activeElement;
            sheet.classList.add('is-open');
            document.body.classList.add('bsheet-open');
            sheet.setAttribute('aria-hidden', 'false');
            moreBtn.setAttribute('aria-expanded', 'true');
            document.documentElement.style.overflow = 'hidden';
            panel.style.transform = '';
            setTimeout(function () { panel.focus({ preventScroll: true }); }, 50);
        }
        function closeSheet() {
            if (!sheet.classList.contains('is-open')) return;
            sheet.classList.remove('is-open');
            document.body.classList.remove('bsheet-open');
            sheet.setAttribute('aria-hidden', 'true');
            moreBtn.setAttribute('aria-expanded', 'false');
            document.documentElement.style.overflow = '';
            panel.style.transform = '';
            if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
        }
        moreBtn.addEventListener('click', function () {
            sheet.classList.contains('is-open') ? closeSheet() : openSheet();
        });
        sheet.addEventListener('click', function (e) {
            if (e.target.closest('[data-bsheet-close]')) closeSheet();
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSheet(); });
        phone.addEventListener && phone.addEventListener('change', function (e) { if (!e.matches) closeSheet(); });

        // Swipe the sheet down to close it.
        var startY = null, dy = 0;
        panel.addEventListener('touchstart', function (e) {
            startY = panel.scrollTop <= 0 ? e.touches[0].clientY : null;
            dy = 0;
        }, { passive: true });
        panel.addEventListener('touchmove', function (e) {
            if (startY === null) return;
            dy = Math.max(0, e.touches[0].clientY - startY);
            if (dy > 0) {
                panel.style.transition = 'none';
                panel.style.transform = 'translateY(' + dy + 'px)';
            }
        }, { passive: true });
        panel.addEventListener('touchend', function () {
            if (startY === null) return;
            panel.style.transition = '';
            dy > 90 ? closeSheet() : (panel.style.transform = '');
            startY = null;
        });

        // ---------- Keyboard open: hide the bar so the field stays visible ----------
        var typing = 'input:not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]):not([type=file]), textarea, select, [contenteditable="true"]';
        document.addEventListener('focusin', function (e) {
            if (phone.matches && e.target.matches && e.target.matches(typing)) document.body.classList.add('bnav-kb');
        });
        document.addEventListener('focusout', function () {
            setTimeout(function () {
                var el = document.activeElement;
                if (!(el && el.matches && el.matches(typing))) document.body.classList.remove('bnav-kb');
            }, 80);
        });

        // ---------- Leave pages: tap "Other leave credits" to show / hide them ----------
        document.addEventListener('click', function (e) {
            var head = phone.matches && e.target.closest('.lv-others-head');
            if (!head || e.target.closest('button, a')) return;
            head.closest('.lv-profile').classList.toggle('is-open');
        });

        // ---------- Leave status: each application folds into a one-line summary ----------
        // Only when the page lists several; tapping a summary shows the full timeline and its buttons.
        document.addEventListener('DOMContentLoaded', function () {
            if (!phone.matches) return;
            var lines = document.querySelectorAll('.content .tab-content .timeline');
            if (lines.length < 2) return;
            lines.forEach(function (tl) {
                var label = tl.querySelector(':scope > .time-label');
                if (!label) return;
                var text = (tl.querySelector('.timeline-body') || tl).innerText || '';
                var type = (text.match(/TYPE OF LEAVE[^:]*:\s*([^\n]+)/i) || [])[1];
                var dates = (text.match(/INCLUSIVE DATES?\s*:\s*([^\n]+)/i) || [])[1];
                var needsAction = [].some.call(tl.querySelectorAll('button, a.btn'), function (b) {
                    return b.offsetParent !== null && /approve|sign|return/i.test(b.textContent) && !/preview/i.test(b.textContent);
                });
                var sum = document.createElement('button');
                sum.type = 'button';
                sum.className = 'tl-sum';
                sum.setAttribute('aria-expanded', 'false');
                sum.innerHTML = '<span class="tl-sum-text"><span class="tl-sum-name">' + esc(label.textContent.trim()) + '</span>'
                    + '<span class="tl-sum-meta">' + esc([type, dates].filter(Boolean).map(function (s) { return s.trim(); }).join(' · ') || 'Leave application') + '</span>'
                    + (needsAction ? '<span class="tl-sum-badge">Needs your action</span>' : '') + '</span>'
                    + '<i class="fas fa-chevron-down tl-sum-chev" aria-hidden="true"></i>';
                sum.addEventListener('click', function () {
                    var open = tl.classList.toggle('tl-open');
                    sum.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                tl.insertBefore(sum, tl.firstChild);
                tl.classList.add('tl-fold');
            });
        });

        // ---------- PDS: bring the current section's chip into view ----------
        document.addEventListener('DOMContentLoaded', function () {
            if (!phone.matches) return;
            document.querySelectorAll('.pds-nav > a.is-active').forEach(function (a) {
                var nav = a.parentElement;
                var left = a.getBoundingClientRect().left - nav.getBoundingClientRect().left + nav.scrollLeft;
                nav.scrollLeft = left - (nav.clientWidth - a.offsetWidth) / 2;
            });
        });

        // ---------- Wide tables scroll sideways inside their card ----------
        function wrapTables(root) {
            if (!phone.matches) return;
            (root || document).querySelectorAll('.content table').forEach(function (t) {
                if (t.closest('.table-responsive, .bnav-scroll, .dataTables_scroll, .fc, .modal')) return;
                var w = document.createElement('div');
                w.className = 'bnav-scroll';
                t.parentNode.insertBefore(w, t);
                w.appendChild(t);
            });
        }
        // After DataTables and other plugins have set up their own wrappers,
        // and again for any DataTable that finishes setting up later.
        window.addEventListener('load', function () {
            wrapTables();
            if (window.jQuery) jQuery(document).on('init.dt', function () { wrapTables(); });
        });
    })();
</script>
