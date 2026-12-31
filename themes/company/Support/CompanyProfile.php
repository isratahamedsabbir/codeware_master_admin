<?php

namespace Themes\Company\Support;

use App\Models\Setting;
use App\Models\SocialLink;
use App\Support\SiteEditor;
use App\Support\ThemeSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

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

    public static function process(): Collection
    {
        return self::rows('theme_company_process', 'title');
    }

    /** Logos circling in the hero. */
    public static function tech(): Collection
    {
        return self::rows('theme_company_tech', 'name')->filter(fn ($r) => ($r['icon'] ?? '') !== '')->values();
    }

    /** Ready-made products, shown as tabs. `features` becomes a list of short labels. */
    public static function products(): Collection
    {
        return self::rows('theme_company_products', 'name')
            ->map(fn (array $r) => ['features' => self::split($r['features'] ?? '', '/[,\n]+/')] + $r);
    }

    /** Service groups ("Build", "Grow"). `items` holds one service per line, optionally "Name | link". */
    public static function serviceGroups(): Collection
    {
        return self::rows('theme_company_service_groups', 'title')
            ->map(fn (array $r) => ['items' => self::split($r['items'] ?? '', '/\n+/')->map(function (string $line) {
                [$label, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');

                return ['label' => $label, 'url' => $url];
            })] + $r);
    }

    public static function faqs(): Collection
    {
        return self::rows('theme_company_faqs', 'question')->filter(fn ($r) => ($r['answer'] ?? '') !== '')->values();
    }

    public static function offices(): Collection
    {
        return self::rows('theme_company_offices', 'country');
    }

    /** The site-wide contact details that are filled in. @return Collection<int, array{type: string, label: string, value: string, href: ?string}> */
    public static function contact(): Collection
    {
        $email = trim((string) Setting::get('contact_email', ''));
        $phone = trim((string) Setting::get('contact_phone', ''));
        $address = trim((string) Setting::get('contact_address', ''));

        return collect([
            ['type' => 'email', 'label' => __('Email'), 'value' => $email, 'href' => 'mailto:'.$email],
            ['type' => 'phone', 'label' => __('Phone'), 'value' => $phone, 'href' => 'tel:'.preg_replace('/[^\d+]/', '', $phone)],
            ['type' => 'address', 'label' => __('Address'), 'value' => $address, 'href' => null],
        ])->filter(fn (array $r) => $r['value'] !== '')->values();
    }

    /**
     * A headline with its marked words styled: *words* take the accent gradient,
     * [words] the gradient inside a highlight box. Everything else is escaped.
     */
    public static function headline(?string $text): HtmlString
    {
        $html = nl2br(e((string) $text), false);
        $html = preg_replace('/\*([^*]+)\*/u', '<span class="co-grad-text">$1</span>', $html);
        $html = preg_replace('/\[([^\]]+)\]/u', '<span class="co-mark"><span class="co-grad-text">$1</span></span>', $html);

        return new HtmlString($html);
    }

    /** @return Collection<int, string> */
    private static function split(string $value, string $pattern): Collection
    {
        return collect(preg_split($pattern, str_replace("\r", '', $value)))->map(fn ($v) => trim($v))->filter()->values();
    }

    public static function team(): Collection
    {
        return self::rows('theme_company_team', 'name');
    }

    public static function testimonials(): Collection
    {
        return self::rows('theme_company_testimonials', 'quote');
    }

    /** Social platforms that have a URL, in display order. @return Collection<int, array{platform: string, label: string, url: string}> */
    public static function socials(): Collection
    {
        return collect(self::SOCIALS)
            ->map(fn (string $label, string $platform) => ['platform' => $platform, 'label' => $label, 'url' => (string) SocialLink::url($platform)])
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
