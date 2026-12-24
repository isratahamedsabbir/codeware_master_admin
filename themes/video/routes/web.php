<?php

/*
 * The storefront routes of the "video" theme: a home grid, the video feed
 * (search + category chips) and the watch page. Every video is a Post with an
 * uploaded file (Posts → Video). No shop, cart or account routes.
 *
 * Route names shared with the other themes (`home`, `blog`, `blog.post`) mean
 * the same method + URI everywhere; see themes/default/routes/web.php.
 */

use Illuminate\Support\Facades\Route;
use Themes\Video\Controllers\BlogController;
use Themes\Video\Controllers\HomeController;
use Themes\Video\Controllers\StudioController;

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/home', [HomeController::class, 'home']);

Route::middleware('feature:blog')->group(function () {
    Route::get('/blog', [BlogController::class, 'blog'])->name('blog');
    Route::get('/blog/{slug}', [BlogController::class, 'post'])->name('blog.post');
});

// Creator area: signed-in users upload videos and follow their status, views and
// comments on their own channel page. The names are unique to this theme (and
// not in Themes::ROUTE_TEMPLATES), so StudioController refuses every other theme
// itself — see StudioController::ensureTheme().
Route::middleware('auth')->prefix('studio')->group(function () {
    Route::get('/', [StudioController::class, 'index'])->name('studio');
    Route::get('/upload', [StudioController::class, 'create'])->name('studio.upload');
    Route::post('/upload', [StudioController::class, 'store'])->name('studio.store');
    Route::get('/{post}/edit', [StudioController::class, 'edit'])->whereNumber('post')->name('studio.edit');
    Route::put('/{post}', [StudioController::class, 'update'])->whereNumber('post')->name('studio.update');
    Route::delete('/{post}', [StudioController::class, 'destroy'])->whereNumber('post')->name('studio.destroy');
});
