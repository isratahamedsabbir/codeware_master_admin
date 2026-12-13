{{--
    The on-site editor: a bar pinned to the storefront while an admin is in an
    editing session (App\Support\SiteEditor, injected by InjectSiteEditor), and a
    View / Edit switch. Inline styles and one
    nonce'd script, because the storefront's own CSS bundle knows nothing of it.
--}}
<div id="cw-site-editor" style="position:fixed;z-index:2147483000;right:16px;bottom:16px;font:600 13px/1.2 system-ui,sans-serif">
    <div style="display:flex;gap:6px;align-items:center;background:#18181b;color:#fff;border-radius:999px;padding:6px;box-shadow:0 8px 24px rgba(0,0,0,.35)">
        <div style="display:flex;background:#3f3f46;border-radius:999px;padding:2px">
            <button type="button" id="cw-se-view" style="all:unset;cursor:pointer;border-radius:999px;padding:7px 14px">View</button>
            <button type="button" id="cw-se-edit" style="all:unset;cursor:pointer;border-radius:999px;padding:7px 14px">✎ Edit</button>
        </div>
        <a href="{{ $adminUrl }}" style="color:#d4d4d8;text-decoration:none;padding:0 8px">Admin</a>
        <a href="{{ $exitUrl }}" style="color:#d4d4d8;text-decoration:none;padding:0 10px 0 4px" title="Leave editing mode">✕</a>
    </div>
</div>

<div id="cw-se-toast" hidden style="position:fixed;z-index:2147483002;left:50%;bottom:24px;transform:translateX(-50%);background:#18181b;color:#fff;border-radius:8px;padding:9px 16px;font:600 13px system-ui,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.35)"></div>

<script @if (! empty($cspNonce)) nonce="{{ $cspNonce }}" @endif>
    (function () {
        var toast = document.getElementById('cw-se-toast');
        var viewBtn = document.getElementById('cw-se-view');
        var editBtn = document.getElementById('cw-se-edit');
        var token = @json(csrf_token());
        var saveUrl = @json(route('site-editor.save'));
        var editing = localStorage.getItem('cw-se-mode') === 'edit';
        var current = null;
        var lists = @json((object) $lists);
        var rowUrl = @json(route('site-editor.row'));
        var pickerUrl = @json(route('admin.site-editor.media-picker'));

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
            'html.cw-editing [data-edit-image]{cursor:pointer;outline:2px dashed transparent;outline-offset:4px;transition:outline-color .15s}' +
            'html.cw-editing [data-edit-image]:hover{outline-color:#6366f1}' +
            'html.cw-editing [data-edit-image]:hover::after{content:"📷 Click to change image";position:absolute;left:50%;bottom:14px;transform:translateX(-50%);z-index:6;padding:8px 14px;border-radius:999px;background:#4f46e5;color:#fff;font:600 13px system-ui;white-space:nowrap;pointer-events:none}' +
            'html.cw-editing [data-edit][contenteditable]{outline:2px solid #6366f1;background:rgba(99,102,241,.14);border-radius:3px}';
        document.head.appendChild(style);

        function paint() {
            document.documentElement.classList.toggle('cw-editing', editing);
            viewBtn.style.background = editing ? 'transparent' : '#4f46e5';
            editBtn.style.background = editing ? '#4f46e5' : 'transparent';
            if (!editing && current) finish(current, false);
            decorateLists();
        }
        viewBtn.addEventListener('click', function () { editing = false; localStorage.setItem('cw-se-mode', 'view'); paint(); });
        editBtn.addEventListener('click', function () { editing = true; localStorage.setItem('cw-se-mode', 'edit'); paint(); });
        paint();

        // Clicking text in Edit mode edits it; links and buttons around it do not fire.
        document.addEventListener('click', function (e) {
            if (!editing) return;
            var img = e.target.closest && e.target.closest('[data-edit-image]');
            var el = e.target.closest && e.target.closest('[data-edit],[data-edit-tag]');
            if (img && !el) {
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

            var parts = el.dataset.edit.split('|');
            var body = { key: parts[0], value: value };
            if (parts.length === 3) { body.row = parseInt(parts[1], 10); body.field = parts[2]; }
            saveValue(body, function () { el.dataset.cwOriginal = value; say('Saved ✓'); }, el);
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
            document.querySelectorAll('[data-cw-tile],[data-cw-pencil],[data-cw-addtag]').forEach(function (n) { n.remove(); });
            document.querySelectorAll('[data-cw-pad]').forEach(function (n) { n.style.paddingBottom = ''; n.removeAttribute('data-cw-pad'); });
            if (!editing) return;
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
                    var last = rows.length ? rows[rows.length - 1] : null;
                    var lastCard = last ? (last.querySelector('.pf-card') || last) : null;
                    var radius = lastCard ? getComputedStyle(lastCard).borderRadius : '16px';
                    t.style.cssText = 'all:unset;box-sizing:border-box;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;min-height:' + (lastCard ? Math.max(lastCard.offsetHeight, 90) : 110) + 'px;border:2px dashed #6366f1;border-radius:' + (radius && radius !== '0px' ? radius : '16px') + ';color:#818cf8;background:rgba(99,102,241,.06);font:600 14px system-ui;text-align:center;padding:16px';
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

        function openModal(key, index, box) {
            var list = lists[key];
            var existing = index === null ? null : (list.rows[index] || {});
            var defaults = {};
            try { defaults = JSON.parse(box.dataset.editDefaults || '{}'); } catch (x) {}
            var values = existing || defaults;

            var wrap = document.createElement('div');
            wrap.id = 'cw-se-modal';
            wrap.style.cssText = 'position:fixed;inset:0;z-index:2147483003;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:16px;font:14px system-ui,sans-serif';
            var card = document.createElement('form');
            card.style.cssText = 'background:#fff;color:#18181b;border-radius:14px;width:min(560px,100%);max-height:90vh;overflow:auto;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.5)';
            var h = document.createElement('div');
            h.textContent = (existing ? 'Edit ' : 'Add ') + list.label;
            h.style.cssText = 'font-weight:700;font-size:18px;margin-bottom:14px';
            card.appendChild(h);

            var inputs = {};
            list.fields.forEach(function (f) {
                var label = document.createElement('label');
                label.style.cssText = 'display:block;margin-bottom:12px;font-weight:600;font-size:12px;color:#52525b';
                label.textContent = f.label;
                var input;
                if (f.type === 'textarea') {
                    input = document.createElement('textarea');
                    input.rows = 4;
                } else {
                    input = document.createElement('input');
                    input.type = 'text';
                }
                input.value = values[f.name] || '';
                input.style.cssText = 'display:block;width:100%;box-sizing:border-box;margin-top:4px;padding:9px 11px;border:1px solid #d4d4d8;border-radius:8px;font:14px system-ui;color:#18181b;background:#fff';
                label.appendChild(input);
                if (f.type === 'media') {
                    input.placeholder = 'Image URL, or choose from the gallery';
                    var choose = btn('🖼 Choose from gallery', '#eef2ff', '#4338ca');
                    choose.style.marginTop = '6px';
                    choose.style.display = 'inline-block';
                    choose.addEventListener('click', function (e) { e.preventDefault(); pickImage(function (url) { input.value = url; }); });
                    label.appendChild(choose);
                }
                inputs[f.name] = input;
                card.appendChild(label);
            });

            var bar = document.createElement('div');
            bar.style.cssText = 'display:flex;gap:8px;justify-content:space-between;margin-top:6px';
            var left = document.createElement('div');
            if (existing) {
                var del = btn('Delete', '#fee2e2', '#b91c1c');
                del.addEventListener('click', function () {
                    ask('Delete this ' + list.label + '?', 'This cannot be undone.', 'Delete').then(function (yes) { if (yes) send({ delete: true }); });
                });
                left.appendChild(del);
            }
            var right = document.createElement('div');
            right.style.cssText = 'display:flex;gap:8px';
            var cancel = btn('Cancel', '#f4f4f5', '#3f3f46');
            cancel.addEventListener('click', function () { wrap.remove(); });
            var ok = btn('Save', '#4f46e5', '#fff');
            ok.type = 'submit';
            right.appendChild(cancel);
            right.appendChild(ok);
            bar.appendChild(left);
            bar.appendChild(right);
            card.appendChild(bar);
            wrap.appendChild(card);
            document.body.appendChild(wrap);
            wrap.addEventListener('mousedown', function (e) { if (e.target === wrap) wrap.remove(); });
            var first = card.querySelector('input,textarea');
            if (first) first.focus();

            card.addEventListener('submit', function (e) {
                e.preventDefault();
                var out = {};
                Object.keys(inputs).forEach(function (n) { out[n] = inputs[n].value; });
                send({ values: out });
            });

            function send(extra) { sendRow(key, index, extra); }
        }

        function sendRow(key, index, extra) {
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
            }).catch(function () { say('Could not save', true); });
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
                        now.forEach(function (n, i) { n.replaceWith(document.importNode(next[i], true)); });
                    });
                    decorateLists();
                })
                .catch(function () { window.location.reload(); });
        }

        function saveImage(key, url) {
            say('Saving…');
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ key: key, value: url }),
                credentials: 'same-origin'
            }).then(function (r) { if (!r.ok) throw new Error(); return refresh(); }).then(function () { say('Image changed ✓'); })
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

        function btn(text, bg, color) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = text;
            b.style.cssText = 'all:unset;cursor:pointer;padding:9px 16px;border-radius:8px;font:600 13px system-ui;background:' + bg + ';color:' + color;
            return b;
        }
    })();
</script>
