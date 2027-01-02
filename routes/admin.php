<?php

use App\Http\Controllers\Admin\ChunkedUploadController;
use App\Http\Controllers\Admin\DataTransferDownloadController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FileManagerController;
use App\Http\Controllers\Admin\ResumeDownloadController;
use App\Http\Controllers\Admin\UserCardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosReportController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarrantyController;
use App\Http\Middleware\EnsureAdminPermission;
use App\Livewire\Admin\About;
use App\Livewire\Admin\Advance\Backup;
use App\Livewire\Admin\Advance\Calendar;
use App\Livewire\Admin\Advance\ImageEditor;
use App\Livewire\Admin\Advance\JsonFormatter;
use App\Livewire\Admin\Advance\PasswordGenerator;
use App\Livewire\Admin\Advance\Robots;
use App\Livewire\Admin\Advance\Sitemap;
use App\Livewire\Admin\Advance\TextCleaner;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Careers\Applications;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DeveloperGuide;
use App\Livewire\Admin\Orders\Pos;
use App\Livewire\Admin\Orders\Show;
use App\Livewire\Admin\Portfolio\CaseStudiesIndex;
use App\Livewire\Admin\Portfolio\CaseStudyForm;
use App\Livewire\Admin\Portfolio\ProjectForm;
use App\Livewire\Admin\Portfolio\ProjectsIndex;
use App\Livewire\Admin\Posts\Form;
use App\Livewire\Admin\Posts\Index;
use App\Livewire\Admin\Profile;
use App\Livewire\Admin\ThemeSettings\Edit;
use App\Livewire\Admin\ThemeSettings\Editor;
use App\Livewire\Security\MfaRequired;
use App\Services\Export\CategoryCsvExporter;
use App\Services\Export\ContactCsvExporter;
use App\Services\Export\CountryCsvExporter;
use App\Services\Export\CouponCsvExporter;
use App\Services\Export\DistrictCsvExporter;
use App\Services\Export\DivisionCsvExporter;
use App\Services\Export\OrderCsvExporter;
use App\Services\Export\PageCsvExporter;
use App\Services\Export\PostCsvExporter;
use App\Services\Export\ProductAttributeCsvExporter;
use App\Services\Export\ProductBrandCsvExporter;
use App\Services\Export\ProductCsvExporter;
use App\Services\Export\ProductDealerCsvExporter;
use App\Services\Export\ServiceCsvExporter;
use App\Services\Export\ShippingMethodCsvExporter;
use App\Services\Export\SubscriberCsvExporter;
use App\Services\Export\TagCsvExporter;
use App\Services\Export\UpazilaCsvExporter;
use App\Support\SiteEditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// The panel's own login — deliberately not Fortify's shared one (which lives
// on the main host), so the panel is a fully separate app rather than a gated
// area behind the public site's login. Session cookies are host-only (see
// .env's SESSION_DOMAIN), so this is a different session from a frontend
// login on the main host.
Route::get('/login', Login::class)->name('login');

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('admin.login');
})->middleware('auth')->name('logout');

// Forced MFA enrolment — the screen App\Http\Middleware\EnsureMfaEnforced sends
// an account to when the admin policy is on and it has no second factor yet.
//
// Behind 'auth' and 'admin' but NOT behind 'mfa', which is the entire point:
// the whole screen is a dead end until a factor exists, so enforcing on it would
// make the policy unsatisfiable.
Route::get('/mfa-required', MfaRequired::class)
    ->middleware(['auth', 'admin'])
    ->name('mfa.required');

// Everything below is the real admin panel: authenticated, behind the
// access-admin gate (AdminMiddleware) and the activity tracker. The middleware
// lives here (not in bootstrap/app.php) so the /login and /logout routes above
// stay open.
//
// 'mfa' is last and deliberate: it only ever sees a request that has already
// passed 'auth' and 'admin', which is what lets it decide whether *this* account
// has a second factor (App\Support\Mfa::audiencesFor). It sits outside the group
// below because the enrolment screen it redirects to has to answer while
// enforcement is on.
Route::middleware(['auth', 'admin', 'activity-log', 'default-password', 'mfa', EnsureAdminPermission::class])->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    // A finished export, or an import's failed rows. Owner only.
    Route::get('/data-transfers/{transfer}/download', DataTransferDownloadController::class)->name('data-transfers.download');

    // Profile — also where the MFA panel lives, so it is deliberately allowed
    // through by EnsureMfaEnforced even while a policy is unsatisfied.
    Route::get('/profile', Profile::class)->name('profile');

    // Developer Guide — the panel's own documentation: how plugins and themes
    // are built and used, how features and settings work, and how Pages, their
    // inner content and the rest of the CMS fit together. Reachable by every admin
    // role; only the "developer-guide" feature toggle can turn it off (which also
    // drops every help link that points into it).
    Route::middleware('feature:developer-guide')->group(function () {
        Route::get('/developer-guide', DeveloperGuide::class)->name('developer-guide');
    });

    // About — company info, reachable by every admin role; only the "about" feature toggle can turn it off
    Route::middleware('feature:about')->group(function () {
        Route::get('/about', About::class)->name('about');
    });

    // Posts — the "blog" feature. Post Categories and Tags moved out to the
    // shared Categories/Tags screens (feature:taxonomy below) since both are now
    // used by Products too, not just Blog.
    Route::middleware('feature:blog')->group(function () {
        Route::get('/posts', Index::class)->name('posts');
        Route::get('/posts/export', ExportController::class)->defaults('exporter', PostCsvExporter::class)->name('posts.export');
        Route::get('/posts/create', Form::class)->name('posts.create');
        Route::get('/posts/{id}/edit', Form::class)->name('posts.edit');
    });

    // Categories (Product + Post, one shared screen — pick a type when creating) —
    // reachable regardless of whether Blog or Products is the one currently in use.
    // Its own feature toggle, separate from Tags.
    Route::middleware('feature:categories')->group(function () {
        Route::get('/categories', App\Livewire\Admin\Categories\Index::class)->name('categories');
        Route::get('/categories/export', ExportController::class)->defaults('exporter', CategoryCsvExporter::class)->name('categories.export');
        Route::get('/categories/create', App\Livewire\Admin\Categories\Form::class)->name('categories.create');
        Route::get('/categories/{id}/edit', App\Livewire\Admin\Categories\Form::class)->name('categories.edit');
    });

    // Tags (shared the same way as Categories) — its own feature toggle, separate
    // from Categories.
    Route::middleware('feature:tags')->group(function () {
        Route::get('/tags', App\Livewire\Admin\Tags\Form::class)->name('tags');
        Route::get('/tags/export', ExportController::class)->defaults('exporter', TagCsvExporter::class)->name('tags.export');
        Route::get('/tags/create', App\Livewire\Admin\Tags\Form::class)->name('tags.create');
        Route::get('/tags/{id}/edit', App\Livewire\Admin\Tags\Form::class)->name('tags.edit');
    });

    // Pages
    Route::middleware('feature:pages')->group(function () {
        Route::get('/pages', App\Livewire\Admin\Pages\Index::class)->name('pages');
        Route::get('/pages/export', ExportController::class)->defaults('exporter', PageCsvExporter::class)->name('pages.export');
        Route::get('/pages/create', App\Livewire\Admin\Pages\Form::class)->name('pages.create');
        Route::get('/pages/{id}/edit', App\Livewire\Admin\Pages\Form::class)->name('pages.edit');

    });

    // CMS — freeform titles/descriptions/buttons/cards/images sections, always scoped
    // to one Page (reached from that page's row on the Pages screen, never standalone)
    Route::middleware('feature:cms')->group(function () {
        Route::get('/pages/{pageId}/cms', App\Livewire\Admin\Cms\Index::class)->name('cms');
        Route::get('/pages/{pageId}/cms/create', App\Livewire\Admin\Cms\Form::class)->name('cms.create');
        Route::get('/pages/{pageId}/cms/{id}/edit', App\Livewire\Admin\Cms\Form::class)->name('cms.edit');
    });

    // Portfolio content (projects, experience, skills, testimonials, education,
    // certifications) has no admin screens of its own: it is all key/value lists
    // declared by the active theme's settings.blade.php and edited on the single
    // Theme Settings screen above, so there is nothing to route here.

    // Media Library (content — Staff included)
    Route::middleware('feature:media-library')->group(function () {
        Route::get('/media-library', App\Livewire\Admin\MediaLibrary\Index::class)->name('media-library');
    });

    // Chunked upload — shared by the standalone Media Library page and the
    // picker modal (both reachable regardless of feature:media-library, since
    // the picker is used to pick images for products/categories/etc. even when
    // that feature is off), so it isn't nested under the group above.
    Route::post('/media-library/chunk-upload', [ChunkedUploadController::class, 'store'])
        ->name('media-library.chunk-upload');

    // Chat — every registered user can 1-on-1 chat with any other registered user
    Route::middleware('feature:chat')->group(function () {
        Route::get('/chat/{recipient?}', App\Livewire\Admin\Chat\Index::class)->name('chat');
    });

    // Settings & Email Templates — Admin/Super Admin only, not Staff
    Route::middleware('can:access-admin-system')->group(function () {
        Route::get('/settings', App\Livewire\Admin\Settings\Index::class)->name('settings');
        // Theme Settings — its own screen (under Library & Settings) for the active
        // theme's settings (site_theme plus homepage copy/imagery), separate from
        // the general Settings page.
        Route::middleware('feature:theme-settings')->group(function () {
            Route::get('/theme-settings', App\Livewire\Admin\ThemeSettings\Index::class)->name('theme-settings');
            Route::get('/theme-settings/{slug}', Edit::class)->where('slug', '[A-Za-z0-9_-]+')->name('theme-settings.edit');
            // The page editor the storefront's on-site editor frames (see App\Support\SiteEditor).
            Route::get('/theme-settings/{slug}/editor', Editor::class)->where('slug', '[A-Za-z0-9_-]+')->name('theme-settings.editor');
            // The Media Library picker, framed by the storefront's on-site editor to choose an image.
            Route::view('/site-editor/media-picker', 'site-editor.media-picker')->name('site-editor.media-picker');
            // Site Design → open the live site in editing mode.
            Route::get('/theme-settings/{slug}/design', fn () => redirect()->away(SiteEditor::enterUrl()))->where('slug', '[A-Za-z0-9_-]+')->middleware('can:access-admin-system')->name('theme-settings.design');
        });
        Route::middleware('feature:domains')->get('/domains', App\Livewire\Admin\Domains\Index::class)->name('domains');
        Route::get('/seo', App\Livewire\Admin\Seo\Index::class)->name('seo');
        Route::get('/social', App\Livewire\Admin\Social\Index::class)->name('social');
        Route::get('/mobile-apps', App\Livewire\Admin\MobileApps\Index::class)->name('mobile-apps');
        Route::middleware('feature:payment-gateways')->get('/payment-gateways', App\Livewire\Admin\PaymentGateways\Index::class)->name('payment-gateways');
        // CRM — connection, sync directions and log (see App\Support\Crm).
        Route::middleware('feature:crm')->get('/crm', App\Livewire\Admin\Crm\Index::class)->name('crm');
        Route::get('/features', App\Livewire\Admin\Features\Index::class)->name('features');

        // Log viewer (every file in storage/logs — laravel, orders…). Not behind the
        // Developer Tools feature: finding out why an order or payment went missing
        // must not depend on that switch.
        Route::get('/logs', App\Livewire\Admin\Logs\Index::class)->name('logs');

        Route::middleware('feature:env')->group(function () {
            // Route name stays 'admin.env' — saved menu items reference it (see MenuItem).
            Route::get('/developer-tools', App\Livewire\Admin\Env\Index::class)->name('env');
            // Old path — keeps bookmarks and /env#KEY deep links working.
            Route::redirect('/env', '/developer-tools', 301);
        });

        // Plugins — Plugin Settings (install / activate / remove) and the per-plugin
        // screen each active plugin renders from its own index.blade.php. The
        // settings route is registered first so /plugins/settings is never read
        // as a plugin slug. See App\Support\Plugins.
        Route::middleware('feature:plugins')->group(function () {
            Route::get('/plugins/settings', App\Livewire\Admin\Plugins\Index::class)->name('plugin-settings');
            Route::get('/plugins/{slug}', App\Livewire\Admin\Plugins\Show::class)->name('plugins.show');
        });

        Route::middleware('feature:email-templates')->group(function () {
            Route::get('/email-templates', App\Livewire\Admin\EmailTemplates\Index::class)->name('email-templates');
        });
    });

    // Products — Product Categories moved out to the shared Categories screen
    // (feature:taxonomy above).
    Route::middleware('feature:products')->group(function () {
        Route::get('/products', App\Livewire\Admin\Products\Index::class)->name('products');
        Route::get('/products/export', ExportController::class)->defaults('exporter', ProductCsvExporter::class)->name('products.export');
        Route::get('/products/create', App\Livewire\Admin\Products\Form::class)->name('products.create');
        Route::get('/products/{id}', App\Livewire\Admin\Products\Show::class)->name('products.show');
        Route::get('/products/{id}/edit', App\Livewire\Admin\Products\Form::class)->name('products.edit');
        Route::get('/products/{id}/label', [ProductLabelController::class, 'download'])->name('products.label');

        Route::middleware('feature:inventory')->group(function () {
            Route::get('/inventory', App\Livewire\Admin\Inventory\Index::class)->name('inventory');
        });

        Route::middleware('feature:attributes')->group(function () {
            Route::get('/product-attributes', App\Livewire\Admin\ProductAttributes\Index::class)->name('product-attributes');
            Route::get('/product-attributes/export', ExportController::class)->defaults('exporter', ProductAttributeCsvExporter::class)->name('product-attributes.export');
            Route::get('/product-attributes/create', App\Livewire\Admin\ProductAttributes\Form::class)->name('product-attributes.create');
            Route::get('/product-attributes/{id}/edit', App\Livewire\Admin\ProductAttributes\Form::class)->name('product-attributes.edit');
        });

        Route::get('/product-dealers', App\Livewire\Admin\ProductDealers\Index::class)->name('product-dealers');
        Route::get('/product-dealers/export', ExportController::class)->defaults('exporter', ProductDealerCsvExporter::class)->name('product-dealers.export');
        Route::get('/product-dealers/create', App\Livewire\Admin\ProductDealers\Form::class)->name('product-dealers.create');
        Route::get('/product-dealers/{id}/edit', App\Livewire\Admin\ProductDealers\Form::class)->name('product-dealers.edit');
    });

    // Types — the product/post split that Categories, Tags and Brands each pick
    // one of. Listed first in the Taxonomy group because the other three are
    // meaningless without it, and behind its own toggle so a deployment that
    // has no taxonomy at all can drop the vocabulary along with it.
    Route::middleware('feature:types')->group(function () {
        Route::get('/types', App\Livewire\Admin\Types\Form::class)->name('types');
        Route::get('/types/create', App\Livewire\Admin\Types\Form::class)->name('types.create');
        Route::get('/types/{id}/edit', App\Livewire\Admin\Types\Form::class)->name('types.edit');
    });

    // Groups — named groups filed under a Type, managed like Categories. The
    // Media Library files gallery images into the Gallery-type groups.
    Route::middleware('feature:groups')->group(function () {
        Route::get('/groups', App\Livewire\Admin\Groups\Form::class)->name('groups');
        Route::get('/groups/create', App\Livewire\Admin\Groups\Form::class)->name('groups.create');
        Route::get('/groups/{id}/edit', App\Livewire\Admin\Groups\Form::class)->name('groups.edit');
    });

    // Brands — its own feature toggle, separate from Products; also its own
    // top-level sidebar item rather than nested under Products (see AdminMenuSeeder).
    Route::middleware('feature:brands')->group(function () {
        Route::get('/product-brands', App\Livewire\Admin\ProductBrands\Index::class)->name('product-brands');
        Route::get('/product-brands/export', ExportController::class)->defaults('exporter', ProductBrandCsvExporter::class)->name('product-brands.export');
        Route::get('/product-brands/create', App\Livewire\Admin\ProductBrands\Form::class)->name('product-brands.create');
        Route::get('/product-brands/{id}/edit', App\Livewire\Admin\ProductBrands\Form::class)->name('product-brands.edit');
    });

    // Portfolio — projects and case studies (shown by the company portfolio theme).
    Route::middleware('feature:portfolio')->prefix('portfolio')->group(function () {
        Route::get('/projects', ProjectsIndex::class)->name('portfolio.projects');
        Route::get('/projects/create', ProjectForm::class)->name('portfolio.projects.create');
        Route::get('/projects/{id}/edit', ProjectForm::class)->whereNumber('id')->name('portfolio.projects.edit');

        Route::get('/case-studies', CaseStudiesIndex::class)->name('portfolio.case-studies');
        Route::get('/case-studies/create', CaseStudyForm::class)->name('portfolio.case-studies.create');
        Route::get('/case-studies/{id}/edit', CaseStudyForm::class)->whereNumber('id')->name('portfolio.case-studies.edit');
    });

    // Services — its own feature toggle, separate from Products.
    Route::middleware('feature:services')->group(function () {
        Route::get('/services', App\Livewire\Admin\Services\Index::class)->name('services');
        Route::get('/services/export', ExportController::class)->defaults('exporter', ServiceCsvExporter::class)->name('services.export');
        Route::get('/services/create', App\Livewire\Admin\Services\Form::class)->name('services.create');
        Route::get('/services/{id}/edit', App\Livewire\Admin\Services\Form::class)->name('services.edit');

        // Bookings — the requests sent from a service card on the storefront.
        // Behind the same toggle as Services on purpose: a site with the Services
        // feature off has no service cards, so it cannot receive a booking, and an
        // empty inbox behind a dead-end nav item is just a broken link. No create
        // route, because a booking is a visitor's message rather than authored
        // content — see App\Livewire\Admin\Bookings\Index.
        // Own toggle (child of Services): the inbox and the storefront request form
        // can be hidden while Services itself stays on.
        Route::middleware('feature:bookings')->group(function () {
            Route::get('/bookings', App\Livewire\Admin\Bookings\Index::class)->name('bookings');
        });
    });

    // Advertisements — its own feature toggle; one active banner shows beside
    // the storefront product description/specifications section.
    // Careers — job posts shown on the storefront Careers page, and the applications they receive.
    Route::middleware('feature:careers')->group(function () {
        Route::get('/careers', App\Livewire\Admin\Careers\Index::class)->name('careers');
        Route::get('/career-applications', Applications::class)->name('career-applications');
        Route::get('/career-applications/{id}/resume', ResumeDownloadController::class)->name('career-applications.resume');
    });

    Route::middleware('feature:advertisements')->group(function () {
        Route::get('/advertisements', App\Livewire\Admin\Advertisements\Index::class)->name('advertisements');
        Route::get('/advertisements/create', App\Livewire\Admin\Advertisements\Form::class)->name('advertisements.create');
        Route::get('/advertisements/{id}/edit', App\Livewire\Admin\Advertisements\Form::class)->name('advertisements.edit');
    });

    // Shop and inbox screens — each opens with its own permissions (AdminAccess::SECTIONS).

    // Contacts (read-only)
    Route::middleware('feature:contacts')->group(function () {
        Route::get('/contacts', App\Livewire\Admin\Contacts\Index::class)->name('contacts');
        Route::get('/contacts/export', ExportController::class)->defaults('exporter', ContactCsvExporter::class)->name('contacts.export');
    });

    // Comments — moderation only, no create form (comments are customer-authored).
    Route::middleware('feature:comments')->group(function () {
        Route::get('/comments', App\Livewire\Admin\Comments\Index::class)->name('comments');
    });

    // Reviews — moderation only, no create form (reviews are customer-authored).
    Route::middleware('feature:reviews')->group(function () {
        Route::get('/reviews', App\Livewire\Admin\Reviews\Index::class)->name('reviews');
    });

    // Newsletter Subscribers
    Route::middleware('feature:newsletter')->group(function () {
        Route::get('/subscribers', App\Livewire\Admin\Subscribers\Index::class)->name('subscribers');
        Route::get('/subscribers/export', ExportController::class)->defaults('exporter', SubscriberCsvExporter::class)->name('subscribers.export');
    });

    // Users. The list and the history also open with "view customers", cut down to
    // customer accounts; the form and the card stay admin-only (AdminAccess::SCREENS).
    Route::middleware('feature:access-control')->group(function () {
        Route::get('/users', App\Livewire\Admin\Users\Index::class)->name('users');
        Route::get('/users/create', App\Livewire\Admin\Users\Form::class)->name('users.create');
        Route::get('/users/{id}/edit', App\Livewire\Admin\Users\Form::class)->name('users.edit');
        Route::get('/users/{user}', App\Livewire\Admin\Users\Show::class)->name('users.show');
        Route::get('/users/{user}/card', [UserCardController::class, 'show'])->name('users.card');
        Route::get('/users/{user}/card/download', [UserCardController::class, 'download'])->name('users.card.download');
    });

    // Orders, Reports & Coupons
    Route::middleware('feature:orders')->group(function () {
        Route::get('/orders', App\Livewire\Admin\Orders\Index::class)->name('orders');
        Route::get('/orders/export', ExportController::class)->defaults('exporter', OrderCsvExporter::class)->name('orders.export');
        Route::get('/orders/pos', Pos::class)->name('orders.pos');
        Route::get('/orders/pos/shifts/{shift}', [PosReportController::class, 'zreport'])->name('orders.pos.shift');
        Route::get('/orders/{order}/receipt', [PosReportController::class, 'receipt'])->name('orders.receipt');
        Route::get('/orders/{id}', Show::class)->name('orders.show');
        Route::get('/orders/{order}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');
        Route::get('/orders/{order}/invoice/download', [InvoiceController::class, 'download'])->name('orders.invoice.download');
        Route::get('/orders/{order}/address', [InvoiceController::class, 'address'])->name('orders.address');
        Route::get('/orders/{order}/warranty', [WarrantyController::class, 'adminDownload'])->name('orders.warranty');

        // One URL per kind of report (/reports/orders, later /reports/bookings…).
        // The bare /reports keeps working for old bookmarks.
        Route::redirect('/reports', '/reports/orders')->name('reports');
        Route::get('/reports/orders', App\Livewire\Admin\Reports\Index::class)->name('reports.orders');
        Route::get('/reports/orders/export', ExportController::class)->defaults('exporter', OrderCsvExporter::class)->name('reports.orders.export');

        Route::get('/coupons', App\Livewire\Admin\Coupons\Index::class)->name('coupons');
        Route::get('/coupons/export', ExportController::class)->defaults('exporter', CouponCsvExporter::class)->name('coupons.export');
        Route::get('/coupons/create', App\Livewire\Admin\Coupons\Form::class)->name('coupons.create');
        Route::get('/coupons/{id}/edit', App\Livewire\Admin\Coupons\Form::class)->name('coupons.edit');

        Route::get('/shipping-methods', App\Livewire\Admin\ShippingMethods\Index::class)->name('shipping-methods');
        Route::get('/shipping-methods/export', ExportController::class)->defaults('exporter', ShippingMethodCsvExporter::class)->name('shipping-methods.export');
        Route::get('/shipping-methods/create', App\Livewire\Admin\ShippingMethods\Form::class)->name('shipping-methods.create');
        Route::get('/shipping-methods/{id}/edit', App\Livewire\Admin\ShippingMethods\Form::class)->name('shipping-methods.edit');
    });

    // Discounts
    Route::middleware('feature:discounts')->group(function () {
        Route::get('/discounts', App\Livewire\Admin\Discounts\Index::class)->name('discounts');
        Route::get('/discounts/create', App\Livewire\Admin\Discounts\Form::class)->name('discounts.create');
        Route::get('/discounts/{id}/edit', App\Livewire\Admin\Discounts\Form::class)->name('discounts.edit');
    });

    // Flash Deals — time-boxed sales; the storefront page and public API read the live ones
    Route::middleware('feature:flash-deals')->group(function () {
        Route::get('/flash-deals', App\Livewire\Admin\FlashDeals\Index::class)->name('flash-deals');
        Route::get('/flash-deals/create', App\Livewire\Admin\FlashDeals\Form::class)->name('flash-deals.create');
        Route::get('/flash-deals/{id}/edit', App\Livewire\Admin\FlashDeals\Form::class)->name('flash-deals.edit');
    });

    // Gift Vouchers — the voucher products and the record of vouchers actually
    // sold. Its own feature toggle (see App\Support\Features).
    Route::middleware('feature:vouchers')->group(function () {
        Route::get('/vouchers', App\Livewire\Admin\Vouchers\Index::class)->name('vouchers');
        Route::get('/vouchers/create', App\Livewire\Admin\Vouchers\Form::class)->name('vouchers.create');
        Route::get('/vouchers/{id}/edit', App\Livewire\Admin\Vouchers\Form::class)->name('vouchers.edit');

        Route::get('/voucher-purchases', App\Livewire\Admin\VoucherPurchases\Index::class)->name('voucher-purchases');
        Route::get('/voucher-purchases/{purchase}/view', [VoucherController::class, 'adminView'])->name('voucher-purchases.view');
        Route::get('/voucher-purchases/{purchase}/download', [VoucherController::class, 'adminDownload'])->name('voucher-purchases.download');
    });

    // System-only screens — Admin/Super Admin only, not Staff (see access-admin-system gate)
    Route::middleware('can:access-admin-system')->group(function () {
        // Roles & Permissions — the "access-control" feature
        Route::middleware('feature:access-control')->group(function () {
            Route::get('/roles', App\Livewire\Admin\Roles\Index::class)->name('roles');
            Route::get('/roles/create', App\Livewire\Admin\Roles\Form::class)->name('roles.create');
            Route::get('/roles/{id}/edit', App\Livewire\Admin\Roles\Form::class)->name('roles.edit');
            Route::get('/permissions', App\Livewire\Admin\Permissions\Index::class)->name('permissions');
        });

        // Admin Activity History — the "audit-log" feature
        Route::middleware('feature:audit-log')->group(function () {
            Route::get('/history', App\Livewire\Admin\ActivityLogs\Index::class)->name('history');
        });

        // Localization
        Route::middleware('feature:localization')->group(function () {
            Route::get('/languages', App\Livewire\Admin\Languages\Index::class)->name('languages');
            Route::get('/languages/create', App\Livewire\Admin\Languages\Form::class)->name('languages.create');
            Route::get('/languages/{id}/edit', App\Livewire\Admin\Languages\Form::class)->name('languages.edit');
            Route::get('/translations', App\Livewire\Admin\Translations\Index::class)->name('translations');
        });

        // Menu
        Route::middleware('feature:menu')->group(function () {
            Route::get('/menu', App\Livewire\Admin\Menu\Index::class)->name('menu');
        });

        // Location — Country, State, Division, District (Zilla) & Upazila hierarchy —
        // the "location" feature
        Route::middleware('feature:location')->group(function () {
            Route::get('/countries', App\Livewire\Admin\Countries\Index::class)->name('countries');
            Route::get('/countries/export', ExportController::class)->defaults('exporter', CountryCsvExporter::class)->name('countries.export');
            Route::get('/countries/create', App\Livewire\Admin\Countries\Form::class)->name('countries.create');
            Route::get('/countries/{id}/edit', App\Livewire\Admin\Countries\Form::class)->name('countries.edit');

            Route::get('/divisions', App\Livewire\Admin\Divisions\Index::class)->name('divisions');
            Route::get('/divisions/export', ExportController::class)->defaults('exporter', DivisionCsvExporter::class)->name('divisions.export');
            Route::get('/divisions/create', App\Livewire\Admin\Divisions\Form::class)->name('divisions.create');
            Route::get('/divisions/{id}/edit', App\Livewire\Admin\Divisions\Form::class)->name('divisions.edit');

            Route::get('/districts', App\Livewire\Admin\Districts\Index::class)->name('districts');
            Route::get('/districts/export', ExportController::class)->defaults('exporter', DistrictCsvExporter::class)->name('districts.export');
            Route::get('/districts/create', App\Livewire\Admin\Districts\Form::class)->name('districts.create');
            Route::get('/districts/{id}/edit', App\Livewire\Admin\Districts\Form::class)->name('districts.edit');

            Route::get('/upazilas', App\Livewire\Admin\Upazilas\Index::class)->name('upazilas');
            Route::get('/upazilas/export', ExportController::class)->defaults('exporter', UpazilaCsvExporter::class)->name('upazilas.export');
            Route::get('/upazilas/create', App\Livewire\Admin\Upazilas\Form::class)->name('upazilas.create');
            Route::get('/upazilas/{id}/edit', App\Livewire\Admin\Upazilas\Form::class)->name('upazilas.edit');
        });

        // Advance — Sitemap & Robots.txt generation, and future advanced/technical tools
        Route::middleware('feature:advance')->group(function () {
            Route::get('/advance/sitemap', Sitemap::class)->name('advance.sitemap');
            Route::get('/advance/robots', Robots::class)->name('advance.robots');
            Route::get('/advance/backup', Backup::class)->name('advance.backup');

            // Small utilities — each has its own toggle and starts off.
            Route::middleware('feature:password-generator')->get('/advance/password-generator', PasswordGenerator::class)->name('advance.password-generator');
            Route::middleware('feature:json-formatter')->get('/advance/json-formatter', JsonFormatter::class)->name('advance.json-formatter');
            Route::middleware('feature:text-cleaner')->get('/advance/text-cleaner', TextCleaner::class)->name('advance.text-cleaner');
            Route::middleware('feature:calendar')->get('/advance/calendar', Calendar::class)->name('advance.calendar');
            Route::middleware('feature:image-editor')->get('/advance/image-editor', ImageEditor::class)->name('advance.image-editor');
        });
    });

    // File Manager
    Route::middleware(['can:view-file-manager', 'feature:file-manager'])->group(function () {
        Route::get('/file-manager', App\Livewire\Admin\FileManager\Index::class)->name('file-manager');
        Route::get('/file-manager/raw', [FileManagerController::class, 'raw'])->name('file-manager.raw');
        Route::get('/file-manager/download-zip', [FileManagerController::class, 'downloadZip'])->name('file-manager.download-zip');
    });
});
