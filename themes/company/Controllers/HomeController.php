<?php

namespace Themes\Company\Controllers;

use App\Http\Controllers\Themes\Concerns\RendersHomePage;
use App\Http\Controllers\Themes\ThemeController;

class HomeController extends ThemeController
{
    use RendersHomePage;
}
