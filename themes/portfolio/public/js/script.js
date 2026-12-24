// Portfolio theme — self-contained assets, not part of the main app.js bundle.
(function () {
    var STORAGE_KEY = 'pf-theme';

    // Light is the default, so dark is the class that has to be added. The
    // stored value is read as-is and anything that is not "dark" leaves the page
    // light, which also means a value written by an older version of this
    // script ("light") still lands on the light default rather than inverting.
    function applyStoredTheme() {
        var stored = null;
        try { stored = localStorage.getItem(STORAGE_KEY); } catch (e) {}

        if (stored === 'dark') {
            document.body.classList.add('pf-dark');
        }
    }

    // Runs a callback on scroll at most once per frame. Several features below
    // all need the scroll position; without this each adds its own listener and
    // the page pays for three rAF-throttled reads per frame instead of one.
    var scrollHandlers = [];
    var scrollQueued = false;

    function onScroll(fn) {
        scrollHandlers.push(fn);
    }

    function flushScroll() {
        scrollQueued = false;
        for (var i = 0; i < scrollHandlers.length; i++) {
            scrollHandlers[i]();
        }
    }

    window.addEventListener('scroll', function () {
        if (scrollQueued) return;
        scrollQueued = true;
        window.requestAnimationFrame(flushScroll);
    }, { passive: true });

    // Marks the nav link whose section is currently in view. The portfolio is a
    // single page, so a link is never "the current URL" the way it would be on
    // a multi-page site — this is what tells you where you are while scrolling.
    // The header's own height is the offset, so a section counts as current
    // once it clears the fixed bar rather than when it first peeks above it.
    function bindSectionSpy() {
        var links = Array.prototype.slice.call(document.querySelectorAll('[data-pf-nav-link]'));
        if (!links.length) return;

        var header = document.querySelector('.pf-header');
        var bySection = {};

        links.forEach(function (link) {
            var id = link.getAttribute('data-pf-nav-link');
            var target = id && document.getElementById(id);
            if (target) bySection[id] = target;
        });

        var ids = Object.keys(bySection);
        if (!ids.length) return;

        function highlight() {
            var offset = (header ? header.offsetHeight : 0) + 24;
            var currentId = ids[0];

            ids.forEach(function (id) {
                if (bySection[id].getBoundingClientRect().top - offset <= 0) currentId = id;
            });

            // At the very bottom no section is "in view" any more (short trailing
            // sections can't reach the top), so pin the last one instead.
            if (window.innerHeight + window.scrollY >= document.body.scrollHeight - 2) {
                currentId = ids[ids.length - 1];
            }

            links.forEach(function (link) {
                link.classList.toggle('is-active', link.getAttribute('data-pf-nav-link') === currentId);
            });
        }

        onScroll(highlight);
        window.addEventListener('resize', highlight, { passive: true });
        highlight();
    }

    // Fades each [data-pf-reveal] block in the first time it enters the viewport.
    //
    // The hidden state lives in CSS, so it has to be undone before anything is
    // observed — hence the .is-reveal-ready class flipped on <body> first. If
    // this script never runs (or IntersectionObserver is missing) that class is
    // never added, nothing is ever hidden, and the page is simply static. A
    // portfolio that renders blank because an animation library 404'd is not a
    // risk worth taking for a fade.
    function bindReveal() {
        var targets = Array.prototype.slice.call(document.querySelectorAll('[data-pf-reveal]'));
        if (!targets.length) return;

        if (!('IntersectionObserver' in window) || prefersReducedMotion()) {
            targets.forEach(function (el) { el.classList.add('is-visible'); });
            return;
        }

        document.body.classList.add('is-reveal-ready');

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var el = entry.target;
                el.classList.add('is-visible');
                observer.unobserve(el);

                // Hand the element back to its own hover transitions once the
                // fade has finished. A timer rather than transitionend: that
                // event fires once per property and from children too, and is
                // never fired at all for an element that is display:none.
                var delay = parseFloat(getComputedStyle(el).transitionDelay) || 0;
                setTimeout(function () { el.classList.add('is-revealed'); }, 950 + delay * 1000);
            });
        }, {
            // Fire a little before the element's top edge reaches the bottom of
            // the viewport, so the motion is already underway by the time the
            // block is properly in view rather than starting on arrival.
            rootMargin: '0px 0px -12% 0px',
            threshold: 0.05,
        });

        targets.forEach(function (el) { observer.observe(el); });
    }

    // The 2px gradient hairline under the header showing how far down the page
    // you are. Driven by a transform rather than a width so it stays on the
    // compositor for the whole scroll.
    function bindScrollProgress() {
        var bar = document.querySelector('[data-pf-scroll-progress]');
        if (!bar) return;

        function update() {
            var scrollable = document.body.scrollHeight - window.innerHeight;
            var ratio = scrollable > 0 ? window.scrollY / scrollable : 0;
            bar.style.transform = 'scaleX(' + Math.min(1, Math.max(0, ratio)) + ')';
        }

        onScroll(update);
        window.addEventListener('resize', update, { passive: true });
        update();
    }

    // Condenses the header once the page has scrolled off the hero, so the bar
    // stops competing with the content it sits above.
    function bindHeaderShrink() {
        var header = document.querySelector('.pf-header');
        if (!header) return;

        function update() {
            header.classList.toggle('is-scrolled', window.scrollY > 24);
        }

        onScroll(update);
        update();
    }

    function bindThemeToggle() {
        var toggle = document.querySelector('[data-pf-theme-toggle]');
        if (!toggle) return;

        toggle.addEventListener('click', function () {
            var isDark = document.body.classList.toggle('pf-dark');
            try { localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light'); } catch (e) {}
        });
    }


    // Numbers in the stat strip count up from zero the first time they scroll into
    // view. Only a leading/trailing-text number is animated ("120+", "98%", "$4k");
    // anything else is left exactly as written. The final text is always the
    // authored one, so a script failure or reduced motion changes nothing.
    function bindCountUp() {
        var els = Array.prototype.slice.call(document.querySelectorAll('.pf-stat .pf-heading'));
        if (!els.length || !('IntersectionObserver' in window) || prefersReducedMotion()) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var el = entry.target;
                observer.unobserve(el);

                var m = el.textContent.trim().match(/^(\D*?)(\d[\d,]*(?:\.\d+)?)(.*)$/);
                if (!m) return;

                var target = parseFloat(m[2].replace(/,/g, ''));
                var decimals = (m[2].split('.')[1] || '').length;
                var start = null;
                var final = el.textContent;

                // The contact form (or its section) and the point beside it the jet aims at.
        // Worked out every frame because the page is still scrolling while it flies.
        function formBox() {
            var el = document.querySelector('#contact form') || document.getElementById('contact');
            return el ? el.getBoundingClientRect() : null;
        }

        function steerToForm(now) {
            var r = formBox();
            if (!r) { mission = null; newTarget(); return; }

            var cx = r.left + r.width / 2;
            var cy = Math.min(Math.max(r.top + Math.min(r.height / 2, 140), 110), window.innerHeight - H - 40);

            if (mission.phase === 'fly') {
                target = { x: Math.min(Math.max(cx, 20), window.innerWidth - W - 20), y: cy - 30 };
                if (Math.hypot(target.x - px, target.y - py) < 80 && r.top < window.innerHeight * 0.85) {
                    mission.phase = 'orbit';
                    mission.until = now + 6500;
                    mission.angle = Math.atan2(py - cy, px - cx);
                    say('Message delivered? Write to me here.', 3600);
                }
            } else {
                mission.angle += 0.022 * (190 / SPEED);
                var rx = Math.min(r.width / 2 - 10, 220), ry = 70;
                target = { x: cx + Math.cos(mission.angle) * rx, y: cy - 20 + Math.sin(mission.angle) * ry };
                if (now > mission.until) { mission = null; newTarget(); }
            }
        }

        function frame(now) {
                    if (start === null) start = now;
                    var t = Math.min(1, (now - start) / 1400);
                    var eased = 1 - Math.pow(1 - t, 3);
                    var value = (target * eased).toFixed(decimals);
                    if (m[2].indexOf(',') !== -1) value = Number(value).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                    el.textContent = t < 1 ? m[1] + value + m[3] : final;
                    if (t < 1) window.requestAnimationFrame(frame);
                }

                window.requestAnimationFrame(frame);
            });
        }, { threshold: 0.6 });

        els.forEach(function (el) { observer.observe(el); });
    }

    // A soft light follows the pointer across a card. Only sets two CSS variables;
    // the glow itself is drawn in polish.css, so there is no layout or transform work.
    function bindCardSpotlight() {
        if (prefersReducedMotion() || !window.matchMedia('(hover: hover)').matches) return;

        document.addEventListener('pointermove', function (e) {
            var card = e.target.closest ? e.target.closest('.pf-card-hover') : null;
            if (!card) return;
            var r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }, { passive: true });
    }

    // A round "back to top" button that appears after the first screen.
    function bindBackToTop() {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pf-to-top';
        btn.setAttribute('aria-label', 'Back to top');
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>';
        document.body.appendChild(btn);

        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        });

        function update() {
            btn.classList.toggle('is-shown', window.scrollY > window.innerHeight * 0.8);
        }

        onScroll(update);
        update();
    }


    // The fighter jet and the target cursor.
    //
    // The jet steers towards random points, banking into each turn (its turn rate is
    // eased, so it flies in smooth arcs), and leaves a contrail; over a section it
    // sometimes says a line about it.
    //
    // On this page the mouse is a target (see .pf-aim in polish.css; links keep the
    // hand). A left click on anything that is not a link, button or field launches a
    // rocket from the bottom of the screen to that point. Click ON the jet and the
    // rocket homes in on it and destroys it: the jet breaks into pieces that fall and
    // stay on the ground, smouldering, until the page is reloaded (nothing is stored).
    // A rocket that explodes within ~90px of the jet, or flies within ~46px of it,
    // takes it down too (blast and proximity fuse).
    // (Revised: the jet is now a link to the contact section, with the hand cursor;
    // only Shift + click shoots it down.)
    //
    // Smoothness: positions are never rounded to whole pixels, motion is driven by
    // elapsed time (not by frame count), and every trail, flame, fireball and spark is
    // drawn on one canvas instead of creating DOM elements. Trails are laid down along
    // the path travelled, so they are continuous at any frame rate.
    //
    // Only on pages that include _plane.blade.php. Under "reduce motion" there are no
    // rockets and the jet stays parked.
    function bindPlane() {
        var plane = document.querySelector('[data-pf-plane]');
        if (!plane) return;

        var turn = plane.querySelector('[data-pf-plane-turn]');
        var bubble = plane.querySelector('[data-pf-plane-bubble]');
        var W = plane.offsetWidth, H = plane.offsetHeight;
        // Two separate switches (site editor → Settings): the jet itself, and the target
        // cursor with its rockets. Without the jet it is simply "already gone".
        var jetOn = plane.getAttribute('data-pf-jet') !== '0';
        var rocketsOn = plane.getAttribute('data-pf-rockets') !== '0';

        var byId = {
            home: ['Afterburner on.', 'Welcome. Scanning the page.'],
            services: ['Need something built? Target locked.', 'Services in sight.'],
            projects: ['Fresh projects, straight from the admin panel.', 'Projects ahead. Moving in.'],
            'case-studies': ['Challenge, solution, result.', 'Mission reports are right here.'],
            experience: ['Plenty of flight hours logged.'],
            technology: ['The full arsenal, in plain sight.'],
            testimonials: ['Clear skies and kind words.'],
            contact: ['Ready for take-off? Say hello.', 'Got an idea? Tell me about it.'],
            writing: ['Notes from the work.']
        };
        var generic = ['Mach speed!', 'Scanning this corner.', 'Beautiful day for a sortie.', 'Next waypoint: somewhere on this page.'];

        var SPEED = 115, TURN = 1.6;            // jet: px/s, max radians/s
        var px = -W, py = 140, heading = 0.1, angVel = 0, target = null;
        var last = null, lastSay = 0, hideTimer = null;
        var destroyed = !jetOn;
        if (!jetOn) plane.style.display = 'none';
        var rockets = [], pieces = [], particles = [];
        var wreckAt = 0;
        var mission = null;                     // null, or { phase: 'approach' | 'land' | 'landed' }

        function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
        function rnd(a, b) { return a + Math.random() * (b - a); }

        function newTarget() {
            var maxX = window.innerWidth - W - 90, maxY = window.innerHeight - H - 20;
            target = { x: 20 + Math.random() * Math.max(40, maxX - 20), y: 96 + Math.random() * Math.max(40, maxY - 96) };
        }

        // ── Effects canvas ───────────────────────────────────────────────
        var canvas = document.createElement('canvas');
        canvas.className = 'pf-fx';
        document.body.appendChild(canvas);
        var ctx = canvas.getContext('2d');
        var cw = 0, ch = 0, dpr = 1, dirty = false;

        function sizeCanvas() {
            dpr = Math.min(2, window.devicePixelRatio || 1);
            cw = window.innerWidth; ch = window.innerHeight;
            canvas.width = Math.round(cw * dpr); canvas.height = Math.round(ch * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        sizeCanvas();

        // kind: 'smoke' | 'fire' | 'spark' | 'flash' | 'trail'
        function emit(kind, x, y, o) {
            if (particles.length > 700) particles.shift();
            particles.push({
                kind: kind, x: x, y: y, vx: o.vx || 0, vy: o.vy || 0, g: o.g || 0, drag: o.drag || 0,
                age: 0, life: o.life, size: o.size, grow: o.grow || 0, a: o.a === undefined ? 1 : o.a,
                rgb: o.rgb
            });
        }

        function trailAlong(x0, y0, x1, y1, step, make) {
            var d = Math.hypot(x1 - x0, y1 - y0);
            var n = Math.max(1, Math.floor(d / step));
            for (var k = 1; k <= n; k++) make(x0 + (x1 - x0) * k / n, y0 + (y1 - y0) * k / n);
        }

        function stepParticles(dt) {
            if (!particles.length) { if (dirty) { ctx.clearRect(0, 0, cw, ch); dirty = false; } return; }
            ctx.clearRect(0, 0, cw, ch);
            dirty = true;
            for (var k = particles.length - 1; k >= 0; k--) {
                var p = particles[k];
                p.age += dt;
                if (p.age >= p.life) { particles.splice(k, 1); continue; }
                var damp = Math.max(0, 1 - p.drag * dt);
                p.vx *= damp; p.vy = p.vy * damp + p.g * dt;
                p.x += p.vx * dt; p.y += p.vy * dt;

                var t = p.age / p.life;
                var r = Math.max(0.1, p.size + p.grow * t);
                var al = p.a * Math.pow(1 - t, p.kind === 'spark' ? 1 : 1.6);
                ctx.globalCompositeOperation = (p.kind === 'fire' || p.kind === 'flash' || p.kind === 'spark') ? 'lighter' : 'source-over';
                var g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, r);
                g.addColorStop(0, 'rgba(' + p.rgb + ',' + al.toFixed(3) + ')');
                g.addColorStop(1, 'rgba(' + p.rgb + ',0)');
                ctx.fillStyle = g;
                ctx.beginPath(); ctx.arc(p.x, p.y, r, 0, 6.2832); ctx.fill();
            }
            ctx.globalCompositeOperation = 'source-over';
        }

        function explosion(x, y, scale) {
            emit('flash', x, y, { life: 0.28, size: 18 * scale, grow: 70 * scale, a: 1, rgb: '255,244,200' });
            for (var k = 0; k < 16 * scale; k++) {
                var a = rnd(0, 6.2832), v = rnd(30, 220) * scale;
                emit('fire', x, y, { vx: Math.cos(a) * v, vy: Math.sin(a) * v, drag: 3.2, life: rnd(0.45, 0.85), size: rnd(7, 13) * scale, grow: rnd(14, 30) * scale, a: 0.85, rgb: pick(['255,190,70', '255,130,40', '240,70,40']) });
            }
            for (var m = 0; m < 22 * scale; m++) {
                var b = rnd(0, 6.2832), w = rnd(120, 420) * scale;
                emit('spark', x, y, { vx: Math.cos(b) * w, vy: Math.sin(b) * w - 40, g: 520, drag: 1.2, life: rnd(0.5, 1.1), size: rnd(2.2, 3.6), a: 1, rgb: '255,205,100' });
            }
            for (var n = 0; n < 9 * scale; n++) {
                var c = rnd(0, 6.2832), q = rnd(10, 60) * scale;
                emit('smoke', x, y, { vx: Math.cos(c) * q, vy: Math.sin(c) * q - 30, drag: 1.4, life: rnd(1.1, 1.9), size: rnd(10, 16) * scale, grow: rnd(26, 46) * scale, a: 0.38, rgb: '70,76,90' });
            }
        }

        // ── Jet ──────────────────────────────────────────────────────────
        function draw() {
            plane.style.transform = 'translate3d(' + px.toFixed(2) + 'px,' + py.toFixed(2) + 'px,0)';
            var deg = heading * 180 / Math.PI;
            var bank = 1 - Math.min(0.28, Math.abs(angVel) * 0.1);   // leans into a turn
            turn.style.transform = 'rotate(' + deg.toFixed(2) + 'deg) scaleY(' + ((Math.abs(deg) > 90 ? -1 : 1) * bank).toFixed(3) + ')';
        }

        function say(text, ms) {
            bubble.textContent = text;
            bubble.style.bottom = py < 120 ? 'auto' : '';
            bubble.style.top = py < 120 ? 'calc(100% + 12px)' : '';
            bubble.classList.add('is-shown');
            clearTimeout(hideTimer);
            hideTimer = setTimeout(function () { bubble.classList.remove('is-shown'); }, ms || 3000);
        }

        function sectionUnder() {
            var cy = py + H / 2, found = null;
            document.querySelectorAll('main section[id]').forEach(function (sec) {
                var r = sec.getBoundingClientRect();
                if (r.top <= cy && r.bottom >= cy) found = sec.id;
            });
            return found;
        }

        function jetCentre() { return { x: px + W / 2, y: py + H / 2 }; }

        function stepJet(now, dt) {
            if (mission) { stepMission(now, dt); return; }

            var ox = px, oy = py;

            var dx = target.x - px, dy = target.y - py;
            if (Math.hypot(dx, dy) < 90) newTarget();

            var want = Math.atan2(target.y - py, target.x - px);
            var diff = Math.atan2(Math.sin(want - heading), Math.cos(want - heading));
            var desired = Math.max(-TURN, Math.min(TURN, diff * 3));
            angVel += (desired - angVel) * Math.min(1, dt * 5);       // eased turn rate: no snapping
            heading += angVel * dt;

            px += Math.cos(heading) * SPEED * dt;
            py += Math.sin(heading) * SPEED * dt;
            px = Math.max(-W, Math.min(window.innerWidth + W, px));
            py = Math.max(60, Math.min(window.innerHeight - H, py));

            draw();

            var dark = document.body.classList.contains('pf-dark');
            var tx = Math.cos(heading + Math.PI) * W * 0.42, ty = Math.sin(heading + Math.PI) * W * 0.42;
            trailAlong(ox + W / 2 + tx, oy + H / 2 + ty, px + W / 2 + tx, py + H / 2 + ty, 6, function (x, y) {
                emit('trail', x, y, { life: 1.5, size: 3.5, grow: 9, a: 0.5, rgb: dark ? '203,213,225' : '255,255,255' });
            });

            if (now - lastSay > 9000 && Math.random() < 0.012) {
                lastSay = now;
                var id = sectionUnder();
                say(pick(byId[id] && Math.random() < 0.7 ? byId[id] : generic));
            }
        }

        // ── Landing on the contact form ─────────────────────────────────
        // A click on the jet sends it, slowly, to the contact form: it flies to a point
        // above the form, then eases down and lands on the form's top edge, facing right,
        // engine off. It stays there, following the form as the page scrolls, for five
        // seconds (or until it is clicked again), then takes off and patrols again.
        function contactEl() { return document.querySelector('#contact form') || document.getElementById('contact'); }

        function startLanding() {
            var el = contactEl();
            if (!el) { return; }
            if (prefersReducedMotion()) { el.scrollIntoView({ block: 'center' }); return; }

            mission = { phase: 'approach' };
            // Scroll so the form sits below the header with room above it for the jet.
            var top = el.getBoundingClientRect().top + window.scrollY - (H + 120);
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            say('Heading to the contact form.', 2400);
        }

        function takeOff() {
            mission = null;
            angVel = 0;
            plane.classList.remove('is-landed', 'is-gear');
            newTarget();
            say('Wheels up!', 2000);
        }

        function stepMission(now, dt) {
            var el = contactEl();
            var r = el ? el.getBoundingClientRect() : null;
            if (!r) { mission = null; plane.classList.remove('is-landed', 'is-gear'); newTarget(); return; }

            var ox = px, oy = py;
            var cx = r.left + r.width / 2 - W / 2;      // left edge that centres the jet over the form
            var landY = r.top - H * 0.975;           // the wheels on the form's top edge

            if (mission.phase === 'approach') {
                var tx = cx, ty = Math.min(Math.max(landY - 70, 96), window.innerHeight - H - 30);
                var want = Math.atan2(ty - py, tx - px);
                var diff = Math.atan2(Math.sin(want - heading), Math.cos(want - heading));
                var desired = Math.max(-TURN, Math.min(TURN, diff * 3));
                angVel += (desired - angVel) * Math.min(1, dt * 5);
                heading += angVel * dt;
                px += Math.cos(heading) * 85 * dt;      // slow and steady
                py += Math.sin(heading) * 85 * dt;
                if (Math.hypot(tx - px, ty - py) < 36 && r.top < window.innerHeight * 0.85) { mission.phase = 'land'; plane.classList.add('is-gear'); }
            } else if (mission.phase === 'land') {
                var k = 1 - Math.exp(-2.1 * dt);       // eases in: slows as it arrives
                px += (cx - px) * k;
                py += (landY - py) * k;
                var dh = Math.atan2(Math.sin(0 - heading), Math.cos(0 - heading));
                heading += dh * Math.min(1, k * 1.6);
                angVel *= 0.8;
                if (Math.hypot(cx - px, landY - py) < 1.2 && Math.abs(heading) < 0.03) {
                    mission.phase = 'landed';
                    mission.landedAt = now;
                    heading = 0; angVel = 0;
                    plane.classList.add('is-landed');
                    say('Touchdown! Write to me here.', 3600);
                }
            } else {
                // Landed: rides along with the form as the page scrolls, then after
                // five seconds takes off by itself and goes back to patrolling.
                px = cx; py = landY; heading = 0; angVel = 0;
                if (now - mission.landedAt > 5000) { draw(); takeOff(); return; }
            }

            draw();

            if (mission.phase !== 'landed') {
                var dark = document.body.classList.contains('pf-dark');
                var tl = Math.cos(heading + Math.PI) * W * 0.42, tv = Math.sin(heading + Math.PI) * W * 0.42;
                trailAlong(ox + W / 2 + tl, oy + H / 2 + tv, px + W / 2 + tl, py + H / 2 + tv, 6, function (x, y) {
                    emit('trail', x, y, { life: 1.5, size: 3.5, grow: 9, a: 0.5, rgb: dark ? '203,213,225' : '255,255,255' });
                });
            }
        }

        // ── Rockets ──────────────────────────────────────────────────────
        function launch(tx, ty, homing) {
            var sx = window.innerWidth / 2 + rnd(-40, 40), sy = window.innerHeight + 30;
            var el = document.createElement('div');
            el.className = 'pf-rocket';
            el.innerHTML = '<svg viewBox="0 0 40 14" width="40" height="14" aria-hidden="true"><path d="M0 7 L-14 3 L-14 11 Z" fill="#fb923c" class="pf-rocket-flame"/><path d="M4 2 L12 2 L12 12 L4 12 L0 14 L0 0 Z" fill="#cbd5e1"/><rect x="6" y="3" width="26" height="8" rx="3" fill="#f1f5f9" stroke="#64748b" stroke-width="1"/><path d="M32 3 Q40 7 32 11 Z" fill="#ef4444"/></svg>';
            // Placed before it is added: an element with no transform sits at the top-left
            // corner of the screen, and its flame showed there as a flash of light.
            var h0 = Math.atan2(ty - sy, tx - sx);
            el.style.transform = 'translate3d(' + sx.toFixed(2) + 'px,' + sy.toFixed(2) + 'px,0) rotate(' + (h0 * 180 / Math.PI).toFixed(2) + 'deg)';
            document.body.appendChild(el);
            rockets.push({ el: el, x: sx, y: sy, tx: tx, ty: ty, homing: homing, life: 0, heading: Math.atan2(ty - sy, tx - sx) });
        }

        function stepRockets(dt) {
            for (var k = rockets.length - 1; k >= 0; k--) {
                var r = rockets[k];
                r.life += dt;

                var gx = r.tx, gy = r.ty;
                if (r.homing && !destroyed) { var c = jetCentre(); gx = c.x; gy = c.y; }

                var want = Math.atan2(gy - r.y, gx - r.x);
                if (r.homing) {
                    var diff = Math.atan2(Math.sin(want - r.heading), Math.cos(want - r.heading));
                    r.heading += Math.max(-5.5 * dt, Math.min(5.5 * dt, diff));
                } else {
                    r.heading = want;
                }

                // Accelerates off the launch pad instead of starting at full speed.
                var speed = Math.min(r.homing ? 640 : 1250, 220 + r.life * 2600);
                var ox = r.x, oy = r.y;
                r.x += Math.cos(r.heading) * speed * dt;
                r.y += Math.sin(r.heading) * speed * dt;
                r.el.style.transform = 'translate3d(' + r.x.toFixed(2) + 'px,' + r.y.toFixed(2) + 'px,0) rotate(' + (r.heading * 180 / Math.PI).toFixed(2) + 'deg)';

                var bx = Math.cos(r.heading) * 16, by = Math.sin(r.heading) * 16;
                trailAlong(ox - bx, oy - by, r.x - bx, r.y - by, 5, function (x, y) {
                    emit('fire', x, y, { vx: rnd(-14, 14), vy: rnd(-14, 14), life: 0.22, size: 4, grow: -1, a: 0.9, rgb: '255,170,70' });
                    emit('smoke', x, y, { vx: rnd(-10, 10), vy: rnd(-24, -6), life: 0.9, size: 3.5, grow: 12, a: 0.34, rgb: '150,158,172' });
                });

                var dist = Math.hypot(gx - r.x, gy - r.y);

                // Proximity fuse: a rocket that flies close past the jet goes off there.
                var fused = false;
                if (!r.homing && !destroyed) {
                    var jc = jetCentre();
                    fused = Math.hypot(jc.x - r.x, jc.y - r.y) < 46;
                }

                if (fused || dist < (r.homing ? 30 : 14) || (r.homing && r.life > 6)) {
                    r.el.remove();
                    rockets.splice(k, 1);
                    if (r.homing && !destroyed) {
                        destroyJet();
                    } else {
                        explosion(r.x, r.y, 0.8);
                        // The blast reaches the jet too: anything within about 90px of it goes down with it.
                        if (!destroyed) {
                            var jc2 = jetCentre();
                            if (Math.hypot(jc2.x - r.x, jc2.y - r.y) < 90) { destroyJet(); }
                        }
                    }
                }
            }
        }

        // ── Wreckage ─────────────────────────────────────────────────────
        // Each piece is a small inline SVG. They tumble, hit the ground at the bottom of
        // the screen, bounce a little, settle, and stay there (and smoulder).
        var SHAPES = [
            { w: 34, h: 13, svg: '<path d="M0 0 L24 0 C30 1 34 4 34 6.5 C34 9 30 12 24 13 L0 13 Z" fill="#6f7f99" stroke="#2f3b50"/><path d="M6 0 L10 6 L5 13" stroke="#2f3b50" fill="none"/>' },
            { w: 36, h: 13, svg: '<rect width="36" height="13" rx="2" fill="#7c8ca6" stroke="#2f3b50"/><circle cx="18" cy="6.5" r="3.8" fill="#00794a"/><circle cx="18" cy="6.5" r="1.9" fill="#d6192f"/>' },
            { w: 30, h: 12, svg: '<path d="M0 1 L30 0 L26 12 L0 11 Z" fill="#3a4558" stroke="#1d2536"/><path d="M4 3 L9 6 L4 9" stroke="#ef6a2a" fill="none" stroke-width="1.4"/>' },
            { w: 38, h: 24, svg: '<path d="M12 0 L38 0 L16 24 L0 24 Z" fill="#7c8ca6" stroke="#2f3b50"/>' },
            { w: 32, h: 20, svg: '<path d="M10 0 L32 0 L12 20 L0 20 Z" fill="#6a7a95" stroke="#2f3b50"/><rect x="26" y="15" width="12" height="2.4" rx="1.2" fill="#e2e8f0" transform="rotate(-35 26 15)"/>' },
            { w: 22, h: 26, svg: '<path d="M8 0 L22 0 L15 26 L0 26 Z" fill="#5d6d87" stroke="#2f3b50"/><path d="M8 7 L12 7" stroke="#00794a" stroke-width="2.4"/>' },
            { w: 24, h: 10, svg: '<path d="M0 10 C2 2 12 0 24 8 L24 10 Z" fill="#0b1b33" stroke="#2f3b50"/><path d="M5 7 C9 3 14 3 18 6" stroke="#7dd3fc" fill="none" opacity=".7"/>' },
            { w: 16, h: 4, svg: '<rect width="16" height="4" rx="2" fill="#e2e8f0" stroke="#2f3b50" stroke-width=".7"/>' }
        ];

        function floorFor(p) { return window.innerHeight - p.r - 3; }

        function breakApart() {
            var c = jetCentre();
            var base = { x: Math.cos(heading) * SPEED * 0.55, y: Math.sin(heading) * SPEED * 0.55 };
            SHAPES.forEach(function (shape, idx) {
                var el = document.createElement('div');
                el.className = 'pf-piece';
                el.style.width = shape.w + 'px'; el.style.height = shape.h + 'px';
                el.innerHTML = '<svg viewBox="0 0 ' + shape.w + ' ' + shape.h + '" width="' + shape.w + '" height="' + shape.h + '" aria-hidden="true">' + shape.svg + '</svg>';
                document.body.appendChild(el);

                var a = rnd(0, 6.2832), v = rnd(110, 380);
                pieces.push({
                    el: el, w: shape.w, h: shape.h, r: Math.max(shape.w, shape.h) * 0.32,
                    x: c.x + rnd(-14, 14), y: c.y + rnd(-6, 6),
                    vx: base.x + Math.cos(a) * v, vy: base.y + Math.sin(a) * v - rnd(80, 260),
                    rot: rnd(0, 360), vr: rnd(-420, 420), settled: false, burn: rnd(2.4, 4.2), big: idx === 1
                });
            });
        }

        function destroyJet() {
            if (destroyed) return;
            destroyed = true;
            mission = null;
            plane.classList.remove('is-landed', 'is-gear');
            var c = jetCentre();
            explosion(c.x, c.y, 1.7);
            breakApart();
            plane.style.display = 'none';
            bubble.classList.remove('is-shown');
            wreckAt = performance.now();
        }

        function stepPieces(dt) {
            var G = 1500;
            pieces.forEach(function (p) {
                if (!p.settled) {
                    p.vy += G * dt;
                    p.x += p.vx * dt; p.y += p.vy * dt; p.rot += p.vr * dt;

                    // Walls: they bounce off the sides of the screen.
                    if (p.x < p.r) { p.x = p.r; p.vx = Math.abs(p.vx) * 0.5; }
                    if (p.x > window.innerWidth - p.r) { p.x = window.innerWidth - p.r; p.vx = -Math.abs(p.vx) * 0.5; }

                    var floor = floorFor(p);
                    if (p.y >= floor) {
                        p.y = floor;
                        if (Math.abs(p.vy) > 70) {
                            p.vy = -p.vy * 0.36; p.vx *= 0.72; p.vr *= 0.6;
                            emit('smoke', p.x, p.y, { vx: rnd(-20, 20), vy: rnd(-40, -10), life: 0.8, size: 6, grow: 18, a: 0.3, rgb: '120,126,140' });
                        } else {
                            p.vy = 0; p.vx *= Math.max(0, 1 - 7 * dt); p.vr *= Math.max(0, 1 - 7 * dt);
                            if (Math.abs(p.vx) < 6 && Math.abs(p.vr) < 8) { p.settled = true; p.vx = p.vy = p.vr = 0; }
                        }
                    }

                    // While still in motion and for a few seconds after, the pieces burn.
                    if (performance.now() - wreckAt < p.burn * 1000) {
                        emit('fire', p.x, p.y, { vx: rnd(-18, 18), vy: rnd(-70, -25), life: rnd(0.3, 0.55), size: rnd(4, 7), grow: rnd(-2, 4), a: 0.75, rgb: pick(['255,170,60', '255,110,40']) });
                    }
                    if (Math.random() < dt * 14) {
                        emit('smoke', p.x, p.y, { vx: rnd(-12, 12), vy: rnd(-60, -25), life: rnd(1.0, 1.7), size: 5, grow: rnd(16, 28), a: 0.3, rgb: '88,94,108' });
                    }
                } else if (p.big && Math.random() < dt * 6) {
                    // The wreck keeps smouldering, quietly, for as long as the page stays open.
                    emit('smoke', p.x, p.y - 4, { vx: rnd(-6, 6), vy: rnd(-46, -24), life: rnd(1.6, 2.6), size: 4, grow: rnd(18, 30), a: 0.24, rgb: '96,102,116' });
                }
                p.el.style.transform = 'translate3d(' + (p.x - p.w / 2).toFixed(2) + 'px,' + (p.y - p.h / 2).toFixed(2) + 'px,0) rotate(' + p.rot.toFixed(1) + 'deg)';
            });
        }

        // ── Main loop ────────────────────────────────────────────────────
        function frame(now) {
            window.requestAnimationFrame(frame);
            if (document.hidden) { last = null; return; }
            var dt = last === null ? 0 : Math.min(0.05, (now - last) / 1000);
            last = now;

            stepRockets(dt);
            if (!destroyed) stepJet(now, dt);
            if (pieces.length) stepPieces(dt);
            stepParticles(dt);
        }

        // What counts as "a link": anything the visitor can use. It keeps the hand cursor
        // and never fires a rocket.
        var INTERACTIVE = 'a, button, input, textarea, select, label, summary, [role="button"], [onclick], [data-edit], [data-edit-list], #cw-site-editor, .pf-to-top';

        document.addEventListener('click', function (e) {
            if (e.button !== 0 || e.defaultPrevented) return;
            if (document.documentElement.classList.contains('cw-editing')) return;

            // The jet is a link: a plain click flies it to the contact form (and lands it
            // there); clicking it again once landed sends it back up. Shift + click shoots
            // it down instead (a homing rocket, below).
            if (!destroyed && !e.shiftKey && e.target.closest && e.target.closest('[data-pf-plane-turn]')) {
                if (mission && mission.phase === 'landed') { takeOff(); }
                else if (!mission) { startLanding(); }
                return;
            }

            if (!rocketsOn) return;
            if (e.target.closest && e.target.closest(INTERACTIVE)) return;

            // Shift + click on (or right beside) the jet = homing rocket.
            var onJet = false;
            if (!destroyed && e.shiftKey) {
                var c = jetCentre();
                onJet = Math.abs(e.clientX - c.x) <= W * 0.62 && Math.abs(e.clientY - c.y) <= Math.max(H * 0.9, 26);
            }
            launch(e.clientX, e.clientY, onJet);
        });

        window.addEventListener('resize', function () {
            sizeCanvas();
            pieces.forEach(function (p) { if (p.settled) p.y = floorFor(p); else p.x = Math.min(p.x, window.innerWidth - p.r); });
        }, { passive: true });

        if (prefersReducedMotion()) {
            canvas.remove();
            px = 24; py = window.innerHeight - H - 24; heading = 0;
            draw();
            return;
        }

        if (rocketsOn) document.body.classList.add('pf-aim');

        px = -W; py = 140 + Math.random() * 200;
        newTarget();
        setTimeout(function () { if (!destroyed) { lastSay = performance.now(); say('Fighter on patrol.', 3000); } }, 2200);
        window.requestAnimationFrame(frame);
    }

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    applyStoredTheme();

    document.addEventListener('DOMContentLoaded', function () {
        bindThemeToggle();
        bindReveal();
        bindSectionSpy();
        bindScrollProgress();
        bindHeaderShrink();
        bindCountUp();
        bindCardSpotlight();
        bindBackToTop();
        bindPlane();
    });
})();
