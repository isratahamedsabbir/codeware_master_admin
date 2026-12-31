{{--
    Section heading. Expects $key (the setting prefix: theme_company_{key}_title and
    _text override the built-in wording), $eyebrow, $title and optional $text.
    $split puts the text to the right of the title on wide screens.
--}}
@php
    $headTitle = \App\Support\SiteEditor::text('company', $key.'_title', $title);
    $headText = \App\Support\SiteEditor::text('company', $key.'_text', $text ?? '');
@endphp
<div class="{{ ($split ?? false) ? 'grid items-end gap-x-16 lg:grid-cols-[minmax(0,1fr)_26rem]' : 'max-w-3xl' }}">
    <div class="max-w-3xl">
        <p class="co-pill">{{ $eyebrow }}</p>
        <h2 class="co-title mt-5 whitespace-pre-line"{!! \App\Support\SiteEditor::attr('theme_company_'.$key.'_title') !!}>{{ $headTitle }}</h2>
    </div>
    @if ($headText !== '')
        <p class="co-text mt-5 max-w-xl whitespace-pre-line"{!! \App\Support\SiteEditor::attr('theme_company_'.$key.'_text') !!}>{{ $headText }}</p>
    @endif
</div>
