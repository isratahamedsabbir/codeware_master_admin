{{--
    A round pencil in the corner of a card that is a database record (a project, a case
    study...), shown only while the admin is in the site editor's Edit mode (the bar hides it in View mode). It opens that record's
    edit form in the admin panel. Expects $url and optionally $label and $top (CSS offset from the card's top edge, default 12px: pass a larger one where the card already has a button in that corner, e.g. the wishlist heart). The card it sits in
    must be position:relative. Inline styles on purpose: the storefront stylesheet does not
    scan admin partials.
--}}
@if (\App\Support\SiteEditor::active(request()))
    <a href="{{ $url }}" data-cw-record-edit target="_blank" rel="noopener" title="{{ $label ?? 'Edit in admin' }}" aria-label="{{ $label ?? 'Edit in admin' }}"
        onclick="event.stopPropagation()"
        style="position:absolute;top:{{ $top ?? '12px' }};right:12px;z-index:5;display:grid;place-items:center;width:34px;height:34px;border-radius:9999px;background:#6366f1;color:#fff;box-shadow:0 6px 18px rgba(99,102,241,.45);text-decoration:none">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
    </a>
@endif
