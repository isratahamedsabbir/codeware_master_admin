{{--
    The on-site editor: a bar pinned to the storefront while an admin is in an
    editing session (App\Support\SiteEditor, injected by InjectSiteEditor), and a
    View / Edit switch. Inline styles and one
    nonce'd script, because the storefront's own CSS bundle knows nothing of it.
--}}
<div id="cw-site-editor" style="position:fixed;z-index:2147483000;right:16px;bottom:16px;font:600 13px/1.2 system-ui,sans-serif">
    <div id="cw-se-bar" class="cw-se-bar">
        <span id="cw-se-grip" class="cw-se-grip" title="Drag to move the toolbar">
            <svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor"><circle cx="2" cy="3" r="1.4"/><circle cx="8" cy="3" r="1.4"/><circle cx="2" cy="8" r="1.4"/><circle cx="8" cy="8" r="1.4"/><circle cx="2" cy="13" r="1.4"/><circle cx="8" cy="13" r="1.4"/></svg>
        </span>
        <div class="cw-se-seg">
            <button type="button" id="cw-se-view" class="cw-se-seg-btn" title="Preview the site as visitors see it">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>View
            </button>
            <button type="button" id="cw-se-edit" class="cw-se-seg-btn" title="Click content on the page to edit it">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>Edit
            </button>
        </div>
        @if (count($languages ?? []) > 1)
            @php($currentLanguage = collect($languages)->firstWhere('code', $locale) ?? $languages[0])
            <div id="cw-se-langs" class="cw-se-lang">
                <button type="button" id="cw-se-langbtn" class="cw-se-tool" title="Language you are editing" aria-haspopup="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/></svg>
                    <span>{{ $currentLanguage['label'] }}</span>
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="cw-se-langmenu" class="cw-se-menu" hidden>
                    @foreach ($languages as $language)
                        <button type="button" data-lang="{{ $language['code'] }}" class="cw-se-item{{ $language['code'] === $locale ? ' on' : '' }}">
                            <b>{{ $language['label'] }}</b><span>{{ $language['name'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
        @if (! empty($colors) || ! empty($font) || ! empty($toggles))
            <i class="cw-se-div"></i>
        @endif
        @if (! empty($colors))
            <button type="button" id="cw-se-colors" class="cw-se-tool cw-se-ico" title="Colours">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22a10 10 0 1 1 10-10c0 3-2 4-4.5 4H15a2 2 0 0 0-1.5 3.3c.6.8.3 2.7-1.5 2.7z"/><circle cx="7.5" cy="11" r="1" fill="currentColor"/><circle cx="12" cy="7" r="1" fill="currentColor"/><circle cx="16.5" cy="11" r="1" fill="currentColor"/></svg>
            </button>
        @endif
        @if (! empty($font))
            <button type="button" id="cw-se-font" class="cw-se-tool cw-se-ico" title="Typeface" style="font:700 15px Georgia,serif">Aa</button>
        @endif
        @if (! empty($toggles))
            <div id="cw-se-settings" class="cw-se-lang">
                <button type="button" id="cw-se-settingsbtn" class="cw-se-tool cw-se-ico" title="Settings" aria-haspopup="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </button>
                <div id="cw-se-settingsmenu" class="cw-se-menu cw-se-settings-menu" hidden>
                    <div class="cw-se-menu-title">Settings</div>
                    @foreach ($toggles as $toggle)
                        <button type="button" class="cw-se-item cw-se-switch-row" data-cw-toggle="{{ $toggle['name'] }}" data-on="{{ $toggle['on'] ? '1' : '0' }}" role="switch" aria-checked="{{ $toggle['on'] ? 'true' : 'false' }}">
                            <span class="cw-se-switch-text"><b>{{ $toggle['label'] }}</b>@if ($toggle['hint'])<span>{{ $toggle['hint'] }}</span>@endif</span>
                            <i class="cw-se-switch{{ $toggle['on'] ? ' on' : '' }}"><i></i></i>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
        <i class="cw-se-div"></i>
        <a href="{{ $adminUrl }}" class="cw-se-tool cw-se-ico" title="Back to the admin panel">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12 12 3l9 9"/><path d="M5 10v10h14V10"/></svg>
        </a>
        <a href="{{ $exitUrl }}" class="cw-se-tool cw-se-ico cw-se-exit" title="Leave editing mode">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </a>
    </div>
</div>

<div id="cw-se-toast" hidden style="position:fixed;z-index:2147483002;left:50%;bottom:24px;transform:translateX(-50%);background:#18181b;color:#fff;border-radius:8px;padding:9px 16px;font:600 13px system-ui,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.35)"></div>

<script @if (! empty($cspNonce)) nonce="{{ $cspNonce }}" @endif>
    (function () {
        var toast = document.getElementById('cw-se-toast');
        // ── Toolbar look, drag and language menu ──────────────────────────
        var barCss = document.createElement('style');
        barCss.textContent =
            '#cw-site-editor *{box-sizing:border-box}' +
            '.cw-se-bar{display:flex;align-items:center;gap:4px;background:rgba(24,24,27,.94);backdrop-filter:blur(8px);color:#fff;border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:5px;box-shadow:0 10px 30px rgba(0,0,0,.35)}' +
            '.cw-se-grip{display:flex;align-items:center;padding:6px 5px;color:#71717a;cursor:grab;touch-action:none}' +
            '.cw-se-grip:hover{color:#d4d4d8}.cw-se-bar.drag .cw-se-grip{cursor:grabbing}' +
            '.cw-se-seg{display:flex;background:#27272a;border-radius:10px;padding:2px}' +
            '.cw-se-seg-btn{all:unset;cursor:pointer;display:flex;align-items:center;gap:6px;border-radius:8px;padding:6px 11px;color:#a1a1aa;transition:background .15s,color .15s}' +
            '.cw-se-seg-btn:hover{color:#fff}.cw-se-seg-btn.on{background:#4f46e5;color:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3)}' +
            '.cw-se-tool{all:unset;cursor:pointer;display:flex;align-items:center;gap:6px;border-radius:9px;padding:7px 9px;color:#d4d4d8;transition:background .15s,color .15s}' +
            '.cw-se-tool:hover{background:#3f3f46;color:#fff}.cw-se-ico{justify-content:center;min-width:32px;padding:7px}' +
            '.cw-se-exit:hover{background:#7f1d1d}' +
            '.cw-se-div{width:1px;height:20px;background:#3f3f46;margin:0 3px}' +
            '.cw-se-lang{position:relative}' +
            '.cw-se-menu{position:absolute;right:0;min-width:190px;max-height:300px;overflow:auto;background:#18181b;border:1px solid #3f3f46;border-radius:12px;padding:5px;box-shadow:0 14px 34px rgba(0,0,0,.45)}' +
            '.cw-se-menu.up{bottom:calc(100% + 8px)}.cw-se-menu.down{top:calc(100% + 8px)}' +
            '.cw-se-item{all:unset;box-sizing:border-box;width:100%;cursor:pointer;display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;color:#d4d4d8}' +
            '.cw-se-item b{min-width:26px;color:#fff}.cw-se-item span{color:#a1a1aa;font-weight:500}' +
            '.cw-se-item:hover{background:#27272a}.cw-se-item.on{background:#312e81}.cw-se-item.on span{color:#c7d2fe}' +
            '.cw-se-settings-menu{min-width:270px;max-width:300px}.cw-se-menu-title{padding:6px 10px 8px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#a1a1aa}' +
            '.cw-se-switch-row{justify-content:space-between;gap:14px}.cw-se-switch-text{display:flex;flex-direction:column;gap:3px;min-width:0}.cw-se-switch-text b{min-width:0;font-weight:600}.cw-se-switch-text span{font-size:11.5px;line-height:1.35;font-weight:400}' +
            '.cw-se-switch{position:relative;flex:none;width:38px;height:22px;border-radius:9999px;background:#52525b;transition:background .18s}.cw-se-switch i{position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:9999px;background:#fff;transition:transform .18s}.cw-se-switch.on{background:#6366f1}.cw-se-switch.on i{transform:translateX(16px)}';
        document.head.appendChild(barCss);

        var root = document.getElementById('cw-site-editor');
        var bar = document.getElementById('cw-se-bar');
        var grip = document.getElementById('cw-se-grip');
        function place(x, y) {
            var w = root.offsetWidth, h = root.offsetHeight;
            x = Math.max(8, Math.min(innerWidth - w - 8, x));
            y = Math.max(8, Math.min(innerHeight - h - 8, y));
            root.style.left = x + 'px'; root.style.top = y + 'px';
            root.style.right = 'auto'; root.style.bottom = 'auto';
            return [x, y];
        }
        try {
            var saved = JSON.parse(localStorage.getItem('cw-se-pos') || 'null');
            if (saved) place(saved[0], saved[1]);
        } catch (err) {}
        window.addEventListener('resize', function () {
            if (root.style.left) place(parseFloat(root.style.left), parseFloat(root.style.top));
        });
        grip.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            var r = root.getBoundingClientRect(), dx = e.clientX - r.left, dy = e.clientY - r.top;
            bar.classList.add('drag');
            grip.setPointerCapture(e.pointerId);
            function move(ev) { place(ev.clientX - dx, ev.clientY - dy); }
            function up() {
                grip.removeEventListener('pointermove', move);
                grip.removeEventListener('pointerup', up);
                bar.classList.remove('drag');
                localStorage.setItem('cw-se-pos', JSON.stringify([parseFloat(root.style.left), parseFloat(root.style.top)]));
            }
            grip.addEventListener('pointermove', move);
            grip.addEventListener('pointerup', up);
        });
        grip.addEventListener('dblclick', function () {
            localStorage.removeItem('cw-se-pos');
            root.style.left = root.style.top = ''; root.style.right = '16px'; root.style.bottom = '16px';
        });

        var langBtn = document.getElementById('cw-se-langbtn');
        var langMenu = document.getElementById('cw-se-langmenu');
        if (langBtn) {
            langBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (langMenu.hidden) {
                    var r = root.getBoundingClientRect();
                    langMenu.className = 'cw-se-menu ' + (r.top > innerHeight / 2 ? 'up' : 'down');
                    langMenu.hidden = false;
                } else langMenu.hidden = true;
            });
            document.addEventListener('click', function () { langMenu.hidden = true; });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') langMenu.hidden = true; });
        }


        var viewBtn = document.getElementById('cw-se-view');
        var editBtn = document.getElementById('cw-se-edit');
        var token = @json(csrf_token());
        var saveUrl = @json(route('site-editor.save'));
        var editing = localStorage.getItem('cw-se-mode') === 'edit';
        var current = null;
        var lists = @json((object) $lists);
        var rowUrl = @json(route('site-editor.row'));
        var pickerUrl = @json(route('admin.site-editor.media-picker'));
        var fontCfg = @json($font ?? null);
        var colorCfg = @json($colors ?? null);
        // The language being edited when it is not the base one: rows keep that copy as `field_bn`.
        var editLoc = @json($editLocale ?? null);
        var langBox = document.getElementById('cw-se-langs');
        if (langBox) langBox.addEventListener('click', function (e) {
            var b = e.target.closest('[data-lang]');
            if (!b) return;
            var u = new URL(location.href);
            u.searchParams.set('lang', b.dataset.lang);
            location.href = u.toString();
        });

        // SweetAlert2 stands in for the browser's confirm() and for the status line. It is
        // fetched once, from the CDN the site's CSP already allows; if that fails the
        // plain toast / confirm() below still work.
        var swalReady = null;
        function loadSwal() {
            if (window.Swal) return Promise.resolve(window.Swal);
            if (!swalReady) {
                swalReady = new Promise(function (resolve) {
                    var sc = document.createElement('script');
                    @if (! empty($cspNonce)) sc.nonce = @json($cspNonce); @endif
                    sc.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js';
                    sc.onload = function () { resolve(window.Swal || null); };
                    sc.onerror = function () { resolve(null); };
                    document.head.appendChild(sc);
                });
                var z = document.createElement('style');
                z.textContent = '.swal2-container{z-index:2147483647!important}';
                document.head.appendChild(z);
            }
            return swalReady;
        }
        loadSwal();

        function say(text, bad) {
            if (window.Swal) {
                Swal.fire({
                    toast: true, position: 'bottom', showConfirmButton: false, timer: bad ? 3200 : 1600,
                    timerProgressBar: true, icon: bad ? 'error' : (/…$/.test(text) ? 'info' : 'success'),
                    title: text, background: '#18181b', color: '#fff'
                });
                return;
            }
            toast.textContent = text;
            toast.style.background = bad ? '#b91c1c' : '#18181b';
            toast.hidden = false;
            clearTimeout(say.t);
            say.t = setTimeout(function () { toast.hidden = true; }, 1800);
        }

        function ask(title, text, confirmText) {
            return loadSwal().then(function (S) {
                if (!S) return Promise.resolve(window.confirm(title));
                return S.fire({
                    title: title, text: text, icon: 'warning', showCancelButton: true,
                    confirmButtonText: confirmText || 'Yes', cancelButtonText: 'Cancel',
                    confirmButtonColor: '#b91c1c', reverseButtons: true, focusCancel: true
                }).then(function (r) { return r.isConfirmed; });
            });
        }

        // ── View / Edit mode ─────────────────────────────────────────────
        var style = document.createElement('style');
        style.textContent =
            'html.cw-editing [data-edit]{cursor:text;outline:1px dashed rgba(99,102,241,.0);outline-offset:3px;transition:outline-color .15s,background .15s}' +
            'html.cw-editing [data-edit]:hover{outline:1px dashed #6366f1;background:rgba(99,102,241,.10)}' +
            'html.cw-editing [data-edit-tag]{cursor:text}' +
            'html.cw-editing [data-edit-tag]:hover{outline:1px dashed #6366f1;outline-offset:2px}' +
            'html.cw-editing [data-edit-tag][contenteditable]{outline:2px solid #6366f1;background:rgba(99,102,241,.14)}' +
            'html.cw-editing [data-edit-image]{outline:2px dashed transparent;outline-offset:4px;transition:outline-color .15s}' +
            'html.cw-editing [data-edit-image]:hover{outline-color:#6366f1}' +
            // The button decorateLists() puts in each picture box; only it opens the gallery.
            '[data-cw-imgbtn]{all:unset!important;display:block!important;position:absolute!important;left:50%!important;bottom:14px!important;transform:translateX(-50%)!important;z-index:6!important;padding:8px 14px!important;border-radius:999px!important;background:#4f46e5!important;color:#fff!important;font:600 13px system-ui!important;white-space:nowrap!important;cursor:pointer!important;pointer-events:auto!important;opacity:0!important;transition:opacity .15s!important}' +
            '[data-edit-image]:hover>[data-cw-imgbtn],[data-cw-imgbtn]:focus-visible{opacity:1!important}' +
            'html:not(.cw-editing) [data-ad-empty]{display:none!important}' +
            // The record pencils (partials/_admin-record-edit-link) belong to Edit mode only.
            'html:not(.cw-editing) [data-cw-record-edit]{display:none!important}' +
            'html.cw-editing [data-edit-ad]{cursor:pointer;outline:2px dashed transparent;outline-offset:4px;transition:outline-color .15s}' +
            'html.cw-editing [data-edit-ad]:hover{outline-color:#6366f1}' +
            'html.cw-editing [data-edit-ad]:not([data-ad-empty]){position:relative}' +
            'html.cw-editing [data-edit-ad]:not([data-ad-empty]):hover::after{content:"📢 Click to choose advertisement";position:absolute;left:50%;bottom:14px;transform:translateX(-50%);z-index:6;padding:8px 14px;border-radius:999px;background:#4f46e5;color:#fff;font:600 13px system-ui;white-space:nowrap;pointer-events:none}' +
            'html.cw-editing [data-edit][contenteditable]{outline:2px solid #6366f1;background:rgba(99,102,241,.14);border-radius:3px}';
        document.head.appendChild(style);

        function paint() {
            document.documentElement.classList.toggle('cw-editing', editing);
            viewBtn.classList.toggle('on', !editing);
            editBtn.classList.toggle('on', editing);
            if (!editing && current) finish(current, false);
            decorateLists();
        }
        viewBtn.addEventListener('click', function () { editing = false; localStorage.setItem('cw-se-mode', 'view'); paint(); });
        editBtn.addEventListener('click', function () { editing = true; localStorage.setItem('cw-se-mode', 'edit'); paint(); });
        paint();

        // Clicking text in Edit mode edits it; links and buttons around it do not fire.
        document.addEventListener('click', function (e) {
            if (!editing) return;
            // A list marked data-edit-open (picture tiles with a link) opens its row's modal on a
            // click anywhere on the tile, so the picture and the link are one step away.
            var openRow = e.target.closest && e.target.closest('[data-edit-open] > [data-edit-row]');
            if (openRow && !e.target.closest('[data-edit],[data-cw-pencil]')) {
                e.preventDefault();
                e.stopPropagation();
                if (current) finish(current, true);
                openModal(openRow.parentNode.dataset.editList, parseInt(openRow.dataset.editRow, 10), openRow.parentNode);
                return;
            }
            var adSlot = e.target.closest && e.target.closest('[data-edit-ad]');
            if (adSlot) {
                e.preventDefault();
                e.stopPropagation();
                if (current) finish(current, true);
                openAdPicker(parseInt(adSlot.dataset.editAd, 10));
                return;
            }
            var imgBtn = e.target.closest && e.target.closest('[data-cw-imgbtn]');
            var el = e.target.closest && e.target.closest('[data-edit],[data-edit-tag]');
            if (imgBtn) {
                var img = imgBtn.parentNode;
                e.preventDefault();
                e.stopPropagation();
                if (current) finish(current, true);
                pickImage(function (url) { saveImage(img.dataset.editImage, url); });
                return;
            }
            if (!el) return;
            e.preventDefault();
            e.stopPropagation();
            if (current === el) return;
            if (current) finish(current, true);
            begin(el);
        }, true);

        function begin(el) {
            current = el;
            el.dataset.cwOriginal = el.textContent.trim();
            try { el.contentEditable = 'plaintext-only'; } catch (x) {}
            if (el.contentEditable !== 'plaintext-only') el.contentEditable = 'true';
            el.focus();
            var range = document.createRange();
            range.selectNodeContents(el);
            var sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
            el.addEventListener('blur', onBlur);
            el.addEventListener('keydown', onKey);
        }
        function onBlur(e) { finish(e.currentTarget, true); }
        function onKey(e) {
            if (e.key === 'Escape') { e.currentTarget.textContent = e.currentTarget.dataset.cwOriginal; finish(e.currentTarget, false); }
            else if (e.key === 'Enter' && !e.shiftKey && e.currentTarget.tagName !== 'P' && e.currentTarget.tagName !== 'BLOCKQUOTE') { e.preventDefault(); e.currentTarget.blur(); }
        }

        function finish(el, save) {
            if (current !== el) return;
            current = null;
            el.removeEventListener('blur', onBlur);
            el.removeEventListener('keydown', onKey);
            el.removeAttribute('contenteditable');
            var value = el.textContent.trim();
            if (!save || value === el.dataset.cwOriginal) { el.textContent = el.dataset.cwOriginal; return; }

            if (el.hasAttribute('data-edit-tag')) {
                // A chip is one word of the row's comma-separated field: save them all, and
                // an emptied chip is a deleted one.
                var box = el.closest('[data-edit-tags]');
                var tp = box.dataset.editTags.split('|');
                saveValue({ key: tp[0], row: parseInt(tp[1], 10), field: tp[2], value: tagTexts(box, el, value).join(', ') }, function () { refresh(); }, el);
                return;
            }

            // A blank text is hidden by most templates, leaving nothing to click to
            // bring it back, so the old wording returns instead.
            if (value === '') {
                el.textContent = el.dataset.cwOriginal;
                say(@json(__('Text cannot be empty — the old text was kept')), true);
                return;
            }

            var parts = el.dataset.edit.split('|');
            var body = { key: parts[0], value: value };
            if (parts.length === 3) { body.row = parseInt(parts[1], 10); body.field = parts[2]; }
            saveValue(body, function () { el.dataset.cwOriginal = value; say('Saved ✓' + (editLoc ? ' · ' + editLoc.toUpperCase() : '')); }, el);
        }

        function tagTexts(box, changed, value) {
            return Array.prototype.map.call(box.querySelectorAll('[data-edit-tag]'), function (c) {
                return c === changed ? value : (c.dataset.cwOriginal || c.textContent.trim());
            }).filter(Boolean);
        }

        function saveValue(body, ok, el) {
            say('Saving…');
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(body),
                credentials: 'same-origin'
            }).then(function (r) {
                if (!r.ok) throw new Error(r.status);
                if (ok) ok(); else refresh();
            }).catch(function () {
                if (el) el.textContent = el.dataset.cwOriginal;
                say('Could not save — try again', true);
            });
        }


        // ── Lists: a "+" tile after the rows, a pencil on each row ───────────
        function decorateLists() {
            document.querySelectorAll('[data-cw-tile],[data-cw-pencil],[data-cw-addtag],[data-cw-imgbtn]').forEach(function (n) { n.remove(); });
            document.querySelectorAll('[data-cw-pad]').forEach(function (n) { n.style.paddingBottom = ''; n.removeAttribute('data-cw-pad'); });
            if (!editing) return;
            document.querySelectorAll('[data-edit-image]').forEach(function (box) {
                if (getComputedStyle(box).position === 'static') box.style.position = 'relative';
                var b = document.createElement('button');
                b.type = 'button';
                b.dataset.cwImgbtn = '1';
                b.textContent = '📷 Click to change image';
                box.appendChild(b);
            });
            document.querySelectorAll('[data-edit-tags]').forEach(function (box) {
                var p = box.dataset.editTags.split('|');
                var b = document.createElement('button');
                b.type = 'button';
                b.dataset.cwAddtag = '1';
                b.title = 'Add a tag';
                b.textContent = '+ tag';
                b.className = 'pf-chip pf-mono px-2.5 py-1 text-[10px]';
                b.style.cssText = 'cursor:pointer;border-style:dashed;color:#818cf8';
                b.addEventListener('click', function (e) {
                    e.preventDefault(); e.stopPropagation();
                    var tags = tagTexts(box, null, null).concat(['New tag']);
                    saveValue({ key: p[0], row: parseInt(p[1], 10), field: p[2], value: tags.join(', ') }, function () { refresh(); });
                });
                box.appendChild(b);
            });
            document.querySelectorAll('[data-edit-list]').forEach(function (box) {
                var key = box.dataset.editList;
                var list = lists[key];
                if (!list) return;
                var rows = box.querySelectorAll(':scope > [data-edit-row]');
                rows.forEach(function (row) {
                    if (getComputedStyle(row).position === 'static') row.style.position = 'relative';
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.dataset.cwPencil = '1';
                    b.title = 'Edit this ' + list.label;
                    b.textContent = '✎';
                    b.style.cssText = 'all:unset;cursor:pointer;position:absolute;top:8px;right:8px;z-index:5;width:30px;height:30px;line-height:30px;text-align:center;border-radius:999px;background:#4f46e5;color:#fff;font:600 14px system-ui;box-shadow:0 2px 8px rgba(0,0,0,.4)';
                    b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); openModal(key, parseInt(row.dataset.editRow, 10), box); });
                    row.appendChild(b);
                });
                if (box.querySelectorAll(':scope > [data-edit-row]').length < list.max) {
                    var t = document.createElement('button');
                    t.type = 'button';
                    t.dataset.cwTile = '1';
                    t.title = 'Add ' + list.label;
                    t.innerHTML = '<span style="font-size:34px;line-height:1">+</span><span style="font-size:12px;margin-top:6px">Add ' + list.label + '</span>';
                    // Sized like the rows around it: full width of its cell, the height and corner
                    // radius of the last card, so it reads as the next item rather than a stray button.
                    // In a wrapping row (skill chips) there is no cell, so it takes the last card's width.
                    var last = rows.length ? rows[rows.length - 1] : null;
                    var lastCard = last ? (last.querySelector('.pf-card') || last) : null;
                    var radius = lastCard ? getComputedStyle(lastCard).borderRadius : '16px';
                    var boxStyle = getComputedStyle(box);
                    var wraps = boxStyle.display.indexOf('flex') !== -1 && boxStyle.flexWrap === 'wrap' && boxStyle.flexDirection.indexOf('row') === 0;
                    var width = wraps && lastCard ? lastCard.offsetWidth + 'px' : '100%';
                    var height = lastCard ? lastCard.offsetHeight : 110;
                    // A short card has no room to stack the "+" over the label.
                    var short = height < 90;
                    if (short) { t.firstChild.style.fontSize = '22px'; t.lastChild.style.marginTop = '0'; }
                    t.style.cssText = 'all:unset;box-sizing:border-box;cursor:pointer;display:flex;flex-direction:' + (short ? 'row;gap:6px' : 'column') + ';align-items:center;justify-content:center;width:' + width + ';min-height:' + height + 'px;border:2px dashed #6366f1;border-radius:' + (radius && radius !== '0px' ? radius : '16px') + ';color:#818cf8;background:rgba(99,102,241,.06);font:600 14px system-ui;text-align:center;padding:' + (short ? '4px 8px' : '16px');
                    t.addEventListener('click', function (e) {
                        e.preventDefault(); e.stopPropagation();
                        // A new card starts from placeholder content, which is then edited
                        // in place (click the text) or from its pencil.
                        var d = {};
                        try { d = JSON.parse(box.dataset.editDefaults || '{}'); } catch (x) {}
                        if (Object.keys(d).length) { say('Adding…'); sendRow(key, null, { values: d }); } else { openModal(key, null, box); }
                    });
                    if (box.dataset.editTile === 'pill') {
                        // A list whose rows are stacked on top of each other (a slider): the tile
                        // is a small button in the corner instead of a card in the flow.
                        t.innerHTML = '<span style="font-size:18px;line-height:1;margin-right:6px">+</span><span>Add ' + list.label + '</span>';
                        t.style.cssText = 'all:unset;box-sizing:border-box;cursor:pointer;position:absolute;left:12px;top:12px;z-index:6;display:inline-flex;align-items:center;padding:8px 14px;border-radius:999px;background:#4f46e5;color:#fff;font:600 13px system-ui;box-shadow:0 2px 8px rgba(0,0,0,.4)';
                        if (getComputedStyle(box).position === 'static') box.style.position = 'relative';
                        box.appendChild(t);
                    } else if (last && last.classList.contains('pf-timeline-item')) {
                        // A timeline row is indented past its dot: the tile takes the same
                        // indent, so it lines up under the cards instead of under the line.
                        var slot = document.createElement('div');
                        slot.dataset.cwTile = '1';
                        slot.className = last.className.replace(/\bpb-\d+\b/, '');
                        // The last real row has no bottom padding (nothing follows it); give it
                        // the gap every other row has, and a dot like theirs for the tile.
                        last.style.paddingBottom = '2.25rem';
                        last.dataset.cwPad = '1';
                        var dot = last.querySelector('.pf-timeline-dot');
                        if (dot) slot.appendChild(dot.cloneNode(true));
                        t.removeAttribute('data-cw-tile');
                        slot.appendChild(t);
                        box.appendChild(slot);
                    } else {
                        box.appendChild(t);
                    }
                }
            });
        }
        decorateLists();

        // The edit / add dialog for one row of a list.
        var modalCss = false;
        function openModal(key, index, box) {
            if (!modalCss) {
                modalCss = true;
                var m = document.createElement('style');
                m.textContent =
                    '@keyframes cw-se-fade{from{opacity:0}to{opacity:1}}' +
                    '@keyframes cw-se-rise{from{opacity:0;transform:translateY(14px) scale(.98)}to{opacity:1;transform:none}}' +
                    '#cw-se-modal{animation:cw-se-fade .15s ease-out}#cw-se-modal form{animation:cw-se-rise .2s ease-out}' +
                    '#cw-se-modal .cw-f{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #d4d4d8;border-radius:10px;font:14px/1.4 system-ui,sans-serif;color:#18181b;background:#fff;transition:border-color .15s,box-shadow .15s;outline:0}' +
                    '#cw-se-modal .cw-f:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.2)}' +
                    '#cw-se-modal .cw-f::placeholder{color:#a1a1aa}' +
                    '#cw-se-modal .cw-b{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 16px;border-radius:10px;font:600 13px system-ui,sans-serif;transition:background .15s,opacity .15s}' +
                    '#cw-se-modal .cw-b:focus-visible{box-shadow:0 0 0 3px rgba(99,102,241,.35)}' +
                    '#cw-se-modal .cw-b[disabled]{opacity:.6;cursor:progress}' +
                    '#cw-se-modal .cw-primary{background:#4f46e5;color:#fff}#cw-se-modal .cw-primary:hover{background:#4338ca}' +
                    '#cw-se-modal .cw-ghost{background:#f4f4f5;color:#3f3f46}#cw-se-modal .cw-ghost:hover{background:#e4e4e7}' +
                    '#cw-se-modal .cw-danger{background:#fff;color:#b91c1c;border:1px solid #fecaca}#cw-se-modal .cw-danger:hover{background:#fef2f2}' +
                    '#cw-se-modal .cw-soft{background:#eef2ff;color:#4338ca}#cw-se-modal .cw-soft:hover{background:#e0e7ff}';
                document.head.appendChild(m);
            }

            var list = lists[key];
            var existing = index === null ? null : (list.rows[index] || {});
            var defaults = {};
            try { defaults = JSON.parse(box.dataset.editDefaults || '{}'); } catch (x) {}
            var values = existing || defaults;
            var title = (existing ? 'Edit ' : 'Add ') + list.label;

            var wrap = document.createElement('div');
            wrap.id = 'cw-se-modal';
            wrap.setAttribute('role', 'dialog');
            wrap.setAttribute('aria-modal', 'true');
            wrap.setAttribute('aria-label', title);
            wrap.style.cssText = 'position:fixed;inset:0;z-index:2147483003;background:rgba(15,15,25,.55);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:16px;font:14px system-ui,sans-serif';

            var card = document.createElement('form');
            card.style.cssText = 'background:#fff;color:#18181b;border-radius:16px;width:min(540px,100%);max-height:min(88vh,760px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 70px rgba(0,0,0,.45)';

            // Header: title, a line of help, and a close button.
            var head = document.createElement('div');
            head.style.cssText = 'display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:18px 22px 14px;border-bottom:1px solid #f0f0f2';
            var heading = document.createElement('div');
            var h = document.createElement('div');
            h.textContent = title.charAt(0).toUpperCase() + title.slice(1);
            h.style.cssText = 'font-weight:700;font-size:17px;line-height:1.3;color:#18181b';
            var sub = document.createElement('div');
            sub.textContent = editLoc
                ? 'You are editing the ' + editLoc.toUpperCase() + ' copy. Pictures and links are shared by every language.'
                : (existing ? 'Changes appear on the page as soon as you save.' : 'It starts from the values below; you can edit them any time.');
            sub.style.cssText = 'margin-top:2px;font-size:12px;color:#71717a';
            heading.appendChild(h);
            heading.appendChild(sub);
            var x = document.createElement('button');
            x.type = 'button';
            x.setAttribute('aria-label', 'Close');
            x.textContent = '✕';
            x.style.cssText = 'all:unset;cursor:pointer;flex:none;width:30px;height:30px;line-height:30px;text-align:center;border-radius:8px;color:#71717a;font:16px system-ui';
            x.addEventListener('mouseenter', function () { x.style.background = '#f4f4f5'; });
            x.addEventListener('mouseleave', function () { x.style.background = 'transparent'; });
            head.appendChild(heading);
            head.appendChild(x);
            card.appendChild(head);

            // Body: one block per field.
            var body = document.createElement('div');
            body.style.cssText = 'padding:18px 22px;overflow:auto;display:grid;gap:16px';
            var inputs = {};
            list.fields.forEach(function (f) {
                var field = document.createElement('div');
                var label = document.createElement('label');
                label.textContent = f.label;
                label.style.cssText = 'display:block;margin-bottom:6px;font-weight:600;font-size:12.5px;color:#3f3f46';
                field.appendChild(label);

                var input;
                if (f.type === 'textarea') {
                    input = document.createElement('textarea');
                    input.rows = 4;
                    input.style.resize = 'vertical';
                } else {
                    input = document.createElement('input');
                    input.type = 'text';
                }
                input.className = 'cw-f';
                // Editing the other language: show its copy (the base copy as a hint, and as the
                // starting text of a new row, so there is something to translate).
                var inLoc = editLoc && f.tr;
                if (inLoc) {
                    input.value = existing ? (values[f.name + '_' + editLoc] || '') : (values[f.name] || '');
                    if (existing && values[f.name]) input.placeholder = values[f.name];
                } else {
                    input.value = values[f.name] || '';
                }
                input.id = 'cw-se-f-' + f.name;
                label.htmlFor = input.id;
                inputs[f.name] = input;

                if (f.type === 'media') {
                    // A picture field is a preview with Choose / Remove, the URL tucked below it.
                    var box2 = document.createElement('div');
                    box2.style.cssText = 'display:flex;gap:14px;align-items:center;padding:10px;border:1px solid #e4e4e7;border-radius:12px;background:#fafafa';
                    // The picture itself is the button: click it to pick another; the × in its corner clears it.
                    var thumb = document.createElement('div');
                    thumb.setAttribute('role', 'button');
                    thumb.tabIndex = 0;
                    thumb.style.cssText = 'position:relative;cursor:pointer;flex:none;width:112px;height:72px;border-radius:8px;background:#e4e4e7 center/cover no-repeat;display:flex;align-items:center;justify-content:center;color:#a1a1aa;font-size:11px;font-weight:600;overflow:hidden';
                    var cap = document.createElement('span');
                    cap.style.cssText = 'position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(24,24,27,.55);color:#fff;font-size:11px;font-weight:600;opacity:0;transition:opacity .15s;pointer-events:none';
                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.title = 'Remove image';
                    remove.setAttribute('aria-label', 'Remove image');
                    remove.innerHTML = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>';
                    remove.style.cssText = 'all:unset;box-sizing:border-box;position:absolute;top:4px;right:4px;width:20px;height:20px;border-radius:999px;background:rgba(24,24,27,.75);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;z-index:1';
                    var paint = function () {
                        var v = input.value.trim();
                        thumb.style.backgroundImage = v ? 'url("' + v.replace(/"/g, '%22') + '")' : 'none';
                        cap.textContent = v ? 'Change image' : 'Choose image';
                        label0.textContent = v ? '' : 'Click to choose';
                        remove.style.display = v ? 'flex' : 'none';
                    };
                    var label0 = document.createElement('span');
                    var actions = document.createElement('div');
                    actions.style.cssText = 'display:flex;flex-direction:column;gap:6px;align-items:flex-start;min-width:0;flex:1';
                    var open = function () { pickImage(function (url) { input.value = url; paint(); }); };
                    thumb.addEventListener('click', open);
                    thumb.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
                    thumb.addEventListener('mouseenter', function () { cap.style.opacity = '1'; });
                    thumb.addEventListener('mouseleave', function () { cap.style.opacity = '0'; });
                    thumb.addEventListener('focus', function () { cap.style.opacity = '1'; });
                    thumb.addEventListener('blur', function () { cap.style.opacity = '0'; });
                    remove.addEventListener('click', function (e) { e.stopPropagation(); input.value = ''; paint(); });
                    thumb.appendChild(label0);
                    thumb.appendChild(cap);
                    thumb.appendChild(remove);
                    // The address itself is never shown.
                    input.type = 'hidden';
                    actions.appendChild(input);
                    var want = Array.isArray(f.size) && f.size.length === 2 ? f.size : null;
                    if (want) {
                        var status = document.createElement('div');
                        status.style.cssText = 'display:flex;gap:9px;align-items:flex-start;width:100%;box-sizing:border-box;padding:8px 10px;border-radius:8px;border:1px solid;font-size:12px;line-height:1.45';
                        actions.appendChild(status);
                        var ICON = {
                            info: '<path d="M12 16v-4M12 8h.01"/><circle cx="12" cy="12" r="9"/>',
                            warn: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
                            ok: '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>'
                        };
                        var TONE = {
                            info: ['#f4f4f5', '#e4e4e7', '#52525b'],
                            warn: ['#fffbeb', '#fcd34d', '#92400e'],
                            ok: ['#f0fdf4', '#86efac', '#166534']
                        };
                        var wantTxt = want[0] + ' × ' + want[1] + ' px';
                        var show = function (tone, title, body) {
                            var t = TONE[tone];
                            status.style.background = t[0]; status.style.borderColor = t[1]; status.style.color = t[2];
                            status.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px">' + ICON[tone] + '</svg>'
                                + '<div style="min-width:0"><div style="font-weight:700">' + title + '</div>' + (body ? '<div style="opacity:.85">' + body + '</div>' : '') + '</div>';
                        };
                        var check = function () {
                            var v = input.value.trim();
                            show('info', 'Recommended size', wantTxt);
                            if (!v) return;
                            var probe = new Image();
                            probe.onload = function () {
                                if (input.value.trim() !== v) return;
                                var w = probe.naturalWidth, h = probe.naturalHeight;
                                if (w === want[0] && h === want[1]) show('ok', 'Perfect size', w + ' × ' + h + ' px');
                                else show('warn', 'Size doesn\u2019t match', 'Your image is <b>' + w + ' × ' + h + ' px</b>; this spot needs <b>' + wantTxt + '</b>. It may look stretched or cropped.');
                            };
                            probe.src = v;
                        };
                        var basePaint = paint;
                        paint = function () { basePaint(); check(); };
                    }
                    box2.appendChild(thumb);
                    box2.appendChild(actions);
                    field.appendChild(box2);
                    paint();
                } else {
                    if (f.name === 'link' || f.name === 'button_url') input.placeholder = '/shop  or  https://…';
                    field.appendChild(input);
                }
                body.appendChild(field);
            });
            card.appendChild(body);

            // Footer: Delete on the left, Cancel / Save on the right.
            var bar = document.createElement('div');
            bar.style.cssText = 'display:flex;gap:8px;justify-content:space-between;align-items:center;padding:14px 22px;border-top:1px solid #f0f0f2;background:#fafafa';
            var left = document.createElement('div');
            if (existing) {
                var del = document.createElement('button');
                del.type = 'button';
                del.className = 'cw-b cw-danger';
                del.textContent = 'Delete';
                del.addEventListener('click', function () {
                    ask('Delete this ' + list.label + '?', 'This cannot be undone.', 'Delete').then(function (yes) { if (yes) send({ delete: true }, del); });
                });
                left.appendChild(del);
            }
            var right = document.createElement('div');
            right.style.cssText = 'display:flex;gap:8px';
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'cw-b cw-ghost';
            cancel.textContent = 'Cancel';
            var ok = document.createElement('button');
            ok.type = 'submit';
            ok.className = 'cw-b cw-primary';
            ok.textContent = existing ? 'Save changes' : 'Add ' + list.label;
            right.appendChild(cancel);
            right.appendChild(ok);
            bar.appendChild(left);
            bar.appendChild(right);
            card.appendChild(bar);

            wrap.appendChild(card);
            document.body.appendChild(wrap);

            function close() { document.removeEventListener('keydown', onEsc, true); wrap.remove(); }
            function onEsc(e) { if (e.key === 'Escape' && document.getElementById('cw-se-modal') === wrap && !document.querySelector('.swal2-container')) { e.stopPropagation(); close(); } }
            document.addEventListener('keydown', onEsc, true);
            x.addEventListener('click', close);
            cancel.addEventListener('click', close);
            wrap.addEventListener('mousedown', function (e) { if (e.target === wrap) close(); });
            var first = card.querySelector('input.cw-f:not([type="hidden"]),textarea.cw-f');
            if (first) { first.focus(); first.select && first.select(); }

            card.addEventListener('submit', function (e) {
                e.preventDefault();
                var out = {};
                list.fields.forEach(function (f) {
                    var v = inputs[f.name].value;
                    if (editLoc && f.tr) {
                        out[f.name + '_' + editLoc] = v;
                        if (!existing) out[f.name] = defaults[f.name] || v;   // a new row still needs its base copy
                    } else {
                        out[f.name] = v;
                    }
                });
                send({ values: out }, ok);
            });

            function send(extra, trigger) {
                if (trigger) { trigger.disabled = true; trigger.textContent = 'Saving…'; }
                sendRow(key, index, extra, function () {
                    if (trigger) { trigger.disabled = false; trigger.textContent = existing ? 'Save changes' : 'Add ' + list.label; }
                });
            }
        }

        function sendRow(key, index, extra, failed) {
            var body = Object.assign({ key: key, row: index }, extra);
            say('Saving…');
            fetch(rowUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(body),
                credentials: 'same-origin'
            }).then(function (r) {
                if (!r.ok) throw new Error(r.status);
                return r.json();
            }).then(function (j) {
                if (j && j.rows && lists[key]) lists[key].rows = j.rows;
                var m = document.getElementById('cw-se-modal');
                if (m) m.remove();
                return refresh().then(function () { say(extra && extra.delete ? 'Deleted ✓' : 'Saved ✓'); });
            }).catch(function () { say('Could not save', true); if (failed) failed(); });
        }

        // Re-read the page and swap only the parts that can have changed (lists, chip rows,
        // images), so a save never reloads the page: scroll, mode and animations stay put.
        function refresh() {
            return fetch(location.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    ['[data-edit-list]', '[data-edit-tags]', '[data-edit-image]'].forEach(function (sel) {
                        var now = document.querySelectorAll(sel), next = doc.querySelectorAll(sel);
                        if (now.length !== next.length) throw new Error('shape');
                        now.forEach(function (n, i) {
                            var fresh = document.importNode(next[i], true);
                            // A theme's scroll-in animation only watches the elements present at
                            // load, so swapped-in ones are marked as already shown.
                            [fresh].concat(Array.prototype.slice.call(fresh.querySelectorAll('[data-pf-reveal]'))).forEach(function (el) {
                                if (el.hasAttribute('data-pf-reveal')) el.classList.add('is-visible', 'is-revealed');
                            });
                            n.replaceWith(fresh);
                        });
                    });
                    decorateLists();
                })
                .catch(function () { window.location.reload(); });
        }

        // Advertisement picker: lists every ad added in the admin; a choice fills the clicked
        // banner slot. "Remove" empties the slot. The page reloads after a save (the layout of
        // the row can change), and the edit mode survives in localStorage.
        var adsUrl = @json(route('site-editor.ads'));
        var adUrl = @json(route('site-editor.ad'));
        function openAdPicker(slot) {
            var wrap = document.createElement('div');
            wrap.id = 'cw-se-ads';
            wrap.setAttribute('role', 'dialog');
            wrap.setAttribute('aria-modal', 'true');
            wrap.setAttribute('aria-label', 'Choose advertisement');
            wrap.style.cssText = 'position:fixed;inset:0;z-index:2147483003;background:rgba(15,15,25,.55);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:16px;font:14px system-ui,sans-serif';
            var card = document.createElement('div');
            card.style.cssText = 'background:#fff;color:#18181b;border-radius:16px;width:min(640px,100%);max-height:min(88vh,760px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 70px rgba(0,0,0,.45)';
            var head = document.createElement('div');
            head.style.cssText = 'display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:18px 22px 14px;border-bottom:1px solid #f0f0f2';
            head.innerHTML = '<div><div style="font-weight:700;font-size:17px">Choose advertisement</div><div style="margin-top:2px;font-size:12px;color:#71717a">The ads you added in the admin. Pick one for this banner.</div></div>';
            var x = document.createElement('button');
            x.type = 'button';
            x.setAttribute('aria-label', 'Close');
            x.textContent = '✕';
            x.style.cssText = 'all:unset;cursor:pointer;flex:none;width:30px;height:30px;line-height:30px;text-align:center;border-radius:8px;color:#71717a;font:16px system-ui';
            head.appendChild(x);
            var body = document.createElement('div');
            body.style.cssText = 'padding:16px 22px 20px;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px';
            body.textContent = 'Loading…';
            var foot = document.createElement('div');
            foot.style.cssText = 'display:flex;justify-content:space-between;gap:10px;padding:12px 22px;border-top:1px solid #f0f0f2';
            var clear = document.createElement('button');
            clear.type = 'button';
            clear.textContent = 'Empty this banner';
            clear.style.cssText = 'all:unset;cursor:pointer;padding:9px 16px;border-radius:10px;border:1px solid #fecaca;color:#b91c1c;font:600 13px system-ui';
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.textContent = 'Cancel';
            cancel.style.cssText = 'all:unset;cursor:pointer;padding:9px 16px;border-radius:10px;background:#f4f4f5;color:#3f3f46;font:600 13px system-ui';
            foot.appendChild(clear);
            foot.appendChild(cancel);
            card.appendChild(head);
            card.appendChild(body);
            card.appendChild(foot);
            wrap.appendChild(card);
            document.body.appendChild(wrap);

            function close() { document.removeEventListener('keydown', onEsc, true); wrap.remove(); }
            function onEsc(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }
            document.addEventListener('keydown', onEsc, true);
            wrap.addEventListener('mousedown', function (e) { if (e.target === wrap) close(); });
            x.addEventListener('click', close);
            cancel.addEventListener('click', close);

            function send(ad) {
                say('Saving…');
                fetch(adUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ slot: slot, ad: ad }),
                    credentials: 'same-origin'
                }).then(function (r) { if (!r.ok) throw new Error(); window.location.reload(); })
                  .catch(function () { say('Could not save', true); });
            }
            clear.addEventListener('click', function () { send(null); });

            fetch(adsUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
                .then(function (j) {
                    body.textContent = '';
                    if (!j.ads.length) { body.textContent = 'No advertisements yet. Add one in the admin under Advertisements.'; body.style.display = 'block'; return; }
                    j.ads.forEach(function (ad) {
                        var b = document.createElement('button');
                        b.type = 'button';
                        b.disabled = !ad.running;
                        b.style.cssText = 'all:unset;box-sizing:border-box;cursor:' + (ad.running ? 'pointer' : 'not-allowed') + ';display:block;border:1px solid #e4e4e7;border-radius:12px;overflow:hidden;background:#fff;opacity:' + (ad.running ? 1 : .5);
                        var img = ad.image ? '<img src="' + ad.image.replace(/"/g, '&quot;') + '" alt="" style="display:block;width:100%;aspect-ratio:16/6;object-fit:cover;background:#f4f4f5">' : '<div style="aspect-ratio:16/6;background:#f4f4f5"></div>';
                        var label = document.createElement('div');
                        label.style.cssText = 'padding:8px 10px;font:600 13px system-ui;color:#27272a';
                        label.textContent = (ad.name || 'Advertisement') + (ad.running ? '' : ' — not running');
                        b.innerHTML = img;
                        b.appendChild(label);
                        if (ad.running) {
                            b.addEventListener('mouseenter', function () { b.style.borderColor = '#6366f1'; });
                            b.addEventListener('mouseleave', function () { b.style.borderColor = '#e4e4e7'; });
                            b.addEventListener('click', function () { send(ad.id); });
                        }
                        body.appendChild(b);
                    });
                })
                .catch(function () { body.textContent = 'Could not load the advertisements.'; });
        }

        function saveImage(key, url) {
            say('Saving…');
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ key: key, value: url }),
                credentials: 'same-origin'
            }).then(function (r) {
                if (!r.ok) throw new Error();
                // A picture painted outside its marked box (a page background) only shows after a reload.
                if (document.querySelector('[data-edit-image="' + key + '"][data-edit-reload]')) return window.location.reload();
                return refresh();
            }).then(function () { say('Image changed ✓'); })
              .catch(function () { say('Could not change the image', true); });
        }

        // The gallery is the admin's own Media Library picker, framed full-screen.
        function pickImage(done) {
            var frame = document.createElement('iframe');
            frame.src = pickerUrl;
            frame.title = 'Media Library';
            frame.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;border:0;z-index:2147483004;background:transparent';
            frame.setAttribute('allowtransparency', 'true');
            document.body.appendChild(frame);

            function off() {
                window.removeEventListener('message', onMessage);
                frame.remove();
            }
            function onMessage(e) {
                if (!e.data || e.source !== frame.contentWindow) return;
                if (e.data.type === 'site-editor-media') {
                    off();
                    // Host-relative, so the path holds on whichever host serves the site.
                    var path; try { path = new URL(e.data.url, location.href).pathname; } catch (x) { path = e.data.url; }
                    done(path);
                } else if (e.data.type === 'site-editor-media-closed') {
                    off();
                }
            }
            window.addEventListener('message', onMessage);
        }


        // ── Settings menu: on/off switches the theme offers (e.g. an animation). A click saves and reloads. ──
        (function () {
            var btn = document.getElementById('cw-se-settingsbtn');
            var menu = document.getElementById('cw-se-settingsmenu');
            if (!btn || !menu) return;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (menu.hidden) {
                    var r = root.getBoundingClientRect();
                    menu.className = 'cw-se-menu cw-se-settings-menu ' + (r.top > innerHeight / 2 ? 'up' : 'down');
                    menu.hidden = false;
                } else menu.hidden = true;
            });
            menu.addEventListener('click', function (e) { e.stopPropagation(); });
            document.addEventListener('click', function () { menu.hidden = true; });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') menu.hidden = true; });

            menu.querySelectorAll('[data-cw-toggle]').forEach(function (row) {
                row.addEventListener('click', function () {
                    var turnOn = row.dataset.on !== '1';
                    var sw = row.querySelector('.cw-se-switch');
                    if (sw) sw.classList.toggle('on', turnOn);      // moves at once; the page reloads once it is saved
                    saveValue({ key: row.dataset.cwToggle, value: turnOn ? '1' : '0' }, function () { window.location.reload(); });
                });
            });
        })();

        // ── Typeface: pick from the theme's list, see it on the page, then save ──
        (function () {
            var open = document.getElementById('cw-se-font');
            if (!open || !fontCfg) return;
            var chosen = fontCfg.value, saved = fontCfg.value, panel = null;
            var prev = document.createElement('style');
            prev.id = 'cw-se-fontprev';
            document.head.appendChild(prev);

            function optionOf(v) { return fontCfg.options.filter(function (o) { return o.value === v; })[0]; }
            function preview(v) {
                var o = optionOf(v), css = '';
                if (o && o.stack) {
                    (o.faces || []).forEach(function (f) {
                        css += "@font-face{font-family:'" + f.family + "';font-style:" + f.style + ';font-weight:' + f.weight + ';font-display:swap;src:url(' + f.url + ") format('" + f.format + "');" + (f.unicodeRange ? 'unicode-range:' + f.unicodeRange + ';' : '') + '}';
                    });
                    css += 'body{font-family:' + o.stack + ' !important}';
                }
                prev.textContent = css;   // "theme default" previews as no override at all
            }
            function close(revert) {
                if (revert) { chosen = saved; preview(saved); }
                if (panel) { panel.remove(); panel = null; }
            }
            open.addEventListener('click', function () {
                if (panel) { close(true); return; }
                panel = document.createElement('div');
                panel.style.cssText = 'position:absolute;right:0;bottom:56px;width:300px;max-height:min(70vh,520px);display:flex;flex-direction:column;background:#fff;color:#18181b;border-radius:14px;box-shadow:0 18px 50px rgba(0,0,0,.4);overflow:hidden;font:14px system-ui,sans-serif';
                var head = document.createElement('div');
                head.style.cssText = 'padding:14px 16px 10px;border-bottom:1px solid #f0f0f2';
                head.innerHTML = '<div style="font-weight:700;font-size:15px">Body font</div><div style="margin-top:2px;font-size:12px;color:#71717a;font-weight:400">Pick one to see it on this page, then save.</div>';
                var listEl = document.createElement('div');
                listEl.style.cssText = 'overflow:auto;padding:6px';
                function draw() {
                    listEl.innerHTML = '';
                    fontCfg.options.forEach(function (o) {
                        var b = document.createElement('button');
                        b.type = 'button';
                        var on = o.value === chosen;
                        b.style.cssText = 'all:unset;box-sizing:border-box;cursor:pointer;display:flex;width:100%;align-items:center;justify-content:space-between;gap:8px;padding:9px 12px;border-radius:9px;font:' + (on ? '700' : '500') + ' 14px system-ui;background:' + (on ? '#eef2ff' : 'transparent') + ';color:' + (on ? '#4338ca' : '#27272a');
                        b.innerHTML = '<span></span><span>' + (on ? '✓' : '') + '</span>';
                        b.firstChild.textContent = o.label;
                        b.addEventListener('mouseenter', function () { if (o.value !== chosen) b.style.background = '#f4f4f5'; });
                        b.addEventListener('mouseleave', function () { if (o.value !== chosen) b.style.background = 'transparent'; });
                        b.addEventListener('click', function () { chosen = o.value; preview(chosen); draw(); });
                        listEl.appendChild(b);
                    });
                }
                draw();
                var foot = document.createElement('div');
                foot.style.cssText = 'display:flex;gap:8px;justify-content:flex-end;padding:12px 16px;border-top:1px solid #f0f0f2;background:#fafafa';
                var cancel = btn('Cancel', '#f4f4f5', '#3f3f46');
                var save = btn('Save font', '#4f46e5', '#fff');
                cancel.addEventListener('click', function () { close(true); });
                save.addEventListener('click', function () {
                    if (chosen === saved) { close(false); return; }
                    save.textContent = 'Saving…';
                    saveValue({ key: fontCfg.key, value: chosen }, function () { saved = chosen; close(false); say('Font saved ✓'); }, null);
                });
                foot.appendChild(cancel);
                foot.appendChild(save);
                panel.appendChild(head);
                panel.appendChild(listEl);
                panel.appendChild(foot);
                document.getElementById('cw-site-editor').appendChild(panel);
            });
        })();

        // ── Colours: pick, see it on the page at once, save the ones that changed ──
        (function () {
            var open = document.getElementById('cw-se-colors');
            if (!open || !colorCfg) return;
            var saved = {}, draft = {}, panel = null, root = document.documentElement;
            colorCfg.forEach(function (f) { saved[f.name] = f.value; draft[f.name] = f.value; });

            function paint(f, value) {
                // Inline on :root outranks the theme's own :root rule; removing it hands control back.
                (f.vars || []).forEach(function (v) {
                    if (value) root.style.setProperty(v, value); else root.style.removeProperty(v);
                });
            }
            function shown(f) { return draft[f.name] || f.default; }
            function close(revert) {
                if (revert) colorCfg.forEach(function (f) { draft[f.name] = saved[f.name]; paint(f, saved[f.name]); });
                if (panel) { panel.remove(); panel = null; }
            }
            function dirty() { return colorCfg.filter(function (f) { return draft[f.name] !== saved[f.name]; }); }

            open.addEventListener('click', function () {
                if (panel) { close(true); return; }
                panel = document.createElement('div');
                panel.style.cssText = 'position:absolute;right:0;bottom:56px;width:340px;max-height:min(75vh,600px);display:flex;flex-direction:column;background:#fff;color:#18181b;border-radius:14px;box-shadow:0 18px 50px rgba(0,0,0,.4);overflow:hidden;font:14px system-ui,sans-serif';
                var head = document.createElement('div');
                head.style.cssText = 'padding:14px 16px 10px;border-bottom:1px solid #f0f0f2';
                head.innerHTML = '<div style="font-weight:700;font-size:15px">Colours</div><div style="margin-top:2px;font-size:12px;color:#71717a;font-weight:400">Changes show on the page straight away. Save to keep them.</div>';
                var body = document.createElement('div');
                body.style.cssText = 'overflow:auto;padding:6px 16px 10px';
                var lastGroup = null;
                colorCfg.forEach(function (f) {
                    if (f.group !== lastGroup) {
                        lastGroup = f.group;
                        var g = document.createElement('div');
                        g.textContent = f.group;
                        g.style.cssText = 'margin:14px 0 4px;font:700 11px system-ui;letter-spacing:.06em;text-transform:uppercase;color:#6366f1';
                        body.appendChild(g);
                    }
                    var row = document.createElement('div');
                    row.style.cssText = 'display:flex;align-items:center;gap:10px;padding:6px 0';
                    var text = document.createElement('div');
                    text.style.cssText = 'flex:1;min-width:0';
                    var l = document.createElement('div'); l.textContent = f.label; l.style.cssText = 'font-weight:600;font-size:13px';
                    var h = document.createElement('div'); h.textContent = f.hint; h.style.cssText = 'font-size:11px;color:#a1a1aa;font-weight:400;white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
                    text.appendChild(l); if (f.hint) text.appendChild(h);
                    var input = document.createElement('input');
                    input.type = 'color';
                    input.value = (/^#[0-9a-f]{6}$/i.test(shown(f)) ? shown(f) : '#000000');
                    input.style.cssText = 'flex:none;width:38px;height:30px;padding:0;border:1px solid #d4d4d8;border-radius:8px;background:#fff;cursor:pointer';
                    var reset = document.createElement('button');
                    reset.type = 'button'; reset.textContent = '↺'; reset.title = 'Back to the theme colour';
                    reset.style.cssText = 'all:unset;cursor:pointer;flex:none;width:24px;height:24px;line-height:24px;text-align:center;border-radius:6px;color:#71717a;font-size:15px';
                    reset.addEventListener('click', function () { draft[f.name] = ''; paint(f, f.default); input.value = f.default; });
                    input.addEventListener('input', function () { draft[f.name] = input.value; paint(f, input.value); });
                    row.appendChild(text); row.appendChild(input); row.appendChild(reset);
                    body.appendChild(row);
                });
                var foot = document.createElement('div');
                foot.style.cssText = 'display:flex;gap:8px;justify-content:flex-end;padding:12px 16px;border-top:1px solid #f0f0f2;background:#fafafa';
                var cancel = btn('Cancel', '#f4f4f5', '#3f3f46');
                var save = btn('Save colours', '#4f46e5', '#fff');
                cancel.addEventListener('click', function () { close(true); });
                save.addEventListener('click', function () {
                    var todo = dirty();
                    if (!todo.length) { close(false); return; }
                    save.textContent = 'Saving…';
                    var chain = Promise.resolve();
                    todo.forEach(function (f) {
                        chain = chain.then(function () {
                            return fetch(saveUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                                body: JSON.stringify({ key: f.name, value: draft[f.name] }),
                                credentials: 'same-origin'
                            }).then(function (r) { if (!r.ok) throw new Error(r.status); saved[f.name] = draft[f.name]; });
                        });
                    });
                    chain.then(function () { close(false); say('Colours saved ✓'); })
                         .catch(function () { save.textContent = 'Save colours'; say('Could not save the colours', true); });
                });
                foot.appendChild(cancel); foot.appendChild(save);
                panel.appendChild(head); panel.appendChild(body); panel.appendChild(foot);
                document.getElementById('cw-site-editor').appendChild(panel);
            });
        })();

        function btn(text, bg, color) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = text;
            b.style.cssText = 'all:unset;cursor:pointer;padding:9px 16px;border-radius:8px;font:600 13px system-ui;background:' + bg + ';color:' + color;
            return b;
        }
    })();
</script>
