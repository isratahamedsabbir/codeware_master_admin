<?php

namespace Themes\Company\Support;

use App\Models\Setting;
use App\Models\SocialLink;
use App\Support\SiteEditor;
use App\Support\ThemeSettings;
use Illuminate\Support\Collection;

/**
 * Read side of the company theme's one-pager. Everything comes from the theme's
 * own settings (Theme Settings → Page Settings → Home); a blank field is no
 * content, never a placeholder, and a list with no usable row is an empty list —
 * the template then hides the whole section instead of printing a heading over
 * nothing.
 */
class CompanyProfile
{
    private const SLUG = 'company';

    private const SOCIALS = [
        'facebook' => 'Facebook', 'twitter' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn', 'github' => 'GitHub', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram',
    ];

    /** @return array<string, ?string> */
    public static function hero(): array
    {
        return [
            'eyebrow' => self::localized('theme_company_hero_eyebrow'),
            'title' => self::localized('theme_company_hero_title', (string) (Setting::get('site_name') ?: config('app.name'))),
            'subtitle' => self::localized('theme_company_hero_subtitle'),
            'cta_label' => self::localized('theme_company_hero_cta_label'),
            'cta_url' => self::text('theme_company_hero_cta_url', '#contact'),
            'cta2_label' => self::localized('theme_company_hero_cta2_label'),
            'cta2_url' => self::text('theme_company_hero_cta2_url', '#work'),
            'image' => self::text('theme_company_hero_image'),
        ];
    }

    /** @return array<string, ?string> */
    public static function about(): array
    {
        return [
            'title' => self::localized('theme_company_about_title'),
            'text' => self::localized('theme_company_about_text'),
            'image' => self::text('theme_company_about_image'),
        ];
    }

    /** @return array<string, ?string> */
    public static function cta(): array
    {
        return [
            'title' => self::localized('theme_company_cta_title'),
            'text' => self::localized('theme_company_cta_text'),
            'label' => self::localized('theme_company_cta_label'),
            'url' => self::text('theme_company_cta_url', '#contact'),
        ];
    }

    /** @return Collection<int, array<string, string>> */
    public static function stats(): Collection
    {
        return self::rows('theme_company_stats', 'value')->filter(fn ($r) => ($r['label'] ?? '') !== '')->values();
    }

    public static function clients(): Collection
    {
        return self::rows('theme_company_clients', 'name');
    }

    public static function highlights(): Collection
    {
        return self::rows('theme_company_highlights', 'title');
    }

    public static function projects(): Collection
    {
        return self::rows('theme_company_projects', 'title');
    }

    public static function process(): Collection
    {
        return self::rows('theme_company_process', 'title');
    }

    public static function team(): Collection
    {
        return self::rows('theme_company_team', 'name');
    }

    public static function testimonials(): Collection
    {
        return self::rows('theme_company_testimonials', 'quote');
    }

    /** Social platforms that have a URL, in display order. @return Collection<int, array{label: string, url: string}> */
    public static function socials(): Collection
    {
        return collect(self::SOCIALS)
            ->map(fn (string $label, string $platform) => ['label' => $label, 'url' => (string) SocialLink::url($platform)])
            ->filter(fn (array $s) => $s['url'] !== '')
            ->values();
    }

    /** @return Collection<int, array<string, string>> */
    private static function rows(string $key, string $identity): Collection
    {
        return collect(ThemeSettings::rows(self::SLUG, $key, $identity))
            ->map(fn (array $row, int $i) => SiteEditor::localizeRow($row) + ['_i' => $i])
            ->filter(fn (array $row) => ($row[$identity] ?? '') !== '')
            ->values();
    }

    private static function localized(string $key, ?string $default = null): ?string
    {
        $value = ThemeSettings::localized(self::SLUG, $key);

        return $value !== '' ? $value : self::text($key, $default);
    }

    private static function text(string $key, ?string $default = null): ?string
    {
        $value = ThemeSettings::text(self::SLUG, $key);

        if ($value !== '') {
            return $value;
        }

        return $default !== null && trim($default) !== '' ? trim($default) : null;
    }
}
