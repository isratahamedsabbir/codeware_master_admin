<?php

namespace Themes\ClassicEcommerce\Controllers;

use App\Http\Controllers\Themes\Concerns\RendersCatalog;
use App\Http\Controllers\Themes\ThemeController;
use App\Models\ProductCategory;
use App\Support\Slug;

/**
 * The "classic_ecommerce" theme's catalog: the shop listing and the category, brand and
 * tag pages that filter it.
 *
 * The only theme with a shop — the portfolio is a one-pager and the default
 * theme a small site, neither of which has a product listing, so neither has
 * this file. The sidebar facets, the filter behaviour and the sort options are
 * this theme's shop.blade.php and its partials; what is decided here is which
 * products a request resolves to.
 */
class ShopController extends ThemeController
{
    use RendersCatalog;

    /** This theme has one listing page: a category address opens the shop filtered to it. */
    public function category(string $slug)
    {
        $category = ProductCategory::active()
            ->whereHas('page', fn ($query) => $query->whereIn('slug', array_unique([Slug::lower($slug), Slug::make($slug)])))
            ->first();

        abort_unless($category, 404, 'Unknown category.');

        return redirect()->route('shop', ['category' => $category->slug], 301);
    }

    /** Same for a brand address. */
    public function brand(string $slug)
    {
        abort_unless($this->resolveBrand($slug), 404, 'Unknown brand.');

        return redirect()->route('shop', ['brand' => Slug::lower(trim($slug))], 301);
    }
}
