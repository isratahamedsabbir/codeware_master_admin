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
    });
})();
