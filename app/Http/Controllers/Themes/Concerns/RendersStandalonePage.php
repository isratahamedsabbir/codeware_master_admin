<?php

namespace App\Http\Controllers\Themes\Concerns;

use App\Models\CmsSection;
use App\Models\Page;
use App\Support\Features;
use App\Support\Themes;

/**
 * A standalone page (About, Contact, FAQ, ...) — same rendering as the
 * homepage, just scoped to the requested page's own CMS sections.
 *
 * Each theme supplies its own page.blade.php, and a theme that ships none
 * simply has no standalone pages: /about 404s rather than being rendered in
 * some other theme's design (see Themes::view()).
 */
trait RendersStandalonePage
{
    public function page(string $slug)
    {
        // The Pages screen lists every page; this theme only serves the ones its
        // theme.json names. A page it doesn't have is a 404, not another design.
        abort_unless(Themes::hasPage($slug), 404);

        $page = Page::where('slug', $slug)->where('type', 'page')->where('status', 'active')->firstOrFail();

        return $this->view('page', [
            'page' => $page,
            'sections' => CmsSection::cachedForPage($page->id),
            'title' => $page->seo_title ?: $page->getTranslation('title', 'en', false),
            'currentSlug' => $slug,
        ]);
    }
}
