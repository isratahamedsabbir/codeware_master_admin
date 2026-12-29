/*
 |  The admin's JavaScript. Loaded by layouts/admin.blade.php, by
 |  components/layouts/media-picker.blade.php, and by nothing else.
 |
 |  Every library below is used by admin views exclusively, which is why they
 |  live behind this entry and not behind a shared one:
 |
 |    sortablejs   drag-to-reorder in the category, CMS, menu and page listers
 |                 and the product form (6 admin views)
 |    echo         a live Echo on the admin and dealer chat screens, and the
 |                 chat listener inline in layouts/admin.blade.php
 |    date-range-picker   the date filter on the reports screen
 |    chunk-upload        resumable uploads, for the file manager
 |    passkeys            window.Passkeys, the WebAuthn ceremonies behind the
 |                        MFA panel (resources/js/passkeys.js)
 |
 |  The storefront chat deliberately has no Echo — ChatWidget.php explains why:
 |  real-time is one-directional, from the customer up to the admin, so a
 |  visitor needs no websocket at all.
 |
 |  This file is not referenced by partials/_head.blade.php, so a public page
 |  ships none of it. See vite.config.js.
 */

import Sortable from 'sortablejs';
window.Sortable = Sortable;

import Swal from 'sweetalert2';
window.Swal = Swal;

// Every notification and confirmation in the panel goes through SweetAlert2.
// `window.toastr` keeps its old call shape (toastr.success(msg), …) — the ~80
// Livewire `notify` dispatches and the session flash messages all use it — but
// now raises a SweetAlert2 toast.
const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});
const toastOf = (icon) => (message, title) => toast.fire(
    title ? { icon, titleText: String(title), text: String(message ?? '') } : { icon, titleText: String(message ?? '') },
);
window.toastr = {
    success: toastOf('success'),
    error: toastOf('error'),
    warning: toastOf('warning'),
    info: toastOf('info'),
    clear: () => Swal.close(),
    options: {},
};

// wire:confirm="…" opens a SweetAlert2 dialog instead of the browser's confirm().
// Capture phase, so it runs before Livewire's own click handler: the click is
// held, the dialog asked, and on "Yes" the same click is replayed once with
// Livewire's built-in confirm() neutralised.
document.addEventListener('click', (e) => {
    const el = e.target instanceof Element ? e.target.closest('[wire\\:confirm]') : null;

    if (!el) {
        return;
    }

    el.__livewire_confirm = (action) => action();

    if (el.__swalConfirmed) {
        el.__swalConfirmed = false;

        return;
    }

    if (el.disabled) {
        return;
    }

    e.preventDefault();
    e.stopImmediatePropagation();

    const message = (el.getAttribute('wire:confirm') || 'Are you sure?').replaceAll('\\n', '\n');

    Swal.fire({
        icon: 'warning',
        title: 'Are you sure?',
        text: message,
        showCancelButton: true,
        confirmButtonText: 'Yes, continue',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => {
        if (result.isConfirmed) {
            el.__swalConfirmed = true;
            el.click();
        }
    });
}, true);

import './echo';
import './date-range-picker';
import './chunk-upload';
import './passkeys';
import './table-labels';

