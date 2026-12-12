<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Floating chat/contact shortcuts on the public site (WhatsApp, Messenger,
 * Telegram, Viber, phone, email), managed from Theme Settings → Chat Buttons.
 *
 * Every channel is one setting holding only a number, username or address — the
 * link is built here, never typed in by an admin, so a stored value can only ever
 * become a wa.me / m.me / t.me / viber / tel / mailto link. Values are cleaned on
 * the way in (see sanitize()) and checked again on the way out (see links()), so a
 * row written some other way still cannot produce an arbitrary href.
 */
class ContactButtons
{
    public const ENABLED = 'contact_buttons_enabled';

    public const POSITION = 'contact_buttons_position';

    public const WHATSAPP_MESSAGE = 'contact_whatsapp_message';

    /** Every setting key this feature owns. */
    public const KEYS = [
        self::ENABLED,
        self::POSITION,
        self::WHATSAPP_MESSAGE,
        'contact_whatsapp',
        'contact_messenger',
        'contact_telegram',
        'contact_viber',
        'contact_phone',
        'contact_email',
    ];

    /**
     * kind: phone = digits with an optional leading +, handle = a username,
     * email = an address. Icons are 24×24 filled paths.
     */
    public const CHANNELS = [
        'whatsapp' => [
            'label' => 'WhatsApp', 'key' => 'contact_whatsapp', 'kind' => 'phone', 'color' => '#25D366',
            'placeholder' => '+8801XXXXXXXXX', 'hint' => 'Number with country code.',
            'icon' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z',
        ],
        'messenger' => [
            'label' => 'Messenger', 'key' => 'contact_messenger', 'kind' => 'handle', 'color' => '#0084FF',
            'placeholder' => 'your.page.name', 'hint' => 'Facebook page username (the part after m.me/).',
            'icon' => 'M12 2C6.5 2 2 6.2 2 11.5c0 2.9 1.4 5.5 3.6 7.2V22l3.3-1.8c1 .3 2 .4 3.1.4 5.5 0 10-4.2 10-9.5S17.5 2 12 2zm1 12.8l-2.5-2.7-4.9 2.7 5.4-5.7 2.6 2.7 4.8-2.7-5.4 5.7z',
        ],
        'telegram' => [
            'label' => 'Telegram', 'key' => 'contact_telegram', 'kind' => 'handle', 'color' => '#229ED9',
            'placeholder' => 'username', 'hint' => 'Telegram username (the part after t.me/).',
            'icon' => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
        ],
        'viber' => [
            'label' => 'Viber', 'key' => 'contact_viber', 'kind' => 'phone', 'color' => '#7360F2',
            'placeholder' => '+8801XXXXXXXXX', 'hint' => 'Number with country code.',
            'icon' => 'M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.25.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z',
        ],
        'phone' => [
            'label' => 'Phone call', 'key' => 'contact_phone', 'kind' => 'phone', 'color' => '#16a34a',
            'placeholder' => '+8801XXXXXXXXX', 'hint' => 'Opens the dialler on phones.',
            'icon' => 'M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.25.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z',
        ],
        'email' => [
            'label' => 'Email', 'key' => 'contact_email', 'kind' => 'email', 'color' => '#52525b',
            'placeholder' => 'hello@example.com', 'hint' => 'Opens the visitor\'s mail app.',
            'icon' => 'M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67zM22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z',
        ],
    ];

    private const PATTERNS = [
        'phone' => '/^\+?\d{6,15}$/',
        'handle' => '/^[A-Za-z0-9._-]{3,64}$/',
    ];

    /** Clean what an admin typed into one of this feature's fields. */
    public static function sanitize(string $key, mixed $value): string
    {
        $value = trim((string) $value);

        if ($key === self::WHATSAPP_MESSAGE) {
            return mb_substr($value, 0, 200);
        }

        if ($key === self::POSITION) {
            return in_array($value, ['left', 'right'], true) ? $value : 'right';
        }

        $kind = self::kindOf($key);

        if ($kind === 'phone') {
            // Keep digits and a single leading "+": spaces, dashes and brackets are noise.
            $plus = str_starts_with($value, '+') ? '+' : '';

            return $plus.preg_replace('/\D+/', '', $value);
        }

        if ($kind === 'handle') {
            $value = preg_replace('~^(?:https?://)?(?:www\.)?(?:m\.me|messenger\.com|facebook\.com|fb\.com|t\.me|telegram\.me)/~i', '', $value);

            return trim((string) $value, " @/\t");
        }

        return $kind === 'email' ? mb_strtolower($value) : $value;
    }

    /** Validation rules for a field, or null when there is nothing to check. */
    public static function rules(string $key): ?array
    {
        if ($key === self::WHATSAPP_MESSAGE) {
            return ['nullable', 'string', 'max:200'];
        }

        if ($key === self::POSITION) {
            return ['required', 'in:left,right'];
        }

        return match (self::kindOf($key)) {
            'phone' => ['nullable', 'regex:'.self::PATTERNS['phone']],
            'handle' => ['nullable', 'regex:'.self::PATTERNS['handle']],
            'email' => ['nullable', 'email', 'max:190'],
            default => null,
        };
    }

    /** @return array<string, string> */
    public static function messages(string $key): array
    {
        return match (self::kindOf($key)) {
            'phone' => ["settings.{$key}.regex" => __('Enter digits with the country code, like +8801712345678.')],
            'handle' => ["settings.{$key}.regex" => __('Enter just the username (3–64 letters, numbers, dots, dashes).')],
            default => [],
        };
    }

    public static function enabled(): bool
    {
        return (bool) Setting::get(self::ENABLED, false);
    }

    public static function position(): string
    {
        return self::sanitize(self::POSITION, Setting::get(self::POSITION, 'right'));
    }

    /**
     * The buttons to show, in display order. Empty when the feature is off or no
     * channel has a valid value.
     *
     * @return array<int, array{key: string, label: string, color: string, icon: string, href: string, external: bool}>
     */
    public static function links(): array
    {
        if (! self::enabled()) {
            return [];
        }

        $links = [];

        foreach (self::CHANNELS as $id => $channel) {
            $value = self::sanitize($channel['key'], Setting::get($channel['key'], ''));

            $valid = $channel['kind'] === 'email'
                ? filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                : preg_match(self::PATTERNS[$channel['kind']], $value) === 1;

            if ($value === '' || ! $valid) {
                continue;
            }

            $digits = ltrim($value, '+');

            $href = match ($id) {
                'whatsapp' => 'https://wa.me/'.$digits.(($m = trim((string) Setting::get(self::WHATSAPP_MESSAGE, ''))) !== '' ? '?text='.rawurlencode($m) : ''),
                'messenger' => 'https://m.me/'.rawurlencode($value),
                'telegram' => 'https://t.me/'.rawurlencode($value),
                'viber' => 'viber://chat?number='.rawurlencode('+'.$digits),
                'phone' => 'tel:+'.$digits,
                'email' => 'mailto:'.$value,
            };

            $links[] = [
                'key' => $id,
                'label' => $channel['label'],
                'color' => $channel['color'],
                'icon' => $channel['icon'],
                'href' => $href,
                'external' => str_starts_with($href, 'https://'),
            ];
        }

        return $links;
    }

    private static function kindOf(string $key): ?string
    {
        foreach (self::CHANNELS as $channel) {
            if ($channel['key'] === $key) {
                return $channel['kind'];
            }
        }

        return null;
    }
}
