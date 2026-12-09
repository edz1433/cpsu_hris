/*
 * CPSU HRIS - theme switch (hanging light bulb with a pull cord).
 *
 * Bulb ON = light theme (the default), bulb OFF = dark theme.
 * The saved choice lives in localStorage('hris-theme'); partials/theme-head
 * applies it before the page paints. This file adds the interaction:
 *   - drag the cord down past the threshold, click/tap it, or press
 *     Enter/Space on it: one gesture switches the theme once
 *   - the cord springs back and sways, then the idle swing continues
 *   - a "Pull me!" bubble appears now and then (less often after first use)
 * Also keeps Chart.js charts, other tabs and printing in step with the theme.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'hris-theme';
    var USED_KEY = 'hris-theme-pulled';
    var root = document.documentElement;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');

    function storageGet(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }
    function storageSet(key, value) {
        try { localStorage.setItem(key, value); } catch (e) {}
    }
    function prefersReducedMotion() {
        return !!(reduceMotion && reduceMotion.matches);
    }

    /* ------------------------------------------------------------ theme */

    function currentTheme() {
        return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    var switchTimer = null;
    function applyTheme(theme, opts) {
        opts = opts || {};
        if (theme !== 'dark') { theme = 'light'; }
        function commit() {
            root.setAttribute('data-theme', theme);
            syncSwitches();
            updateCharts();
        }
        if (opts.save !== false) { storageSet(STORAGE_KEY, theme); }
        if (opts.instant || prefersReducedMotion()) {
            commit();
        } else if (document.startViewTransition) {
            // One GPU cross-fade of the whole page instead of animating every element
            root.classList.add('theme-vt');
            try {
                var vt = document.startViewTransition(commit);
                vt.finished.then(endVt, endVt);
            } catch (e) {
                commit();
                endVt();
            }
        } else {
            root.classList.add('theme-switching');
            clearTimeout(switchTimer);
            switchTimer = setTimeout(function () { root.classList.remove('theme-switching'); }, 450);
            commit();
        }
        try {
            window.dispatchEvent(new CustomEvent('hris:themechange', { detail: { theme: theme } }));
        } catch (e) {}
    }

    function endVt() { root.classList.remove('theme-vt'); }

    function toggleTheme() {
        var next = currentTheme() === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        if (next === 'light') { flicker(); }
        storageSet(USED_KEY, '1');
        bubbles.forEach(function (b) { b.used(); });
    }

    var toggles = [];
    function syncSwitches() {
        var dark = currentTheme() === 'dark';
        toggles.forEach(function (t) {
            t.cord.setAttribute('aria-checked', dark ? 'true' : 'false');
            t.cord.setAttribute('title', dark ? 'Pull the cord to switch to light mode' : 'Pull the cord to switch to dark mode');
        });
    }

    function flicker() {
        if (prefersReducedMotion()) { return; }
        toggles.forEach(function (t) {
            t.el.classList.remove('is-flicker');
            void t.el.getBoundingClientRect(); // restart the animation
            t.el.classList.add('is-flicker');
            setTimeout(function () { t.el.classList.remove('is-flicker'); }, 450);
        });
    }

    /* Other open tabs follow the change */
    window.addEventListener('storage', function (e) {
        if (e.key === STORAGE_KEY && (e.newValue === 'dark' || e.newValue === 'light') && e.newValue !== currentTheme()) {
            applyTheme(e.newValue, { save: false });
        }
    });

    /* Printing always uses the light theme */
    var printTheme = null;
    window.addEventListener('beforeprint', function () {
        if (currentTheme() === 'dark') {
            printTheme = 'dark';
            root.setAttribute('data-theme', 'light');
        }
    });
    window.addEventListener('afterprint', function () {
        if (printTheme) {
            root.setAttribute('data-theme', printTheme);
            printTheme = null;
        }
    });

    /* ----------------------------------------------------------- charts */

    // Chart.js v2 (AdminLTE plugin) and v3/v4 (CDN): text and grid colours.
    var CHART_DARK = { text: '#b6c3bc', grid: 'rgba(255, 255, 255, 0.08)', surface: '#18221d' };
    var chartLight = null;

    function chartInstances() {
        var C = window.Chart;
        if (!C || !C.instances) { return []; }
        var list = [];
        Object.keys(C.instances).forEach(function (k) { if (C.instances[k]) { list.push(C.instances[k]); } });
        return list;
    }

    function isWhite(c) {
        return typeof c === 'string' && /^(#fff(f)?|#ffffff(ff)?|white|rgba?\(\s*255\s*,\s*255\s*,\s*255)/i.test(c.trim());
    }

    function updateCharts() {
        var C = window.Chart;
        if (!C || !C.defaults) { return; }
        var dark = currentTheme() === 'dark';
        var v2 = !!C.defaults.global;

        if (!chartLight) {
            chartLight = v2
                ? { text: C.defaults.global.defaultFontColor, grid: C.defaults.scale && C.defaults.scale.gridLines ? C.defaults.scale.gridLines.color : 'rgba(0, 0, 0, 0.1)' }
                : { text: C.defaults.color, grid: C.defaults.borderColor };
        }
        var text = dark ? CHART_DARK.text : chartLight.text;
        var grid = dark ? CHART_DARK.grid : chartLight.grid;

        if (v2) {
            C.defaults.global.defaultFontColor = text;
            if (C.defaults.scale && C.defaults.scale.gridLines) { C.defaults.scale.gridLines.color = grid; }
        } else {
            C.defaults.color = text;
            C.defaults.borderColor = grid;
        }

        chartInstances().forEach(function (chart) {
            var o = chart.options || {};
            try {
                if (v2) {
                    ['xAxes', 'yAxes'].forEach(function (axis) {
                        (o.scales && o.scales[axis] || []).forEach(function (s) {
                            if (s.ticks) { s.ticks.fontColor = text; }
                            if (s.gridLines) { s.gridLines.color = grid; s.gridLines.zeroLineColor = grid; }
                            if (s.scaleLabel) { s.scaleLabel.fontColor = text; }
                        });
                    });
                    if (o.legend && o.legend.labels) { o.legend.labels.fontColor = text; }
                    if (o.title) { o.title.fontColor = text; }
                } else {
                    Object.keys(o.scales || {}).forEach(function (k) {
                        var s = o.scales[k];
                        if (s.ticks) { s.ticks.color = text; }
                        if (s.grid) { s.grid.color = grid; }
                        if (s.title) { s.title.color = text; }
                    });
                    if (o.plugins && o.plugins.legend && o.plugins.legend.labels) { o.plugins.legend.labels.color = text; }
                    if (o.plugins && o.plugins.title) { o.plugins.title.color = text; }
                }
                // White segment / bar borders read as outlines on a dark card
                (chart.data && chart.data.datasets || []).forEach(function (ds) {
                    if (ds._hrisBorder === undefined) { ds._hrisBorder = ds.borderColor; }
                    var orig = ds._hrisBorder;
                    if (isWhite(orig)) {
                        ds.borderColor = dark ? CHART_DARK.surface : orig;
                    } else if (Array.isArray(orig) && orig.some(isWhite)) {
                        ds.borderColor = orig.map(function (c) { return dark && isWhite(c) ? CHART_DARK.surface : c; });
                    }
                });
                chart.update(v2 ? 0 : 'none');
            } catch (e) {}
        });
    }

    /* ---------------------------------------------------- pull-cord switch */

    var THRESHOLD = 18;   // px of pull that switches the theme
    var MAX_PULL = 34;    // px, with a rubbery feel past the threshold
    var TAP_SLOP = 4;     // px: less movement than this is a tap

    function Toggle(el) {
        this.el = el;
        this.cord = el.querySelector('.tt-cord');
        this.bulb = el.querySelector('.tt-bulb');
        this.spring = el.querySelector('.tt-spring');
        this.string = el.querySelector('.tt-string');
        this.knob = el.querySelector('.tt-knob');
        this.bubbleEl = el.querySelector('.tt-bubble');
        this.state = { y: 0, vy: 0, a: 0, va: 0, b: 0, vb: 0 };
        this.raf = 0;
        this.moveRaf = 0;
        this.drag = null;
        this.bind();
    }

    Toggle.prototype.render = function () {
        var s = this.state;
        var y = Math.max(-4, s.y);
        // the string stretches slightly; the knob follows the pull
        this.string.setAttribute('y2', (34 + y).toFixed(2));
        this.knob.setAttribute('transform', 'translate(11 ' + (38 + y).toFixed(2) + ')');
        this.spring.style.transform = 'rotate(' + s.a.toFixed(2) + 'deg)';
        this.bulb.style.transform = 'translateY(' + (Math.max(0, y) * 0.06).toFixed(2) + 'px) rotate(' + s.b.toFixed(2) + 'deg)';
    };

    Toggle.prototype.reset = function () {
        this.state = { y: 0, vy: 0, a: 0, va: 0, b: 0, vb: 0 };
        this.string.setAttribute('y2', '34');
        this.knob.setAttribute('transform', 'translate(11 38)');
        this.spring.style.transform = '';
        this.bulb.style.transform = '';
    };

    /* Damped spring back to rest, then the idle swing resumes from where it paused. */
    Toggle.prototype.release = function () {
        var self = this;
        var s = this.state;
        cancelAnimationFrame(this.raf);
        this.el.classList.remove('is-pulling');
        if (prefersReducedMotion()) {
            this.reset();
            this.el.classList.remove('is-settling');
            return;
        }
        this.el.classList.add('is-settling');
        // the snap back gives the cord and bulb a little sideways kick
        s.va += (s.a >= 0 ? -1 : 1) * Math.min(40, 10 + s.y * 1.2);
        s.vb += (s.a >= 0 ? 1 : -1) * Math.min(14, 3 + s.y * 0.35);
        var last = performance.now();
        function step(now) {
            var dt = Math.min(0.032, (now - last) / 1000);
            last = now;
            // pull: stiff, nearly critically damped; sway: softer, underdamped
            s.vy += (-320 * s.y - 22 * s.vy) * dt; s.y += s.vy * dt;
            s.va += (-90 * s.a - 5.5 * s.va) * dt;  s.a += s.va * dt;
            s.vb += (-70 * s.b - 4.5 * s.vb) * dt;  s.b += s.vb * dt;
            self.render();
            var resting = Math.abs(s.y) < 0.15 && Math.abs(s.vy) < 1 && Math.abs(s.a) < 0.15 && Math.abs(s.va) < 1 && Math.abs(s.b) < 0.1 && Math.abs(s.vb) < 1;
            if (resting) {
                self.reset();
                self.el.classList.remove('is-settling');
                return;
            }
            self.raf = requestAnimationFrame(step);
        }
        this.raf = requestAnimationFrame(step);
    };

    /* A click, tap, bubble click or key press: pull down, switch, let go. */
    Toggle.prototype.autoPull = function () {
        var self = this;
        if (this.drag || this.autoPulling) { return; }
        cancelAnimationFrame(this.raf);
        this.el.classList.add('is-pulling');
        hideBubbles();
        if (prefersReducedMotion()) {
            toggleTheme();
            this.release();
            return;
        }
        this.autoPulling = true;
        var start = performance.now();
        var from = this.state.y;
        var to = THRESHOLD + 6;
        function step(now) {
            var t = Math.min(1, (now - start) / 140);
            var e = 1 - Math.pow(1 - t, 3);
            self.state.y = from + (to - from) * e;
            self.state.vy = 0;
            self.render();
            if (t < 1) {
                self.raf = requestAnimationFrame(step);
            } else {
                self.autoPulling = false;
                self.release();
                toggleTheme();
            }
        }
        this.raf = requestAnimationFrame(step);
    };

    Toggle.prototype.bind = function () {
        var self = this;
        var cord = this.cord;

        cord.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 || self.autoPulling) { return; }
            e.preventDefault();
            cancelAnimationFrame(self.raf);
            try { cord.setPointerCapture(e.pointerId); } catch (err) {}
            self.drag = {
                id: e.pointerId, x: e.clientX, y: e.clientY,
                y0: Math.max(0, self.state.y), moved: 0, switched: false
            };
            self.el.classList.remove('is-settling');
            self.el.classList.add('is-pulling');
            hideBubbles();
        });

        cord.addEventListener('pointermove', function (e) {
            var d = self.drag;
            if (!d || e.pointerId !== d.id) { return; }
            var dx = e.clientX - d.x;
            var dy = e.clientY - d.y;
            d.moved = Math.max(d.moved, Math.abs(dx), Math.abs(dy));
            var pull = Math.max(0, d.y0 + dy);
            if (pull > THRESHOLD + 8) { pull = THRESHOLD + 8 + (pull - THRESHOLD - 8) * 0.35; }
            self.state.y = Math.min(MAX_PULL, pull);
            self.state.a = Math.max(-16, Math.min(16, -dx * 0.5));
            self.state.b = self.state.a * 0.12;
            if (!d.switched && self.state.y >= THRESHOLD) {
                d.switched = true; // one gesture, one switch (applied on release)
                self.el.classList.add('is-armed');
            }
            if (!self.moveRaf) {
                self.moveRaf = requestAnimationFrame(function () {
                    self.moveRaf = 0;
                    if (self.drag) { self.render(); }
                });
            }
        });

        function end(e) {
            var d = self.drag;
            if (!d || e.pointerId !== d.id) { return; }
            self.drag = null;
            cancelAnimationFrame(self.moveRaf);
            self.moveRaf = 0;
            self.el.classList.remove('is-armed');
            try { cord.releasePointerCapture(e.pointerId); } catch (err) {}
            if (e.type === 'pointerup' && !d.switched && d.moved < TAP_SLOP) {
                self.autoPull(); // a plain click or tap
                return;
            }
            // the cord springs back; if it was pulled past the threshold, the theme switches now
            self.release();
            if (d.switched && e.type !== 'pointercancel') { toggleTheme(); }
        }
        cord.addEventListener('pointerup', end);
        cord.addEventListener('pointercancel', end);
        cord.addEventListener('lostpointercapture', function (e) { if (self.drag) { end(e); } });

        // Keyboard (Enter / Space) arrives as a click with detail 0;
        // pointer clicks are already handled above.
        cord.addEventListener('click', function (e) {
            e.preventDefault();
            if (e.detail === 0) { self.autoPull(); }
        });

        if (this.bubbleEl) {
            this.bubbleEl.addEventListener('click', function (e) {
                e.preventDefault();
                self.autoPull();
            });
        }
    };

    /* ------------------------------------------------------ "Pull me!" */

    function Bubble(toggle) {
        this.t = toggle;
        this.timer = 0;
        this.hover = false;
        this.isUsed = storageGet(USED_KEY) === '1';
        var self = this;
        var el = toggle.el;
        el.addEventListener('pointerenter', function (e) {
            if (e.pointerType === 'touch') { return; }
            self.hover = true; self.show(false);
        });
        el.addEventListener('pointerleave', function () { self.hover = false; self.hide(); self.schedule(); });
        toggle.cord.addEventListener('focus', function () {
            if (!toggle.drag && toggle.cord.matches(':focus-visible')) { self.show(false); }
        });
        toggle.cord.addEventListener('blur', function () { if (!self.hover) { self.hide(); self.schedule(); } });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) { clearTimeout(self.timer); self.hide(); } else { self.schedule(); }
        });
        this.schedule(2500);
    }
    Bubble.prototype.show = function (auto) {
        if (this.t.el.classList.contains('is-pulling')) { return; }
        clearTimeout(this.timer);
        this.t.el.classList.add('is-bubble');
        if (auto) {
            var self = this;
            this.timer = setTimeout(function () { self.hide(); self.schedule(); }, 2000);
        }
    };
    Bubble.prototype.hide = function () {
        this.t.el.classList.remove('is-bubble');
    };
    Bubble.prototype.schedule = function (delay) {
        var self = this;
        clearTimeout(this.timer);
        if (prefersReducedMotion() || document.hidden) { return; } // no recurring prompt
        if (delay === undefined) {
            // 6-8 s between prompts at first; after the first pull, every 45-60 s
            delay = this.isUsed ? 45000 + Math.random() * 15000 : 6000 + Math.random() * 2000;
        }
        this.timer = setTimeout(function () {
            if (self.hover || self.t.drag) { self.schedule(); return; }
            self.show(true);
        }, delay);
    };
    Bubble.prototype.used = function () {
        this.isUsed = true;
        this.hide();
        if (!this.hover) { this.schedule(); }
    };

    var bubbles = [];
    function hideBubbles() {
        bubbles.forEach(function (b) { b.hide(); });
    }

    /* ------------------------------------------------------------- init */

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-theme-toggle]'), function (el) {
            if (el._hrisToggle) { return; }
            var t = new Toggle(el);
            el._hrisToggle = t;
            toggles.push(t);
            bubbles.push(new Bubble(t));
        });
        syncSwitches();
        if (currentTheme() === 'dark') {
            // charts created by other scripts on load
            updateCharts();
            window.addEventListener('load', function () { setTimeout(updateCharts, 0); });
        }
        if (reduceMotion && reduceMotion.addEventListener) {
            reduceMotion.addEventListener('change', function () {
                bubbles.forEach(function (b) { b.hide(); b.schedule(); });
            });
        }
    }

    window.HrisTheme = {
        get: currentTheme,
        set: function (theme) { applyTheme(theme); },
        toggle: toggleTheme
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
