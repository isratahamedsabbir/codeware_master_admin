<?php

namespace Themes\Company\Controllers;

use App\Http\Controllers\Themes\ThemeController;
use App\Models\PortfolioItem;
use App\Models\Setting;
use App\Support\Features;
use App\Support\Themes;

/**
 * The company theme's project and case-study pages (Admin → Portfolio): a list
 * and a detail page for each kind.
 *
 * The route names are this theme's own (not in Themes::ROUTE_TEMPLATES), so every
 * action first checks that the active theme really ships the templates — on any
 * other theme these URLs are plain 404s.
 */
class PortfolioController extends ThemeController
{
    public function projects()
    {
        return $this->listing(PortfolioItem::TYPE_PROJECT, 'projects', __('Projects'));
    }

    public function caseStudies()
    {
        return $this->listing(PortfolioItem::TYPE_CASE_STUDY, 'case-studies', __('Case studies'));
    }

    public function project(string $slug)
    {
        return $this->detail(PortfolioItem::TYPE_PROJECT, 'project', $slug);
    }

    public function caseStudy(string $slug)
    {
        return $this->detail(PortfolioItem::TYPE_CASE_STUDY, 'case-study', $slug);
    }

    private function listing(string $type, string $template, string $heading)
    {
        $this->ensure($template);

        return $this->view($template, [
            'title' => $heading,
            'heading' => $heading,
            'items' => PortfolioItem::active()->where('type', $type)->ordered()->paginate(Setting::perPage()),
        ]);
    }

    private function detail(string $type, string $template, string $slug)
    {
        $this->ensure($template);

        $item = PortfolioItem::active()->where('type', $type)->where('slug', $slug)->firstOrFail();

        return $this->view($template, [
            'title' => $item->title,
            'item' => $item,
            'more' => PortfolioItem::active()->where('type', $type)->whereKeyNot($item->id)->ordered()->limit(3)->get(),
        ]);
    }

    private function ensure(string $template): void
    {
        abort_unless(Features::enabled('portfolio') && Themes::has($template), 404);
    }
}
