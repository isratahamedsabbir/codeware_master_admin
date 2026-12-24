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

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/home', [HomeController::class, 'home']);

Route::middleware('feature:blog')->group(function () {
    Route::get('/blog', [BlogController::class, 'blog'])->name('blog');
    Route::get('/blog/{slug}', [BlogController::class, 'post'])->name('blog.post');
});
