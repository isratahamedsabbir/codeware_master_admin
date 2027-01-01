<?php

/*
 * The system's own web routes — the plumbing every theme shares.
 *
 * The storefront's public pages are NOT here: each theme owns its routes in
 * themes/{slug}/routes/web.php, and only the active theme's pages answer (see the
 * bottom of this file). So `/shop` is a route on an ecommerce site and a 404 on
 * a portfolio one, decided by whether the active theme can serve the page rather
 * than by a controller discovering the theme has no template for it. Everything
 * left here is either not a themed page (a signed invoice link, the /admin
 * bounce, /token) or belongs to a host with its own route file (see
 * bootstrap/app.php).
 */

use App\Http\Controllers\Auth\PasswordResetOtpController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Auth\TwoFactorEmailOtpController;
use App\Http\Controllers\Auth\TwoFactorPasskeyController;
use App\Http\Controllers\ChatWidgetFragmentController;
use App\Http\Controllers\DigitalDownloadController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PopupSubscribeController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Themes\SlugController;
use App\Http\Controllers\UserDocumentController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarrantyController;
use App\Models\Setting;
use App\Support\HomeAdSlots;
use App\Support\Seo\Sitemap;
use App\Support\SiteEditor;
use App\Support\Themes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Password reset, by emailed code rather than by Fortify's token link. The
// feature is off in config/fortify.php, so Fortify registers none of these names
// and taking them here keeps every existing reference — the themed pages, the
// storefront's own links — pointing at the same routes as before.
//
// Guest-only in the sense that a reset is for someone who can't get in: someone
// already signed in has nothing to reset, and a fresh code would be a way to
// change the password of the account they're already using. Throttled like the
// login it protects, since both are guesses at a secret over an open endpoint.
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetOtpController::class, 'create'])->name('password.request');
    Route::get('/verify-code', [PasswordResetOtpController::class, 'verifyForm'])->name('password.verify');
    Route::get('/reset-password', [PasswordResetOtpController::class, 'resetForm'])->name('password.reset');

    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/forgot-password', [PasswordResetOtpController::class, 'store'])
            // A second limit, counting codes per address+IP per hour rather than
            // requests per minute. The burst throttle above turns away a script;
            // this one is what stops the resend button being held down all
            // afternoon, and it is the limit that keeps arriving mail to one
            // inbox down to a few an hour. OtpService counts the same number
            // against the address itself, which is what survives a change of IP.
            ->middleware('throttle:otp-request')
            ->name('password.email');
        Route::post('/verify-code', [PasswordResetOtpController::class, 'verify'])->name('password.verify.check');
        Route::post('/reset-password', [PasswordResetOtpController::class, 'reset'])->name('password.update');
    });
});

// Google/Facebook sign-in for the storefront. Domainless like Fortify's own
// /login, so it answers on whichever storefront host the visitor is on.
Route::middleware('guest')->prefix('auth')->group(function () {
    Route::get('/{provider}/redirect', [SocialLoginController::class, 'redirect'])
        ->where('provider', 'google|facebook')->name('social.redirect');
    Route::get('/{provider}/callback', [SocialLoginController::class, 'callback'])
        ->where('provider', 'google|facebook')->name('social.callback');
});

// Public, signed invoice links — what the invoice QR code and "Download PDF"
// button point to, so a customer can view/print/download without logging in.
// Deliberately not theme-scoped: these render invoices.show / vouchers.show,
// which are the same on every theme, and a voucher bought on the ecommerce site
// has to stay redeemable through its link after the admin switches the site to
// a different theme.
// A bought digital product's files (PDF, Word, video) — signed-in buyers only.
// Not theme-scoped, for the same reason as the invoice links: every theme's
// account page points here.
Route::middleware('auth')->whereNumber(['product', 'file'])->group(function () {
    Route::get('/downloads/{product}/{file}', [DigitalDownloadController::class, 'download'])->name('downloads.file');
    Route::get('/downloads/{product}/{file}/view', [DigitalDownloadController::class, 'view'])->name('downloads.view');
});

// Identity documents live on the private disk; the controller checks who is asking.
Route::middleware('auth')->get('/user-documents/{document}', [UserDocumentController::class, 'show'])
    ->whereNumber('document')->name('documents.show');

Route::middleware('signed')->group(function () {
    Route::get('/invoices/{order:order_number}', [InvoiceController::class, 'publicShow'])->name('invoices.public.show');
    Route::get('/invoices/{order:order_number}/download', [InvoiceController::class, 'publicDownload'])->name('invoices.public.download');
    Route::get('/invoices/{order:order_number}/warranty', [WarrantyController::class, 'signedDownload'])->name('invoices.public.warranty');

    Route::get('/vouchers/{voucher:code}', [VoucherController::class, 'publicShow'])->name('vouchers.public.show');
    Route::get('/vouchers/{voucher:code}/download', [VoucherController::class, 'publicDownload'])->name('vouchers.public.download');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // The admin panel moved onto its own host with its own login (see
    // bootstrap/app.php), so the post-login redirect points at that host. The
    // dealer portal likewise has its own separate login/session on its own
    // host (App\Livewire\Dealer\Auth\Login), and a session here never carries
    // over to either panel (host-only cookies, see .env's SESSION_DOMAIN).
    Route::get('dashboard', fn () => redirect(config('app.admin_url')))->name('dashboard');
});

// The admin panel is now `admin.codeware.test` (see bootstrap/app.php) — this
// catches old bookmarks and the frontend's "Admin" link, bouncing any
// /admin... path straight over there with its path intact. Deliberately
// outside auth: the admin host's own login decides access.
Route::get('/admin/{path?}', fn (?string $path = null) => $path
    ? redirect(rtrim(config('app.admin_url'), '/').'/'.ltrim($path, '/'))
    : redirect(config('app.admin_url')))
    ->where('path', '.*')
    ->name('admin.legacy');

// There is deliberately NO route here that mints a Sanctum token. That used to
// exist (`/token`, behind plain `auth`) and it was a privilege escalation: a
// customer session could exchange itself for a `['*']` token, which satisfies
// both `auth:sanctum` and the `can:access-admin` gate on every /api/v1/admin
// route - products, orders, media, settings, users, all of it.
//
// The Puck editor still needs a token to call back into the admin API, but it
// is minted where the caller has already been through the admin gate:
// App\Support\PuckEditor::token(), called from the Admin\{Pages,Posts,Products}
// Livewire screens. Keep it that way - anything that hands a token to a browser
// on a non-admin route has to hand out an ability narrower than '*'.

// The chat bubble's contents, fetched the first time somebody opens it. Not
// theme-scoped for the same reason the storefront's own pages are not: the
// bubble is the same component in every theme, and it has to keep working
// after the admin switches the site from one to another. See
// App\Http\Controllers\ChatWidgetFragmentController for why it exists at all.
Route::get('/chat-widget', ChatWidgetFragmentController::class)->name('chat-widget.fragment');

// The email-signup popup's form (Theme Settings → Popup), in every theme.
Route::post('/popup/subscribe', PopupSubscribeController::class)->middleware('throttle:10,1')->name('popup.subscribe');

/*
 * Answering the two-factor challenge with a passkey instead of a 6-digit code.
 *
 * Domainless for the same reason /two-factor-challenge is: each portal's login
 * parks `login.id` on its own host-scoped session (see App\Support\Mfa), so these
 * two have to answer on whichever host the challenge was started on — a
 * domain-scoped pair would strand every dealer and delivery sign-in.
 *
 * Throttled under the same 'two-factor' bucket Fortify's own challenge POST uses,
 * rather than the passkey registration bucket: this is a login-time guess at a
 * secret, keyed on the challenged account exactly as Fortify keys it.
 *
 * Guest-accessible by necessity — the account has not been authenticated yet,
 * that is the entire point — and safe to be, because the controller derives
 * everything from the session's login.id and never from the request body. See
 * App\Http\Controllers\Auth\TwoFactorPasskeyController.
 */
Route::middleware('throttle:two-factor')->group(function () {
    Route::get('/two-factor-challenge/passkey', [TwoFactorPasskeyController::class, 'options'])
        ->name('two-factor.passkey-options');

    Route::post('/two-factor-challenge/passkey', [TwoFactorPasskeyController::class, 'store'])
        ->name('two-factor.passkey-verify');

    // The same challenge answered with a code mailed to the account — see
    // App\Http\Controllers\Auth\TwoFactorEmailOtpController. Same bucket and same
    // domainless reasoning as the passkey pair above.
    Route::post('/two-factor-challenge/email-otp/send', [TwoFactorEmailOtpController::class, 'send'])
        ->name('two-factor.email-otp-send');

    Route::post('/two-factor-challenge/email-otp', [TwoFactorEmailOtpController::class, 'store'])
        ->name('two-factor.email-otp-verify');
});

require __DIR__.'/settings.php';

// Crawler-facing files, served from the application's own idea of its address
// (Seo\Url) rather than from a file dropped in public/ by hand. The static files
// that used to sit there are gone on purpose: the web server answers
// /robots.txt and /sitemap.xml off disk before Laravel is ever reached, so a
// stale copy in public/ would quietly win over these routes.
//
// Registered here rather than in a theme's route file, because the sitemap
// describes the site rather than one theme's presentation of it and has to
// keep answering when the active theme is a portfolio with no product or blog
// templates at all.
Route::get('/favicon.ico', function () {
    $favicon = Setting::get('favicon');

    if ($favicon) {
        if (filter_var($favicon, FILTER_VALIDATE_URL)) {
            return redirect()->away($favicon);
        }

        if (str_starts_with($favicon, '/')) {
            $path = public_path(ltrim($favicon, '/'));
            if (is_file($path)) {
                $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif',
                    'ico' => 'image/x-icon',
                    default => 'image/x-icon',
                };

                return response()->file($path, ['Content-Type' => $mime]);
            }
        }

        if (str_starts_with($favicon, 'storage/')) {
            $relative = ltrim(str_replace('storage/', '', $favicon), '/');
            $path = storage_path('app/public/'.$relative);
            if (is_file($path)) {
                $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif',
                    'ico' => 'image/x-icon',
                    default => 'image/x-icon',
                };

                return response()->file($path, ['Content-Type' => $mime]);
            }
        }

        $path = public_path($favicon);
        if (is_file($path)) {
            $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
                default => 'image/x-icon',
            };

            return response()->file($path, ['Content-Type' => $mime]);
        }

        $storagePath = storage_path('app/public/'.ltrim($favicon, '/'));
        if (is_file($storagePath)) {
            $mime = match (strtolower(pathinfo($storagePath, PATHINFO_EXTENSION))) {
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
                default => 'image/x-icon',
            };

            return response()->file($storagePath, ['Content-Type' => $mime]);
        }
    }

    $default = public_path('default/logo.png');
    if (is_file($default)) {
        return response()->file($default, ['Content-Type' => 'image/png']);
    }

    $path = public_path('favicon/favicon.ico');
    if (is_file($path)) {
        return response()->file($path, ['Content-Type' => 'image/x-icon']);
    }

    abort(404);
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/sitemap-{group}.xml', SitemapController::class)->whereIn('group', Sitemap::GROUPS)->name('sitemap.group');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// Uploaded media. Normally the web server serves /storage/* straight from the
// public/storage symlink and this route never runs; when a request does fall
// through to PHP (missing symlink, nginx/Cloudflare rules...) it is served here,
// with the X-Robots-Tag header static delivery can't add on its own.
Route::get('/storage/{path}', function (string $path) {
    $root = realpath(storage_path('app/public'));
    $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$path) : false;

    abort_unless($file && is_file($file) && str_starts_with($file, $root.DIRECTORY_SEPARATOR), 404);

    return response()->file($file, ['X-Robots-Tag' => 'index, follow']);
})->where('path', '.*')->name('storage.file');

// Every theme's storefront routes, one file per theme — but only the pages the
// active theme can actually serve answer. The 'theme' guard each file is wrapped
// in 404s a route whose page the active theme has no template for, so /shop is a
// portfolio site's not-found page even though the route exists. See
// App\Http\Middleware\EnsureActiveTheme for why the routes are all registered
// rather than only the active theme's file being loaded, and
// themes/default/routes/web.php for the one-file-per-theme rule.
//
// `Route::middleware(...)->group()` takes the file as its only argument (it's a
// RouteRegistrar, not the facade's own two-argument group()) and deliberately
// inherits this file's own `web` middleware group (applied by withRouting in
// bootstrap/app.php), so a theme's routes are session-cookie scoped,
// locale-resolved and block-checked like any other web route.
//
// 'referral' runs here rather than inside a theme's own route file so the
// ?ref= on a shared link is captured the moment it's opened, whichever page of
// the store that happens to be — the product page the link points at, or the
// home/shop/category page a visitor reaches it from. Only the shop ever reads
// it back (App\Services\OrderPlacement); on a theme with no cart it just sits
// in the session. It has to be part of this group, not a per-theme addition,
// because the loop is what already decides which theme owns the request.
//
// Themes share addresses, so registerRoutes() also records each theme's own
// controller per address and the active theme's is the one that runs.
Themes::registerRoutes();

// The bare /{slug} address: any page, product, category, post, brand, tag or job
// post answers at /its-slug, because every slug is unique across the one `slugs`
// table. A fallback rather than a `/{slug}` route on purpose: Laravel keys routes
// by method + URI, so a second `/{slug}` would silently replace the themes' own
// whitelisted `page` route. A fallback only runs when nothing else matched, so
// every real route (/login, /cart, /shop) always wins over a record that shares
// its name. Unnamed, so the 'theme' guard passes it through and the controller
// checks the active theme itself. See SlugController.
// On-site editor: the signed link the panel mints (App\Support\SiteEditor::enterUrl())
// switches this host's session into editing mode; /exit switches it off.
Route::get('/_site-editor/enter', function (Request $request) {
    abort_unless($request->hasValidSignature(), 403);
    SiteEditor::enter($request);

    return redirect('/');
})->name('site-editor.enter');
Route::post('/_site-editor/save', function (Request $request) {
    abort_unless(SiteEditor::active($request), 403);

    $data = $request->validate([
        'key' => ['required', 'string', 'max:120'],
        'row' => ['nullable', 'integer', 'min:0', 'max:500'],
        'field' => ['nullable', 'string', 'max:60'],
        'value' => ['nullable', 'string', 'max:5000'],
    ]);

    $saved = SiteEditor::save($data['key'], $data['row'] ?? null, $data['field'] ?? null, trim((string) ($data['value'] ?? '')));

    abort_if($saved === null, 422, 'That text cannot be edited here.');

    return response()->json(['saved' => $saved]);
})->name('site-editor.save');
Route::post('/_site-editor/row', function (Request $request) {
    abort_unless(SiteEditor::active($request), 403);

    $data = $request->validate([
        'key' => ['required', 'string', 'max:120'],
        'row' => ['nullable', 'integer', 'min:0', 'max:500'],
        'values' => ['nullable', 'array'],
        'delete' => ['nullable', 'boolean'],
    ]);

    $ok = SiteEditor::saveRow($data['key'], $data['row'] ?? null, $data['values'] ?? [], (bool) ($data['delete'] ?? false));

    abort_unless($ok, 422, 'That list cannot be changed here.');

    return response()->json(['saved' => true, 'rows' => SiteEditor::rowsOf(Themes::active(), $data['key'])]);
})->name('site-editor.row');
Route::get('/_site-editor/ads', function (Request $request) {
    abort_unless(SiteEditor::active($request), 403);

    return response()->json(['ads' => HomeAdSlots::choices()]);
})->name('site-editor.ads');
Route::post('/_site-editor/ad', function (Request $request) {
    abort_unless(SiteEditor::active($request), 403);

    $data = $request->validate([
        'slot' => ['required', 'integer', 'min:0', 'max:'.HomeAdSlots::PRODUCT_SLOT],
        'ad' => ['nullable', 'integer'],
    ]);

    abort_unless(HomeAdSlots::save($data['slot'], $data['ad'] ?? null), 422, 'That advertisement cannot be placed here.');

    return response()->json(['saved' => true]);
})->name('site-editor.ad');
Route::get('/_site-editor/exit', function (Request $request) {
    SiteEditor::leave($request);

    return redirect()->back(fallback: '/');
})->name('site-editor.exit');

Route::fallback(SlugController::class)->middleware('referral');
