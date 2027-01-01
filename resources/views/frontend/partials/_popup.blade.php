{{--
    The site popup (Theme Settings → Popup, App\Support\Popup). Included from
    _chat-widget, so every theme has it. A page that must not show it passes
    `withoutPopup` to that include.

    Plain JavaScript: most storefront pages load neither Livewire nor Alpine. It is
    opened by a trigger and never during load, so it is not the page's largest paint.
--}}
@if ($card = ($withoutPopup ?? false) ? null : \App\Support\Popup::forRequest(request()))
    @include('frontend.partials._popup-card', ['card' => $card, 'preview' => false])
    <script>
    (function () {
        var box = document.querySelector('[data-popup]');
        if (!box) return;

        var o = JSON.parse(box.getAttribute('data-popup'));
        var KEY = 'site_popup', root = document.documentElement;
        var modal = o.layout === 'modal', shown = false, lastFocus = null, ticker = null, bodyOverflow = '';

        // Private windows can refuse storage: then the popup simply shows again.
        function read(store) { try { return JSON.parse(window[store].getItem(KEY)) || {}; } catch (e) { return {}; } }
        function write(store, value) { try { window[store].setItem(KEY, JSON.stringify(value)); } catch (e) {} }

        function allowed() {
            if (o.preview) return true;

            var phone = window.matchMedia('(max-width: 767px)').matches;
            if ((o.device === 'mobile' && !phone) || (o.device === 'desktop' && phone)) return false;

            var seen = read('localStorage');
            if (seen.id === o.id) {
                if (seen.done || o.frequency === 'once') return false;
                if (o.frequency === 'days' && Date.now() - seen.at < o.days * 864e5) return false;
            }

            return !(o.frequency === 'session' && read('sessionStorage').id === o.id);
        }

        // done = took the offer, which ends it for good whatever the frequency is.
        function remember(done) {
            if (o.preview) return;
            var before = read('localStorage');
            write('localStorage', { id: o.id, at: Date.now(), done: done || (before.id === o.id && !!before.done) });
            write('sessionStorage', { id: o.id });
        }

        function lift() { root.style.setProperty('--cwp-h', box.offsetHeight + 'px'); }

        function open() {
            if (shown) return;
            if (modal && document.querySelector('[aria-modal="true"]:not([data-popup])')) {
                var other = document.querySelector('[aria-modal="true"]:not([data-popup])');
                // Somebody is in the middle of another dialog: wait for it to close.
                if (other.getClientRects().length) return void setTimeout(open, 2000);
            }
            shown = true;
            box.hidden = false;
            box.classList.add('cwp--in');

            if (modal) {
                lastFocus = document.activeElement;
                bodyOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                box.querySelector('[data-popup-close]').focus({ preventScroll: true });
            }
            if (o.layout === 'bar') { root.classList.add('cwp-lift'); lift(); window.addEventListener('resize', lift); }
        }

        function close(done) {
            if (box.hidden) return;
            remember(done);
            box.hidden = true;
            clearInterval(ticker);
            root.classList.remove('cwp-lift');
            window.removeEventListener('resize', lift);
            if (modal) {
                document.body.style.overflow = bodyOverflow;
                if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
            }
        }

        box.addEventListener('click', function (e) {
            if ((modal && e.target === box) || e.target.closest('[data-popup-close]')) return close(false);

            var code = box.querySelector('[data-popup-code]');
            if (e.target.closest('[data-popup-code]')) copy(code);
            if (e.target.closest('[data-popup-go]')) {
                if (code && !code.hidden) copy(code);
                close(true);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (box.hidden) return;
            if (e.key === 'Escape' && (modal || box.contains(document.activeElement))) return close(false);
            if (e.key !== 'Tab' || !modal) return;

            var stops = Array.prototype.filter.call(box.querySelectorAll('a[href],button,input:not([type=hidden])'), function (el) { return el.getClientRects().length; });
            var first = stops[0], last = stops[stops.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });

        function copy(button) {
            var label = button.querySelector('span'), text = button.getAttribute('data-popup-code');
            function ok() { label.textContent = label.getAttribute('data-copied'); }
            function old() {
                var t = document.createElement('textarea');
                t.value = text; t.style.cssText = 'position:fixed;opacity:0';
                box.appendChild(t); t.select();
                try { if (document.execCommand('copy')) ok(); } catch (e) {}
                t.remove();
            }
            // navigator.clipboard is missing on plain http.
            if (navigator.clipboard) navigator.clipboard.writeText(text).then(ok, old); else old();
        }

        var form = box.querySelector('[data-popup-form]');
        if (form) form.addEventListener('submit', function (e) {
            e.preventDefault();
            var message = box.querySelector('[data-popup-message]'), submit = form.querySelector('button');
            function say(text) { message.textContent = text; message.hidden = false; }

            submit.disabled = true;
            fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok, status: r.status, data: data }; }); })
                .then(function (r) {
                    submit.disabled = false;
                    if (!r.ok) return say(r.status === 422 ? r.data.message : r.status === 429 ? @json(__('Too many attempts. Please try again later.')) : @json(__('Something went wrong. Please refresh the page and try again.')));

                    form.hidden = true;
                    say(r.data.message);
                    remember(true);
                    if (r.data.code) {
                        var code = box.querySelector('[data-popup-code]');
                        code.setAttribute('data-popup-code', r.data.code);
                        code.querySelector('b').textContent = r.data.code;
                        code.hidden = false;
                        code.focus();
                    }
                })
                .catch(function () { submit.disabled = false; say(@json(__('Something went wrong. Please refresh the page and try again.'))); });
        });

        var clock = box.querySelector('[data-popup-countdown]');
        function tick() {
            var left = Math.floor((new Date(clock.getAttribute('data-popup-countdown')) - Date.now()) / 1000);
            if (left <= 0) { clearInterval(ticker); shown = true; return close(false); }
            var parts = { d: Math.floor(left / 86400), h: Math.floor(left / 3600) % 24, m: Math.floor(left / 60) % 60, s: left % 60 };
            for (var unit in parts) clock.querySelector('[data-unit="' + unit + '"]').textContent = ('0' + parts[unit]).slice(-Math.max(2, String(parts[unit]).length));
        }

        if (!allowed()) return;
        if (clock) { tick(); ticker = setInterval(tick, 1000); }

        if (o.preview) return void setTimeout(open, 300);

        if (o.trigger === 'scroll') {
            var onScroll = function () {
                var room = root.scrollHeight - window.innerHeight;
                // A page too short to scroll has been read already.
                if (room > 0 && window.scrollY / room * 100 < o.scroll) return;
                window.removeEventListener('scroll', onScroll);
                open();
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            if (root.scrollHeight <= window.innerHeight) setTimeout(open, 5000);
        } else if (o.trigger === 'exit') {
            // A finger has no "about to leave" movement, so touch screens get it after 30 seconds.
            if (window.matchMedia('(hover: none)').matches) setTimeout(open, 30000);
            else document.addEventListener('mouseout', function leave(e) {
                if (e.relatedTarget || e.clientY > 0) return;
                document.removeEventListener('mouseout', leave);
                open();
            });
        } else {
            setTimeout(open, o.delay * 1000);
        }
    })();
    </script>
@endif
