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
    // Page URL => [icon, colour, short tab label]. Pages not listed keep their sidebar icon.
    $mnPages = [];
    foreach ([
        ['dashboard', [], 'home', 'green', 'Home'],
        ['empPDS', [], 'pds', 'green', 'PDS'],
        ['leavesReadEmp', [], 'leave', 'teal', 'Leave'],
        ['leavesRead', [1], 'leave', 'teal', 'Leave'],
        ['dtr-read', [], 'dtr', 'blue', 'DTR'],
        ['emp_list', [], 'employees', 'blue', 'Employees'],
        ['readTiredness', [], 'tardiness', 'amber', 'Tardiness'],
        ['officeList', [], 'offices', 'slate', 'Offices'],
        ['drive', [], 'spms', 'violet', 'SPMS'],
        ['eventIndex', [], 'events', 'rose', 'Events'],
        ['announcements.index', [], 'jobs', 'amber', 'Notices'],
        ['appList', [], 'careers', 'indigo', 'Applicants'],
        ['jlist', [], 'jobs', 'indigo', 'Jobs'],
        ['eteEvaluationList', [], 'ete', 'indigo', 'ETE'],
        ['interviewEvaluationList', [], 'interview', 'indigo', 'Interviews'],
        ['contracts.index', [], 'contracts', 'violet', 'Contracts'],
        ['ulist', [], 'users', 'blue', 'Users'],
        ['audit-logs.index', [], 'audit', 'slate', 'Audit'],
        ['settings', [], 'settings', 'slate', 'Settings'],
    ] as [$name, $params, $icon, $tone, $short]) {
        if (Route::has($name)) {
            $mnPages[route($name, $params)] = ['icon' => $icon, 'tone' => $tone, 'short' => $short];
        }
    }
@endphp

{{-- Start loading a menu page as soon as it is pressed (phone) or hovered (desktop), so it opens
     almost at once (Chrome/Edge; ignored elsewhere). Laravel treats these as preloads, not visits:
     App\Http\Middleware\MarkPrefetchRequests. --}}
<script type="speculationrules">
{"prefetch": [{"where": {"selector_matches": "a.bnav-item, a.bsheet-tile, a.mbrand, #mainSidebar a.nav-link[href]:not([href='#'])"}, "eagerness": "moderate"}]}
</script>

{{-- Skeleton of a page, shown over the content while the next page loads (skeleton.css). --}}
<div class="nav-skel" id="navSkel" aria-hidden="true">
    <div class="nav-skel-inner">
        <span class="sk nav-skel-hero"></span>
        <div class="sk-grid">
            @for ($i = 0; $i < 4; $i++)
                <div class="sk-card">
                    <div class="sk-card-head">
                        <span class="sk sk-circle"></span>
                        <div><span class="sk sk-line is-mid"></span><span class="sk sk-line is-short"></span></div>
                    </div>
                </div>
            @endfor
        </div>
        <div class="nav-skel-panel">
            <span class="sk sk-line is-title"></span>
            @for ($i = 0; $i < 6; $i++)
                <div class="nav-skel-row">
                    <span class="sk sk-circle"></span>
                    <div><span class="sk sk-line" style="width: {{ [70, 55, 80, 60, 75, 50][$i] }}%"></span><span class="sk sk-line is-tiny"></span></div>
                    <span class="sk sk-pill"></span>
                </div>
            @endfor
        </div>
    </div>
</div>

<nav class="bnav no-anim" id="bnav" aria-label="Main navigation">
    {{-- Bar background with a wave-shaped dip at x=1500; slid under the active tab. --}}
    <div class="bnav-clip" aria-hidden="true">
        <svg class="bnav-wave" viewBox="0 0 3000 240" width="3000" height="240" focusable="false">
            <path d="M0 0H1438C1452 0 1458 4 1463 12C1471 24.8 1483 34 1500 34C1517 34 1529 24.8 1537 12C1542 4 1548 0 1562 0H3000V240H0Z"/>
        </svg>
    </div>
    <span class="bnav-orb is-none" id="bnavOrb" aria-hidden="true"></span>
    <div class="bnav-track" id="bnavTrack"></div>
</nav>

<div class="bsheet" id="bsheet" aria-hidden="true">
    <div class="bsheet-backdrop" data-bsheet-close></div>
    <div class="bsheet-panel" id="bsheetPanel" role="dialog" aria-modal="true" aria-labelledby="bsheetTitle" tabindex="-1">
        <div class="bsheet-grip" aria-hidden="true"></div>

        <div class="bsheet-head">
            <h2 class="bsheet-head-title" id="bsheetTitle">Menu</h2>
            <button type="button" class="bsheet-close" data-bsheet-close aria-label="Close menu" data-icon="close"></button>
        </div>

        <div class="bsheet-user">
            <img src="{{ $mnProfile }}" alt="">
            <div class="bsheet-user-text">
                <span class="bsheet-user-name">{{ $mnName }}</span>
                <span class="bsheet-user-role">{{ $mnRole }}</span>
            </div>
        </div>

        <div id="bsheetMenu"></div>

        <p class="bsheet-title">Account</p>
        <div class="bsheet-list">
            <button type="button" class="bsheet-row" id="bsheetTestPush" data-bsheet-close>
                <span class="bsheet-row-ico" data-tone="blue" data-icon="bell"></span>
                <span class="bsheet-row-text">Send a test notification</span>
            </button>
            <a href="#" class="bsheet-row" data-toggle="modal" data-target="#dataPrivacyModal" data-bsheet-close>
                <span class="bsheet-row-ico" data-tone="green" data-icon="privacy"></span>
                <span class="bsheet-row-text">Data Privacy Policy</span>
                <span data-icon="chev" class="bsheet-row-chev-wrap"></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bsheet-row is-danger">
                    <span class="bsheet-row-ico" data-tone="rose" data-icon="logout"></span>
                    <span class="bsheet-row-text">Sign out</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        var PRIORITY = @json($mnPriority);
        var PAGES = @json((object) $mnPages);
        var TABS = 4;
        // Same query as mobile-app.css: phones, and phones held sideways.
        var phone = window.matchMedia('(max-width: 767.98px), (max-height: 500px) and (max-width: 991.98px) and (pointer: coarse)');

        // ---------- One icon set (24px grid, 2px stroke); ".s" fills in when active ----------
        var ICONS = {
            home: '<path class="s" d="M3 10a2 2 0 0 1 .71-1.53l7-6a2 2 0 0 1 2.58 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/>',
            pds: '<rect class="s" x="2" y="5" width="20" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6.17 15a3 3 0 0 1 5.66 0"/><path d="M15 10h3"/><path d="M15 14h3"/>',
            leave: '<rect class="s" x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/>',
            dtr: '<circle class="s" cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            more: '<rect class="s" x="3" y="3" width="7" height="7" rx="1.5"/><rect class="s" x="14" y="3" width="7" height="7" rx="1.5"/><rect class="s" x="14" y="14" width="7" height="7" rx="1.5"/><rect class="s" x="3" y="14" width="7" height="7" rx="1.5"/>',
            employees: '<path class="s" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle class="s" cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            tardiness: '<path d="M5 22h14"/><path d="M5 2h14"/><path class="s" d="M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22"/><path d="M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/>',
            offices: '<rect class="s" x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
            spms: '<path class="s" d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/><path d="m9 13 2 2 4-4"/>',
            events: '<rect class="s" x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>',
            careers: '<rect class="s" x="2" y="6" width="20" height="14" rx="2"/><path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            jobs: '<path class="s" d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
            ete: '<rect x="8" y="2" width="8" height="4" rx="1"/><path class="s" d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
            interview: '<path class="s" d="M14 9a2 2 0 0 1-2 2H6l-4 4V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z"/><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"/>',
            contracts: '<path class="s" d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 12h5"/><path d="M8 17c.8-1 1.6-1 2.2 0s1.4 1 2.2 0 1.6-1 2.2 0"/>',
            users: '<circle class="s" cx="9" cy="7" r="4"/><path d="M10 15H6a4 4 0 0 0-4 4v2"/><circle cx="18" cy="17" r="3"/><path d="M18 12v2M18 20v2M14.5 15l1.5 1M20 18l1.5 1M14.5 19l1.5-1M20 16l1.5-1"/>',
            audit: '<rect x="8" y="2" width="8" height="4" rx="1"/><path class="s" d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>',
            settings: '<path class="s" d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
            privacy: '<path class="s" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
            logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            chev: '<path d="m9 18 6-6-6-6"/>',
            bell: '<path class="s" d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            close: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'
        };
        function svg(name) {
            return '<svg class="hi" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
        }
        document.querySelectorAll('#bsheet [data-icon]').forEach(function (el) { el.innerHTML = svg(el.dataset.icon); });
        // Push not set up on this server (partials/push not active): no test button.
        if (!window.hrisPush) document.getElementById('bsheetTestPush').style.display = 'none';

        // ---------- Menu items from the sidebar ----------
        function norm(url) { return String(url).replace(/[?#].*$/, '').replace(/\/+$/, ''); }
        var pageInfo = {};
        Object.keys(PAGES).forEach(function (u) {
            var a = document.createElement('a'); a.href = u;
            pageInfo[norm(a.href)] = PAGES[u];
        });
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
            var info = pageInfo[key] || {};
            items.push({
                href: a.href, key: key,
                label: label === 'Dashboard' ? 'Home' : label,
                short: info.short || label,
                svg: info.icon || null,
                tone: info.tone || 'green',
                icon: icon ? icon.className.replace(/\b(nav-icon|pt-1)\b/g, '').trim() : 'fas fa-circle',
                active: a.classList.contains('active')
            });
        });

        var rank = function (it) { var i = PRIORITY.map(norm).indexOf(it.key); return i < 0 ? 100 + items.indexOf(it) : i; };
        var ordered = items.slice().sort(function (a, b) { return rank(a) - rank(b); });
        var tabs = ordered.slice(0, TABS);
        var more = items.filter(function (it) { return tabs.indexOf(it) < 0; });

        // ---------- Tab bar ----------
        var bar = document.getElementById('bnav');
        var track = document.getElementById('bnavTrack');
        var orb = document.getElementById('bnavOrb');

        function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
        function iconOf(it) { return it.svg ? svg(it.svg) : '<i class="' + esc(it.icon) + '" aria-hidden="true"></i>'; }
        function tabHtml(it, i) {
            return '<a class="bnav-item' + (it.active ? ' is-active' : '') + '" href="' + esc(it.href) + '" data-i="' + i + '"'
                + ' aria-label="' + esc(it.label) + '"' + (it.active ? ' aria-current="page"' : '') + '>'
                + '<span class="bnav-ico">' + iconOf(it) + '</span>'
                + '<span class="bnav-label" aria-hidden="true">' + esc(it.short) + '</span></a>';
        }
        track.insertAdjacentHTML('beforeend', tabs.map(tabHtml).join('')
            + '<button type="button" class="bnav-item" id="bnavMore" data-i="' + tabs.length + '" aria-haspopup="dialog" aria-controls="bsheet" aria-expanded="false">'
            + '<span class="bnav-ico">' + svg('more') + '</span><span class="bnav-label">More</span></button>');

        var moreBtn = document.getElementById('bnavMore');
        var activeIndex = tabs.findIndex(function (it) { return it.active; });
        if (activeIndex < 0 && more.some(function (it) { return it.active; })) {
            activeIndex = tabs.length;
            moreBtn.classList.add('is-active');
        }
        // The round button + wave dip sit over tab i (or hide when no tab is current).
        var tabEls = track.querySelectorAll('.bnav-item');
        var orbAt = -1;
        function movePill(i, instant) {
            var el = tabEls[i];
            if (instant) bar.classList.add('no-anim');
            if (!el) {
                orbAt = -1;
                orb.classList.add('is-none');
                bar.style.setProperty('--x', '-200px');
            } else {
                var r = el.getBoundingClientRect(), b = bar.getBoundingClientRect();
                bar.style.setProperty('--x', Math.round(r.left - b.left + r.width / 2) + 'px');
                if (orbAt !== i) {
                    orb.innerHTML = el.querySelector('.bnav-ico').innerHTML;
                    orb.classList.remove('is-none', 'is-pop');
                    void orb.offsetWidth;            // restart the icon animation
                    if (!instant) orb.classList.add('is-pop');
                }
                orbAt = i;
            }
            if (instant) requestAnimationFrame(function () { requestAnimationFrame(function () { bar.classList.remove('no-anim'); }); });
        }
        movePill(activeIndex, true);
        window.addEventListener('resize', function () { movePill(orbAt, true); });
        // The round button acts as the tab it stands for (e.g. closes the menu when it is "More").
        orb.addEventListener('click', function () { if (tabEls[orbAt]) tabEls[orbAt].click(); });

        // Tapping a tab slides the button there right away, before the page loads.
        // Tapping the page you are already on just scrolls back to the top (no reload).
        track.addEventListener('click', function (e) {
            var tab = e.target.closest('a.bnav-item');
            if (!tab || e.metaKey || e.ctrlKey || e.shiftKey) return;
            if (norm(tab.href) === norm(location.href)) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            track.querySelectorAll('.bnav-item').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
            movePill(Number(tab.dataset.i));
        });

        // ---------- While the next page loads (every screen size) ----------
        // A progress line under the top bar at once, and a skeleton of a page over the content
        // if it takes more than a moment. Only for menu links, which always open a page
        // (in-page links may download a file or open a dialog instead).
        var skel = document.getElementById('navSkel');
        var NAV_LINKS = 'a.bnav-item, a.bsheet-tile, a.mbrand, #mainSidebar a.nav-link, a[data-skeleton]';
        var goingTimer = null;
        function stopGoing() {
            clearTimeout(goingTimer);
            document.documentElement.classList.remove('bnav-going');
            skel.classList.remove('is-armed');
        }
        document.addEventListener('click', function (e) {
            var a = e.target.closest(NAV_LINKS);
            if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button > 0) return;
            var href = a.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
            if (a.target && a.target !== '_self') return;
            if (a.hasAttribute('download') || a.hasAttribute('data-toggle') || a.origin !== location.origin) return;
            if (norm(a.href) === norm(location.href)) return;

            // Cover just the content area: below the top bar, beside the sidebar.
            var wrap = document.querySelector('.content-wrapper');
            var header = document.querySelector('.main-header');
            if (wrap) {
                var r = wrap.getBoundingClientRect();
                var top = Math.max(r.top, header ? header.getBoundingClientRect().bottom : 0, 0);
                skel.style.top = Math.round(top) + 'px';
                skel.style.left = Math.round(Math.max(r.left, 0)) + 'px';
                skel.style.right = Math.round(Math.max(window.innerWidth - r.right, 0)) + 'px';
                skel.style.bottom = '0px';
                skel.classList.add('is-armed');
            }
            document.documentElement.classList.add('bnav-going');
            // If the page never leaves (the visit was cancelled), put things back.
            clearTimeout(goingTimer);
            goingTimer = setTimeout(stopGoing, 10000);
        });

        // Coming back with the Back button (page restored from memory): show it as it was.
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            stopGoing();
            closeSheet();
            tabEls.forEach(function (t, i) {
                t.classList.toggle('is-active', i === activeIndex);
                t.classList.remove('is-open');
            });
            movePill(activeIndex, true);
        });

        // ---------- "More" sheet ----------
        var sheet = document.getElementById('bsheet');
        var panel = document.getElementById('bsheetPanel');
        var menu = document.getElementById('bsheetMenu');
        if (more.length) {
            menu.innerHTML = '<p class="bsheet-title">Pages</p><div class="bsheet-grid">'
                + more.map(function (it, i) {
                    return '<a class="bsheet-tile' + (it.active ? ' is-active' : '') + '" href="' + esc(it.href) + '" data-tone="' + esc(it.tone) + '" style="--d:' + i + '"'
                        + (it.active ? ' aria-current="page"' : '') + '>'
                        + '<span class="bsheet-tile-ico">' + iconOf(it) + '</span>'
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
            moreBtn.classList.add('is-open');
            movePill(tabs.length);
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
            moreBtn.classList.remove('is-open');
            movePill(activeIndex);
            document.documentElement.style.overflow = '';
            panel.style.transform = '';
            if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
        }
        moreBtn.addEventListener('click', function () {
            sheet.classList.contains('is-open') ? closeSheet() : openSheet();
        });
        sheet.addEventListener('click', function (e) {
            if (e.target.closest('#bsheetTestPush') && window.hrisPush) window.hrisPush.test();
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
