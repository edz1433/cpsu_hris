{{-- Holiday decorations for the login page: string lights + an animated particle layer.
     Include right after <body> with $season from App\Support\SeasonalTheme::current().
     Renders nothing when no season is active. Seasons and dates live in SeasonalTheme. --}}
@if ($season)
<style>
    .season-fx {
        position: fixed;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 0;
    }
    .season-lights {
        position: fixed;
        top: -6px;
        left: 0;
        right: 0;
        height: 54px;
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: space-around;
        pointer-events: none;
        z-index: 3;
        overflow: hidden;
    }
    .season-lights::before {
        content: "";
        position: absolute;
        left: -5%;
        right: -5%;
        top: -14px;
        height: 34px;
        border-bottom: 2px solid rgba(20, 40, 28, .85);
        border-radius: 0 0 50% 50% / 0 0 100% 100%;
    }
    .season-lights li {
        position: relative;
        list-style: none;
        width: 10px;
        height: 18px;
        margin-top: 18px;
        border-radius: 50%;
        background: var(--bulb);
        box-shadow: 0 4px 18px 3px var(--bulb);
        animation: season-twinkle 1.6s ease-in-out infinite alternate;
    }
    .season-lights li::before {
        content: "";
        position: absolute;
        top: -5px;
        left: 2px;
        width: 6px;
        height: 6px;
        border-radius: 2px;
        background: #2a3a30;
    }
    .season-lights li:nth-child(4n+1) { --bulb: var(--light-1); }
    .season-lights li:nth-child(4n+2) { --bulb: var(--light-2); animation-delay: .4s; }
    .season-lights li:nth-child(4n+3) { --bulb: var(--light-3); animation-delay: .8s; }
    .season-lights li:nth-child(4n+4) { --bulb: var(--light-4); animation-delay: 1.2s; }
    .season-lights li:nth-child(odd)  { margin-top: 22px; }
    @keyframes season-twinkle {
        from { opacity: 1; }
        to   { opacity: .35; box-shadow: 0 2px 6px 0 var(--bulb); }
    }
    .season-greeting {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 14px;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--pill-1), var(--pill-2));
        color: #fff;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: .3px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .25);
    }
    .season-greeting i { color: #ffe27a; }
    .season-love .season-greeting i { color: #ffd1e0; }
    @media (prefers-reduced-motion: reduce) {
        .season-lights li { animation: none; }
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .season-lights::before {
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }
        html[data-theme="dark"] .season-lights li {
            background: var(--bulb);
            box-shadow: 0 4px 18px 3px var(--bulb);
        }
        html[data-theme="dark"] .season-lights li::before {
            background: #2a3a30;
        }
        html[data-theme="dark"] .season-greeting {
            background: linear-gradient(90deg, var(--pill-1), var(--pill-2));
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
        }
        html[data-theme="dark"] .season-greeting i {
            color: #ffe27a;
        }
        html[data-theme="dark"] .season-love .season-greeting i {
            color: #ffd1e0;
        }
    }
    /* @dark-mode:end */
</style>
<style>
    :root {
        --pill-1: {{ $season['pill'][0] }};
        --pill-2: {{ $season['pill'][1] }};
        --glow-1: {{ $season['glow'][0] }};
        --glow-2: {{ $season['glow'][1] }};
        --light-1: {{ $season['lights'][0] }};
        --light-2: {{ $season['lights'][1] }};
        --light-3: {{ $season['lights'][2] }};
        --light-4: {{ $season['lights'][3] }};
    }
</style>

<canvas class="season-fx" id="seasonFx" data-kind="{{ $season['particles'] }}" aria-hidden="true"></canvas>
<ul class="season-lights" aria-hidden="true">
    @for ($i = 0; $i < 28; $i++)
        <li></li>
    @endfor
</ul>

<script>
    (function () {
        const canvas = document.getElementById('seasonFx');
        const ctx = canvas.getContext('2d');
        const kind = canvas.dataset.kind;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const rand = (a, b) => a + Math.random() * (b - a);
        const pick = arr => arr[Math.floor(Math.random() * arr.length)];
        let items = [], bursts = [], w, h, dpr, wind = 0, targetWind = 0, tick = 0;

        /* Each effect: count (per screen area), make(randomY), update(p), draw(p). */
        const effects = {
            snow: {
                density: 9000, max: 180,
                make(randomY) {
                    const depth = Math.random();
                    return {
                        x: rand(0, w), y: randomY ? rand(0, h) : -10,
                        r: .8 + depth * 2.8, speed: .3 + depth * 1.2,
                        sway: rand(0, 6.28), swaySpeed: rand(.005, .02),
                        alpha: .35 + depth * .6, sparkle: Math.random() < .08
                    };
                },
                update(p) {
                    p.sway += p.swaySpeed;
                    p.y += p.speed;
                    p.x += Math.sin(p.sway) * .5 + wind * p.speed;
                    return p.y < h + 10;
                },
                draw(p) {
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fillStyle = p.sparkle ? `rgba(255,220,120,${p.alpha})` : `rgba(255,255,255,${p.alpha})`;
                    ctx.shadowBlur = p.sparkle ? 8 : p.r * 1.5;
                    ctx.shadowColor = p.sparkle ? '#ffd23f' : '#ffffff';
                    ctx.fill();
                }
            },

            hearts: {
                density: 22000, max: 70,
                colors: ['255,79,139', '255,45,85', '255,179,207', '255,255,255'],
                make(randomY) {
                    const depth = Math.random();
                    return {
                        x: rand(0, w), y: randomY ? rand(0, h) : h + 20,
                        s: 5 + depth * 11, speed: .3 + depth * .9,
                        sway: rand(0, 6.28), swaySpeed: rand(.01, .025),
                        rot: rand(-.3, .3), alpha: .35 + depth * .55,
                        color: pick(this.colors)
                    };
                },
                update(p) {
                    p.sway += p.swaySpeed;
                    p.y -= p.speed;                       // hearts float upward
                    p.x += Math.sin(p.sway) * .6 + wind * p.speed;
                    return p.y > -30;
                },
                draw(p) {
                    const s = p.s;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rot + Math.sin(p.sway) * .2);
                    ctx.beginPath();
                    ctx.moveTo(0, s * .35);
                    ctx.bezierCurveTo(-s * 1.1, -s * .35, -s * .45, -s * 1.1, 0, -s * .45);
                    ctx.bezierCurveTo(s * .45, -s * 1.1, s * 1.1, -s * .35, 0, s * .35);
                    ctx.fillStyle = `rgba(${p.color},${p.alpha})`;
                    ctx.shadowBlur = s;
                    ctx.shadowColor = `rgba(${p.color},.8)`;
                    ctx.fill();
                    ctx.restore();
                }
            },

            confetti: {
                density: 12000, max: 140,
                colors: ['#0038a8', '#ce1126', '#fcd116', '#ffffff'],
                make(randomY) {
                    return {
                        x: rand(0, w), y: randomY ? rand(0, h) : -10,
                        wd: rand(5, 10), ht: rand(3, 6), speed: rand(.8, 2),
                        rot: rand(0, 6.28), spin: rand(-.08, .08),
                        flip: rand(0, 6.28), flipSpeed: rand(.03, .09),
                        color: pick(this.colors)
                    };
                },
                update(p) {
                    p.rot += p.spin;
                    p.flip += p.flipSpeed;
                    p.y += p.speed;
                    p.x += Math.sin(p.flip) * .7 + wind * p.speed;
                    return p.y < h + 10;
                },
                draw(p) {
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rot);
                    ctx.scale(1, Math.cos(p.flip));
                    ctx.fillStyle = p.color;
                    ctx.shadowBlur = 0;
                    ctx.fillRect(-p.wd / 2, -p.ht / 2, p.wd, p.ht);
                    ctx.restore();
                }
            },

            /* Falling gold glitter, plus rockets that burst into sparks. */
            fireworks: {
                density: 16000, max: 90,
                colors: ['255,210,63', '255,255,255', '240,165,255', '127,227,255', '255,120,90'],
                make(randomY) {
                    return {
                        x: rand(0, w), y: randomY ? rand(0, h) : -10,
                        r: rand(.6, 1.8), speed: rand(.3, .9),
                        sway: rand(0, 6.28), alpha: rand(.3, .8)
                    };
                },
                update(p) {
                    p.sway += .02;
                    p.y += p.speed;
                    p.x += Math.sin(p.sway) * .3 + wind * p.speed;
                    return p.y < h + 10;
                },
                draw(p) {
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(255,215,110,${p.alpha * (.6 + .4 * Math.sin(p.sway * 4))})`;
                    ctx.shadowBlur = 6;
                    ctx.shadowColor = '#ffd23f';
                    ctx.fill();
                },
                extra() {
                    if (tick % 55 === 0 || Math.random() < .006) {
                        bursts.push({
                            rocket: true, x: rand(w * .1, w * .9), y: h + 10,
                            vy: -rand(7, 10), top: rand(h * .12, h * .45),
                            color: pick(this.colors)
                        });
                    }
                    for (let i = bursts.length - 1; i >= 0; i--) {
                        const b = bursts[i];
                        if (b.rocket) {
                            b.y += b.vy;
                            b.vy *= .985;
                            drawDot(b.x, b.y, 2, `rgba(${b.color},1)`, 10);
                            if (b.y <= b.top) {
                                const n = Math.round(rand(45, 70));
                                for (let k = 0; k < n; k++) {
                                    const a = (k / n) * Math.PI * 2, v = rand(1.5, 4.2);
                                    bursts.push({ x: b.x, y: b.y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, life: 1, color: b.color });
                                }
                                bursts.splice(i, 1);
                            }
                        } else {
                            b.vx *= .97; b.vy = b.vy * .97 + .045;
                            b.x += b.vx; b.y += b.vy;
                            b.life -= .012;
                            if (b.life <= 0) { bursts.splice(i, 1); continue; }
                            drawDot(b.x, b.y, 1.8, `rgba(${b.color},${b.life})`, 8);
                        }
                    }
                }
            },

            /* Bats flapping across the screen, with rising orange embers. */
            bats: {
                density: 14000, max: 90,
                make(randomY) {
                    return {
                        x: rand(0, w), y: randomY ? rand(0, h) : h + 10,
                        r: rand(.8, 2.2), speed: rand(.2, .7),
                        sway: rand(0, 6.28), alpha: rand(.3, .8)
                    };
                },
                update(p) {
                    p.sway += .02;
                    p.y -= p.speed;
                    p.x += Math.sin(p.sway) * .4 + wind * p.speed;
                    return p.y > -10;
                },
                draw(p) {
                    drawDot(p.x, p.y, p.r, `rgba(255,140,30,${p.alpha})`, 8, '#ff7a00');
                },
                extra() {
                    const target = reduceMotion ? 3 : Math.max(5, Math.round(w / 160));
                    while (bursts.length < target) bursts.push(makeBat(bursts.length < target && tick === 0));
                    for (let i = 0; i < bursts.length; i++) {
                        const b = bursts[i];
                        b.flap += b.flapSpeed;
                        b.x += b.vx;
                        b.y = b.baseY + Math.sin(b.flap * .15) * 18;
                        if ((b.vx > 0 && b.x > w + 60) || (b.vx < 0 && b.x < -60)) bursts[i] = makeBat(false);
                        drawBat(b);
                    }
                }
            }
        };

        function drawDot(x, y, r, fill, blur, glow) {
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fillStyle = fill;
            ctx.shadowBlur = blur;
            ctx.shadowColor = glow || fill;
            ctx.fill();
        }

        function makeBat(anywhere) {
            const dir = Math.random() < .5 ? 1 : -1;
            return {
                x: anywhere ? rand(0, w) : (dir > 0 ? -50 : w + 50),
                baseY: rand(h * .08, h * .7),
                vx: dir * rand(.8, 1.8),
                s: rand(10, 22),
                flap: rand(0, 6.28), flapSpeed: rand(.18, .3)
            };
        }

        function drawBat(b) {
            const s = b.s, wing = Math.sin(b.flap) * s * .6;
            ctx.save();
            ctx.translate(b.x, b.y);
            ctx.scale(b.vx > 0 ? 1 : -1, 1);
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.quadraticCurveTo(-s * .5, -wing - s * .2, -s * 1.4, -wing);
            ctx.quadraticCurveTo(-s * 1.0, -wing * .3 + s * .15, -s * .9, s * .2);
            ctx.quadraticCurveTo(-s * .5, s * .05, 0, s * .3);
            ctx.quadraticCurveTo(s * .5, s * .05, s * .9, s * .2);
            ctx.quadraticCurveTo(s * 1.0, -wing * .3 + s * .15, s * 1.4, -wing);
            ctx.quadraticCurveTo(s * .5, -wing - s * .2, 0, 0);
            ctx.fillStyle = '#140a1f';
            ctx.shadowBlur = 12;
            ctx.shadowColor = 'rgba(255,140,30,.55)';
            ctx.fill();
            ctx.beginPath();
            ctx.ellipse(0, s * .1, s * .22, s * .32, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        const fx = effects[kind];
        if (!fx) return;

        function resize() {
            dpr = window.devicePixelRatio || 1;
            w = window.innerWidth;
            h = window.innerHeight;
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const count = Math.min(fx.max, Math.round((w * h) / fx.density));
            items = Array.from({ length: reduceMotion ? Math.round(count / 3) : count }, () => fx.make(true));
            bursts = [];
        }

        function frame(move) {
            ctx.clearRect(0, 0, w, h);
            for (let i = 0; i < items.length; i++) {
                const p = items[i];
                if (move && !fx.update(p)) items[i] = fx.make(false);
                if (p.x > w + 20) p.x = -20;
                if (p.x < -20) p.x = w + 20;
                fx.draw(items[i]);
            }
            if (fx.extra && move) fx.extra();
        }

        function step() {
            wind += (targetWind - wind) * .02;
            frame(true);
            tick++;
            requestAnimationFrame(step);
        }

        // Moving the mouse nudges the particles sideways.
        window.addEventListener('mousemove', e => { targetWind = (e.clientX / w - .5) * 1.6; });
        window.addEventListener('resize', resize);
        resize();
        reduceMotion ? frame(false) : requestAnimationFrame(step);
    })();
</script>
@endif
