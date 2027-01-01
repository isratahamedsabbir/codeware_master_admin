<?php

namespace App\Livewire\Admin\Seo;

use App\Models\Setting;
use App\Support\AdminActivity;
use App\Support\Locale;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Admin → SEO: the site-wide SEO defaults — what every page without SEO copy of
 * its own inherits (stored in Settings, group `seo`) — and the canonical base
 * links. A page's own SEO lives in its `seos` row and is edited on the page's
 * form (Pages, Posts, Products, Categories).
 */
class Index extends Component
{
    public array $settings = [];

    /**
     * One card each: `url` is what is typed, `saved` what is stored (null = new card).
     *
     * @var array<int, array{key: string, saved: string|null, url: string}>
     */
    public array $canonicalUrls = [];

    public function mount(): void
    {
        foreach (Setting::where('group', 'seo')->get() as $setting) {
            $this->settings[$setting->key] = Setting::isTranslatable($setting->key)
                ? array_replace(
                    array_fill_keys(Locale::translatable()->pluck('code')->all(), ''),
                    Setting::translations($setting->value)
                )
                : ($setting->value ?? '');
        }

        $this->canonicalUrls = array_map(fn (string $url) => $this->canonicalCard($url), $this->storedCanonicalUrls());

        if ($this->canonicalUrls === []) {
            $this->addCanonicalUrl();
        }
    }

    public function addCanonicalUrl(): void
    {
        $this->canonicalUrls[] = $this->canonicalCard();
    }

    /** A stored link is removed at once (the button asks first); a new card just goes away. */
    public function removeCanonicalUrl(int $index): void
    {
        if (! isset($this->canonicalUrls[$index])) {
            return;
        }

        $saved = $this->canonicalUrls[$index]['saved'];

        if ($saved !== null) {
            $this->storeCanonicalUrls(array_diff($this->storedCanonicalUrls(), [$saved]));

            AdminActivity::log('deleted', "Canonical base link \"{$saved}\" removed");
            $this->dispatch('notify', message: __('Canonical link removed.'));
        }

        unset($this->canonicalUrls[$index]);
        $this->canonicalUrls = array_values($this->canonicalUrls);
        $this->resetErrorBag();

        if ($this->canonicalUrls === []) {
            $this->addCanonicalUrl();
        }
    }

    /** The SEO card's own Save; the canonical links have theirs. */
    public function save(): void
    {
        foreach ($this->settings as $key => $value) {
            // May sit in the same settings group, but belongs to the other card.
            if ($key === 'seo_canonical_urls') {
                continue;
            }

            Setting::set(
                $key,
                Setting::isTranslatable($key) ? json_encode((object) $value) : $value
            );
        }

        AdminActivity::log('updated', 'SEO settings updated');

        $this->dispatch('notify', message: 'SEO settings saved.');
    }

    /** Saves one card; what is typed in the others stays as it is, unsaved. */
    public function saveCanonicalUrl(int $index): void
    {
        if (! isset($this->canonicalUrls[$index])) {
            return;
        }

        $field = "canonicalUrls.{$index}.url";
        $this->resetErrorBag($field);

        $saved = $this->canonicalUrls[$index]['saved'];
        $url = trim((string) $this->canonicalUrls[$index]['url']);
        $stored = $this->storedCanonicalUrls();

        if (strlen($url) > 255 || ! Str::isUrl($url, ['http', 'https'])) {
            $this->addError($field, __('Enter the full link, like https://example.com.'));

            return;
        }

        if ($url !== $saved && in_array($url, $stored, true)) {
            $this->addError($field, __('This link is already in the list.'));

            return;
        }

        $position = $saved === null ? false : array_search($saved, $stored, true);

        if ($position === false) {
            $stored[] = $url;
        } else {
            $stored[$position] = $url;
        }

        $this->storeCanonicalUrls($stored);
        $this->canonicalUrls[$index]['saved'] = $url;
        $this->canonicalUrls[$index]['url'] = $url;

        AdminActivity::log('updated', "Canonical base link \"{$url}\" saved");
        $this->dispatch('notify', message: __('Canonical link saved.'));
    }

    /** @return array{key: string, saved: string|null, url: string} */
    private function canonicalCard(?string $saved = null): array
    {
        // `key` keeps each card its own while others are added or removed.
        return ['key' => Str::random(8), 'saved' => $saved, 'url' => $saved ?? ''];
    }

    /** @return array<int, string> */
    private function storedCanonicalUrls(): array
    {
        return array_values(json_decode(Setting::get('seo_canonical_urls', '[]') ?: '[]', true) ?: []);
    }

    /** @param  array<int, string>  $urls */
    private function storeCanonicalUrls(array $urls): void
    {
        Setting::set('seo_canonical_urls', json_encode(array_values(array_unique($urls))));
    }

    public function render()
    {
        return view('livewire.admin.seo.index')
            ->layout('layouts.admin', ['title' => 'SEO']);
    }
}
