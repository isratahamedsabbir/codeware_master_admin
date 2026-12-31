<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * The first-run setup behind App\Http\Middleware\RunInstaller: point the app at
 * an empty MySQL database, migrate it, then seed the accounts and save the admin
 * panel's domain.
 *
 * A site counts as installed once storage/app/installed exists. That file is
 * what keeps the installer shut when the database is briefly unreachable.
 */
class Installer
{
    /** Overridable in tests. */
    public static ?string $lockOverride = null;

    /** Tests run with the installer switched off unless they ask for it. */
    public static bool $enabledInTests = false;

    /** Seeders a working site needs. Demo content is deliberately left out. */
    private const SEEDERS = [
        'Database\Seeders\SettingsSeeder',
        'Database\Seeders\SocialLinkSeeder',
        'Database\Seeders\PaymentGatewaySeeder',
        'Database\Seeders\FeatureSeeder',
        'Database\Seeders\LanguageSeeder',
        'Database\Seeders\BangladeshLocationSeeder',
        'Database\Seeders\AdminMenuSeeder',
        'Database\Seeders\TypeSeeder',
        'Database\Seeders\ShippingMethodSeeder',
        'Database\Seeders\PageSeeder',
        'Themes\ClassicEcommerce\Database\Seeders\MenuSeeder',
        'Themes\Portfolio\Database\Seeders\MenuSeeder',
        'Database\Seeders\QuickLinksMenuSeeder',
        'Database\Seeders\EmailTemplatesSeeder',
    ];

    public static function installed(): bool
    {
        if (app()->environment('testing') && ! static::$enabledInTests) {
            return true;
        }

        if (is_file(static::lockPath())) {
            return true;
        }

        // A site that was set up before the installer existed: it has users.
        try {
            if (DB::table('users')->exists()) {
                static::lock();

                return true;
            }
        } catch (\Throwable) {
            // No database or tables yet.
        }

        return false;
    }

    /** Has the database step been done, leaving only the admin and domain? */
    public static function migrated(): bool
    {
        try {
            foreach (['migrations', 'users', 'roles', 'domains', 'settings'] as $table) {
                if (! Schema::hasTable($table)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Step 1. The database must already exist and hold no tables.
     *
     * @param  array{host: string, port: string, database: string, username: string, password: string}  $db
     *
     * @throws RuntimeException with a message meant for the person installing
     */
    public static function setUpDatabase(array $db, string $siteUrl): void
    {
        static::checkDatabase($db);
        static::prepareRuntime();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.url' => null,
            'database.connections.mysql.host' => $db['host'],
            'database.connections.mysql.port' => $db['port'],
            'database.connections.mysql.database' => $db['database'],
            'database.connections.mysql.username' => $db['username'],
            'database.connections.mysql.password' => $db['password'],
        ]);
        DB::purge('mysql');

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            // It was empty a moment ago, so clearing it loses nothing and lets
            // the same database be tried again.
            rescue(fn () => Schema::dropAllTables());

            throw new RuntimeException('Migration failed: '.$e->getMessage(), previous: $e);
        }

        static::writeEnv([
            'APP_URL' => $siteUrl,
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $db['host'],
            'DB_PORT' => $db['port'],
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'],
            'DB_PASSWORD' => $db['password'],
            // A Secure cookie never comes back over plain http, so no login would stick.
            'SESSION_SECURE_COOKIE' => str_starts_with($siteUrl, 'https://') ? 'true' : 'false',
        ]);

        Artisan::call('config:clear');
    }

    /** Step 2. Seeds the accounts and essentials, then saves the admin domain. */
    public static function finish(string $adminUrl, string $adminPassword): void
    {
        static::prepareRuntime();

        DB::transaction(function () use ($adminPassword) {
            // AdminSeeder first: admin@admin.com must be user #1, the permanent
            // primary admin, and PageSeeder credits its pages to an admin.
            foreach (['Database\Seeders\RolePermissionSeeder', 'Database\Seeders\AdminSeeder'] as $seeder) {
                app()->call([app($seeder), 'run']);
            }

            // The person installing chose the admin password. Nobody was told the
            // others, so those accounts open only once an admin sets one.
            foreach (User::all() as $user) {
                $user->update(['password' => $user->email === 'admin@admin.com' ? $adminPassword : Str::password(40)]);
            }

            foreach (self::SEEDERS as $seeder) {
                // Theme seeders go missing when their theme folder is deleted.
                if (class_exists($seeder)) {
                    Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Domains::save(['admin' => $adminUrl]);

        if (! file_exists(public_path('storage'))) {
            rescue(fn () => Artisan::call('storage:link'));
        }

        static::lock();
        rescue(fn () => Artisan::call('cache:clear'));
    }

    /** @param  array{host: string, port: string, database: string, username: string, password: string}  $db */
    private static function checkDatabase(array $db): void
    {
        try {
            $pdo = new PDO(
                "mysql:host={$db['host']};port={$db['port']}",
                $db['username'],
                $db['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Could not connect to MySQL: '.$e->getMessage(), previous: $e);
        }

        $exists = $pdo->prepare('select count(*) from information_schema.SCHEMATA where SCHEMA_NAME = ?');
        $exists->execute([$db['database']]);

        if (! $exists->fetchColumn()) {
            throw new RuntimeException("Database \"{$db['database']}\" does not exist. Create it first, then try again.");
        }

        $tables = $pdo->prepare('select count(*) from information_schema.TABLES where TABLE_SCHEMA = ?');
        $tables->execute([$db['database']]);

        if ($tables->fetchColumn() > 0) {
            throw new RuntimeException("Database \"{$db['database']}\" is not empty. Use an empty database.");
        }
    }

    /**
     * The cache and queue tables don't exist yet, which also means providers
     * could not register theme and plugin migrations while booting.
     */
    private static function prepareRuntime(): void
    {
        set_time_limit(0);
        config(['cache.default' => 'array', 'queue.default' => 'sync', 'broadcasting.default' => 'null']);

        $migrator = app('migrator');

        foreach (array_keys(Themes::all()) as $slug) {
            if (is_dir($path = Themes::databasePath($slug).'/migrations')) {
                $migrator->path($path);
            }
        }

        foreach (rescue(fn () => Plugins::all(), [], false) as $plugin) {
            if ($plugin['active'] && is_dir($path = $plugin['path'].'/migrations')) {
                $migrator->path($path);
            }
        }
    }

    /** @param  array<string, string>  $values */
    private static function writeEnv(array $values): void
    {
        if (! is_file(EnvFile::path()) && ! @copy(base_path('.env.example'), EnvFile::path())) {
            throw new RuntimeException('Could not create the .env file. Check the folder permissions.');
        }

        if (! EnvFile::get('APP_KEY')) {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        }

        EnvFile::set($values);
    }

    /**
     * Proves the visitor is the site's owner: only they can open this file on
     * the server. Without it, whoever finds a fresh upload first could set it up
     * against a database of their own.
     */
    public static function setupCode(): string
    {
        $path = static::setupCodePath();
        $code = is_file($path) ? trim((string) file_get_contents($path)) : '';

        if ($code === '') {
            $code = Str::upper(Str::random(12));

            if (@file_put_contents($path, $code) === false) {
                throw new RuntimeException('Could not write to storage/app. Check the folder permissions.');
            }
        }

        return $code;
    }

    private static function setupCodePath(): string
    {
        return static::$lockOverride !== null ? static::$lockOverride.'-code' : storage_path('app/setup-code.txt');
    }

    private static function lockPath(): string
    {
        return static::$lockOverride ?? storage_path('app/installed');
    }

    private static function lock(): void
    {
        @file_put_contents(static::lockPath(), now()->toIso8601String());
        @unlink(static::setupCodePath());
    }
}
