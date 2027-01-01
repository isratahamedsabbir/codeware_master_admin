<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Feature;
use App\Models\Setting;
use App\Support\AdminActivity;
use App\Support\CustomCode;
use App\Support\EnvFile;
use App\Support\Features;
use Illuminate\Support\Facades\Artisan;
use Livewire\Component;

class Index extends Component
{
    public array $settings = [];

    public string $activeTab = 'general';

    /**
     * APP_ENV — lives in the .env file, not the Setting table, so it's saved
     * through EnvFile::set() (see saveEnvironment()) rather than the generic
     * save() below. Moved here from the Developer Tools page so it sits next
     * to the rest of the app's identity settings.
     */
    public string $appEnv = '';

    /**
     * The CMS feature (Features::ALL['cms']), switched from the Widgets tab
     * rather than the Features screen. Its own row only — whether it actually
     * shows also depends on its parent, Pages.
     */
    public bool $cmsEnabled = false;

    public function mount(): void
    {
        $this->loadSettings();
        $this->cmsEnabled = (bool) Feature::enabledMapCached()->get('cms', true);
        $this->appEnv = EnvFile::get('APP_ENV', config('app.env')) ?? config('app.env');
    }

    protected function loadSettings(): void
    {
        $rows = Setting::all();

        foreach ($rows as $setting) {
            // Watermark is configured from the Media Library now, not here — it
            // must not be re-written by this page's save(), so leave it out.
            if (str_starts_with($setting->key, 'watermark_')) {
                continue;
            }

            // Currency/VAT, colors, localization, pagination and newsletter are edited on
            // Developer Tools → Site Settings (App\Livewire\Admin\Env\Index), which writes
            // them back; left here this page would overwrite them with its own copy.
            if (in_array($setting->group, \App\Livewire\Admin\Env\Index::SITE_GROUPS, true) || $setting->key === 'admin_font') {
                continue;
            }

            // URL prefixes are edited from the Products / Posts / Services list
            // screens; left in $settings they would be written back by save().
            if (str_starts_with($setting->key, 'url_prefix_')) {
                continue;
            }

            // The page-specific custom code rules are edited as $codeRules, and
            // saved from there — left in $settings, the stale JSON string would
            // be written back over them by persistGeneralSettings().
            if ($setting->key === CustomCode::SETTING || in_array($setting->key, ['custom_head_code', 'custom_body_open_code', 'custom_body_code'], true)) {
                continue;
            }

            // Boolean settings are stored as the string "0"/"1" (no cast on the
            // Setting model). Left as a string, a checkbox bound to it renders
            // checked no matter what — JS truthiness treats "0" as true, unlike
            // PHP. Cast to a real boolean so the checkbox reflects the stored value.
            $this->settings[$setting->key] = $setting->type === 'boolean'
                ? (bool) $setting->value
                : ($setting->value ?? '');
        }

        // The row is seeded, but a database that predates the setting has none —
        // and the select would then render with nothing selected, which reads
        // as "unset" rather than as the deliberate default. Default it to the
        // system font, the same value the seeder writes. A saved font whose
        // folder has since been deleted is shown as the system font too, which
        // is what the panel is already rendering in.
        // Same for the header app-name label: a database that predates it has no
        // row, and the header treats "no row" as on, so the checkbox must too.
        // Cast explicitly: a row first written by save() (not the seeder) has
        // type "string", so the loop above would leave "0" as a truthy string.
        // Every header widget the layout treats as on when it has no row.
        foreach (['app_name_label_enabled', 'frontend_link_enabled', 'calculator_enabled', 'sticky_note_enabled'] as $key) {
            $this->settings[$key] = (bool) ($this->settings[$key] ?? true);
        }

        // Header buttons are icon-only until the text switch is turned on.
        $this->settings['header_button_text'] = (bool) ($this->settings['header_button_text'] ?? false);
    }

    public function save(): void
    {
        $this->persistGeneralSettings();

        // A real browser reload of the current page, rather than a dispatched
        // toast, so the whole admin shell re-renders on a fresh request —
        // header icons, colors, and anything else read from Setting::get()
        // in layouts.admin only reflect a change after that, since Livewire's
        // own re-render never touches the surrounding layout. (Redirecting to
        // request()->fullUrl() would resolve to the Livewire update endpoint
        // itself, not the page — hence a plain client-side reload instead.)
        session()->flash('success', 'Settings saved.');
        $this->js('window.location.reload()');
    }

    /**
     * The Widgets tab has no Save button: each of its fields is bound live and
     * saved the moment it changes. Header widgets and the floating button are
     * rendered by layouts.admin, which Livewire's re-render never touches, so
     * those reload the page; the table-actions style only needs a toast.
     */
    public const WIDGET_KEYS = [
        'floating_button_enabled' => 'Floating button',
        'floating_button_action' => 'Floating button action',
        'floating_button_link' => 'Floating button link',
        'admin_actions_display' => 'Table actions style',
        'frontend_link_enabled' => 'Frontend link',
        'calculator_enabled' => 'Calculator',
        'sticky_note_enabled' => 'Sticky note',
        'app_name_label_enabled' => 'App name',
        'notifications_enabled' => 'Notifications',
        'shop_toggle_enabled' => 'Shop toggle',
        'language_switcher_enabled' => 'Language switcher',
        'header_button_text' => 'Header button text',
    ];

    /** The Logo & Icons tab, saved the same way: as soon as a picture is picked or removed. */
    public const IMAGE_KEYS = [
        'site_icon' => 'Site icon',
        'site_icon_white' => 'White icon',
        'favicon' => 'Favicon',
        'loader' => 'Loader',
        'sidebar_logo' => 'Sidebar logo',
    ];

    public function updatedSettings(mixed $value, ?string $key = null): void
    {
        if ($key !== null && array_key_exists($key, self::IMAGE_KEYS)) {
            $this->saveImage($key, (string) $value);

            return;
        }

        if ($key === null || ! array_key_exists($key, self::WIDGET_KEYS)) {
            return;
        }

        Setting::set($key, $value);

        $label = __(self::WIDGET_KEYS[$key]);
        $message = is_bool($value)
            ? __(':widget :state.', ['widget' => $label, 'state' => $value ? __('enabled') : __('disabled')])
            : __(':widget updated.', ['widget' => $label]);

        AdminActivity::log('updated', $message);

        if ($key === 'admin_actions_display') {
            $this->dispatch('notify', message: $message);

            return;
        }

        // Shown as a toast by layouts.admin once the reload lands.
        session()->flash('success', $message);
        $this->js('window.location.reload()');
    }

    /**
     * No page reload here, unlike the widgets: it would throw away whatever is typed
     * but not yet saved on the General tab. The sidebar logo and the tab icon belong
     * to the layout, which Livewire does not redraw, so they are swapped by hand.
     */
    private function saveImage(string $key, string $url): void
    {
        // The picker reports one choice twice (entangled value, then $wire.set).
        if ($url === (string) Setting::get($key)) {
            return;
        }

        Setting::set($key, $url);

        $label = __(self::IMAGE_KEYS[$key]);
        $message = $url === ''
            ? __(':image removed.', ['image' => $label])
            : __(':image saved.', ['image' => $label]);

        AdminActivity::log('updated', $message);
        $this->dispatch('notify', message: $message);

        $this->dispatch('site-images-changed',
            logo: versioned_asset(Setting::get('sidebar_logo') ?: (Setting::get('site_icon') ?: '/default/logo.png')),
            favicon: versioned_asset(Setting::get('favicon') ?: '/favicon/favicon.ico'),
        );
    }

    /** Saved the moment the Widgets-tab switch flips; the sidebar changes, so reload. */
    public function updatedCmsEnabled(bool $value): void
    {
        Feature::updateOrCreate(['key' => 'cms'], ['label' => Features::ALL['cms'], 'is_enabled' => $value]);

        $message = __(':widget :state.', ['widget' => __('CMS'), 'state' => $value ? __('enabled') : __('disabled')]);

        AdminActivity::log('updated', $message);

        session()->flash('success', $message);
        $this->js('window.location.reload()');
    }

    public function confirmSaveEnvironment(): void
    {
        $this->validate([
            'appEnv' => 'required|in:local,staging,production,testing,developer',
        ]);

        // Swap the editor modal for the confirmation, rather than stacking them.
        $this->dispatch('close-modal', name: 'settings-env');
        $this->dispatch('open-modal', name: 'settings-env-confirm');
    }

    /**
     * Writes APP_ENV straight to the .env file, same mechanism (and risk) as
     * the rest of the Developer Tools page — see App\Livewire\Admin\Env\Index.
     */
    public function saveEnvironment(): void
    {
        try {
            EnvFile::set(['APP_ENV' => $this->appEnv]);
        } catch (\RuntimeException $e) {
            $this->dispatch('close-modal', name: 'settings-env-confirm');
            $this->dispatch('notify', message: 'Could not update the environment: '.$e->getMessage());

            return;
        }

        Artisan::call('config:clear');

        AdminActivity::log('updated', 'Environment updated');

        $this->dispatch('close-modal', name: 'settings-env-confirm');
        session()->flash('success', 'Environment updated. Configuration cache cleared.');
        $this->js('window.location.reload()');
    }

    /**
     * Persists every plain (DB-backed) Setting row. The .env-backed fields on
     * the standalone Env page (see App\Livewire\Admin\Env\Index) go through
     * EnvFile::set() instead, not this.
     */
    private function persistGeneralSettings(): void
    {
        foreach ($this->settings as $key => $value) {
            // The panel typeface is stored as a theme slug, so it is validated
            // against the options that exist now: a value whose theme is gone
            // (uninstalled, or hand-edited) becomes the system default rather
            // than a dangling reference that resolves to nothing.
            Setting::set($key, $value);
        }
    }

    public function render()
    {
        // Section order within the General tab — not the DB row order, which isn't
        // guaranteed without an ORDER BY. Images has a tab of its own (see
        // the view), so their relative order here doesn't matter; anything not listed
        // falls to the end in whatever order it comes. Pagination gets its own card
        // (via its own 'pagination' group) rather than sharing General's.
        $groupOrder = ['general' => 0, 'pagination' => 1, 'images' => 2, 'localization' => 3, 'newsletter' => 4];

        return view('livewire.admin.settings.index', [
            // 'colors' renders hand-rolled as the Backend card in the General tab,
            // not through this generic per-group loop. 'frontend' (site_theme and the
            // theme homepage copy/imagery) lives on the dedicated Theme Settings screen.
            // 'currency' (currency + VAT fields with a live-preview modal) is hand-rendered
            // in the General tab, not through this generic per-group loop. 'other' is
            // hand-rendered in its own tab (the Floating Button card) rather than through
            // this generic per-group loop. 'shop' (shop_enabled) is controlled only via the
            // header toggle (ShopToggle), never a form field here.
            // 'orders' (order_cancellation_cutoff_status) has its own settings modal on
            // the admin Orders screen, same as 'editor' does on Pages — though the
            // editor's own token expiry now lives in .env (PUCK_SESSION) and has no
            // settings row at all; 'editor' is still excluded so a row left over from
            // an older database never surfaces here.
            // 'admin' (admin_font) is hand-rendered in the Backend card above, not
            // through this generic per-group loop — it needs a select, not a plain
            // text input. 'security' is excluded only as a backstop: MFA and
            // reCAPTCHA enforcement moved to the per-role switches on Roles, and
            // the migration deleted those rows, so nothing seeds that group any
            // more — but a row left behind on an older database would otherwise
            // render here as a bare checkbox with no explanation.
            'groupedSettings' => Setting::whereNotIn('group', ['layout', 'seo', 'colors', 'currency', 'frontend', 'other', 'editor', 'custom-code', 'localization', 'pagination', 'newsletter', 'tracking', 'shop', 'orders', 'admin', 'security', 'urls'])
                ->get()
                ->groupBy('group')
                ->sortBy(fn ($items, $group) => $groupOrder[$group] ?? count($groupOrder)),
        ])->layout('layouts.admin', ['title' => 'Settings']);
    }
}
