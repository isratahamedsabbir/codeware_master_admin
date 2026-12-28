{{-- Developer Tools → Header & Footer → Body Code: pasted verbatim right after
     <body> opens, followed by the picked snippet's own body code. --}}
@if (filled($customBodyOpenCode = \App\Support\CustomCode::render('body_open', ($page ?? null) instanceof \App\Models\Page ? $page : null)))
{!! $customBodyOpenCode !!}
@endif
