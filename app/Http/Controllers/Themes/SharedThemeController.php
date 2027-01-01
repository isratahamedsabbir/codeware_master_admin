<?php

namespace App\Http\Controllers\Themes;

use App\Http\Controllers\Themes\Concerns\RendersAccount;
use App\Http\Controllers\Themes\Concerns\RendersBlog;
use App\Http\Controllers\Themes\Concerns\RendersCareers;
use App\Http\Controllers\Themes\Concerns\RendersCart;
use App\Http\Controllers\Themes\Concerns\RendersCatalog;
use App\Http\Controllers\Themes\Concerns\RendersFlashDeals;
use App\Http\Controllers\Themes\Concerns\RendersHomePage;
use App\Http\Controllers\Themes\Concerns\RendersProduct;
use App\Http\Controllers\Themes\Concerns\RendersStandalonePage;

/**
 * Serves the pages of a theme that ships templates but no routes or controllers of
 * its own, which is what a small theme installed from a zip often is. It belongs
 * to no theme, so such a site never runs another theme's code.
 *
 * Picked by Themes::useActiveThemeRoute(), and only for a page the active theme
 * has a template for.
 */
class SharedThemeController extends ThemeController
{
    use RendersAccount;
    use RendersBlog;
    use RendersCareers;
    use RendersCart;
    use RendersCatalog;
    use RendersFlashDeals;
    use RendersHomePage;
    use RendersProduct;
    use RendersStandalonePage;
}
