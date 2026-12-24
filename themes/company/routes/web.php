<?php

/*
 * The storefront routes of the "company" theme: a one-page company site plus the
 * blog (news). Its nav is section anchors ("#services", "#work", ...) into the
 * home page, so /about or /shop are not this theme's routes and get its own 404.
 *
 * Route names shared with the other themes (`home`, `blog`, `blog.post`) mean the
 * same method + URI everywhere; see themes/default/routes/web.php.
 */

use Illuminate\Support\Facades\Route;
use Themes\Company\Controllers\BlogController;
use Themes\Company\Controllers\HomeController;
use Themes\Company\Controllers\PortfolioController;

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/home', [HomeController::class, 'home']);

Route::middleware('feature:blog')->group(function () {
    Route::get('/blog', [BlogController::class, 'blog'])->name('blog');
    Route::get('/blog/{slug}', [BlogController::class, 'post'])->name('blog.post');
});

// Projects and case studies (Admin → Portfolio). The names are unique to this
// theme and not in Themes::ROUTE_TEMPLATES, so PortfolioController checks for the
// templates itself — on another theme these URLs are 404s.
Route::get('/projects', [PortfolioController::class, 'projects'])->name('portfolio.projects');
Route::get('/projects/{slug}', [PortfolioController::class, 'project'])->name('portfolio.project');
Route::get('/case-studies', [PortfolioController::class, 'caseStudies'])->name('portfolio.case-studies');
Route::get('/case-studies/{slug}', [PortfolioController::class, 'caseStudy'])->name('portfolio.case-study');
