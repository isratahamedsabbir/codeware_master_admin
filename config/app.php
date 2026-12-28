<?php

$siteUrl = (string) env('APP_URL', 'http://localhost');
$siteHost = parse_url($siteUrl, PHP_URL_HOST) ?: 'localhost';
$siteScheme = parse_url($siteUrl, PHP_URL_SCHEME) ?: 'http';

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    'version' => env('APP_VERSION', '1.0.0'),

    'frontend_url' => env('FRONTEND_URL', env('APP_URL')),

    // Optional path segment inserted between the frontend URL and a product's
    // slug when building its admin Preview link — e.g. 'product' turns
    // {frontend_url}/{slug} into {frontend_url}/product/{slug}. Blank by
    // default, since the frontend's real route for a product isn't decided
    // yet — see Products\Index::saveFrontendUrl().
    'frontend_product_path' => env('FRONTEND_PRODUCT_PATH', ''),

    // Same idea as frontend_product_path, but for a standalone Page's (type =
    // 'page') admin Preview link — see Pages\Index::saveFrontendUrl().
    'frontend_page_path' => env('FRONTEND_PAGE_PATH', ''),

    // Same idea again, but for a blog Post's admin Preview link — see
    // Posts\Index::saveFrontendUrl().
    'frontend_post_path' => env('FRONTEND_POST_PATH', ''),

    /*
    |--------------------------------------------------------------------------
    | Panel Domains
    |--------------------------------------------------------------------------
    |
    | The admin panel, dealer portal, delivery portal and REST API each live on
    | their own host. The real values are kept in the `domains` table (Admin →
    | Domains) and laid over these at boot by App\Support\Domains. What follows
    | is only the default for a blank row: a subdomain of APP_URL.
    |
    */

    'dealer_host' => 'dealer.'.$siteHost,
    'dealer_url' => $siteScheme.'://dealer.'.$siteHost,

    'delivery_host' => 'deliveryboy.'.$siteHost,
    'delivery_url' => $siteScheme.'://deliveryboy.'.$siteHost,

    'api_host' => 'api.'.$siteHost,
    'api_url' => $siteScheme.'://api.'.$siteHost,

    'admin_host' => 'admin.'.$siteHost,
    'admin_url' => $siteScheme.'://admin.'.$siteHost,

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Display Timezone
    |--------------------------------------------------------------------------
    |
    | Dates are always stored and computed internally in the timezone above
    | (UTC). This is the fallback timezone used to *display* dates to users
    | before an admin picks one in Settings — see the "timezone" setting and
    | the display_timezone() helper (app/Support/helpers.php).
    |
    */

    'display_timezone' => env('DISPLAY_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
