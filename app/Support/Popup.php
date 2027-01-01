<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * The site popup (Theme Settings → Popup): what it says, and when, where and to
 * whom it is shown. Site-wide, never per theme: it is drawn by
 * frontend/partials/_popup, which every theme gets through _chat-widget.
 *
 * The server decides everything it can know (schedule, page, audience, whether the
 * coupon still works); the browser decides the rest (device, trigger, how often).
 */
class Popup
{
    /** Single-value settings and what a blank or unknown one means. */
    public const DEFAULTS = [
        'popup_enabled' => '0',
        'popup_type' => 'announcement',
        'popup_image' => '',
        'popup_title' => '',
        'popup_description' => '',
        'popup_button_label' => '',
        'popup_button_url' => '',
        'popup_coupon' => '',
        'popup_layout' => 'modal',
        'popup_image_style' => 'background',
        'popup_color' => '',
        'popup_trigger' => 'delay',
        'popup_delay' => '3',
        'popup_scroll' => '50',
        'popup_frequency' => 'once',
        'popup_frequency_days' => '7',
        'popup_starts_at' => '',
        'popup_ends_at' => '',
        'popup_countdown' => '0',
        'popup_pages' => 'all',
        'popup_page_paths' => '',
        'popup_audience' => 'all',
        'popup_device' => 'all',
    ];

    public const BOOLEANS = ['popup_enabled', 'popup_countdown'];

    /** Settings that take one of a fixed list, with the label the admin sees. */
    public const OPTIONS = [
        'popup_type' => ['announcement' => 'Announcement', 'coupon' => 'Coupon offer', 'newsletter' => 'Email signup'],
        'popup_layout' => ['modal' => 'Centre window', 'corner' => 'Corner card', 'bar' => 'Bottom bar'],
        'popup_image_style' => ['background' => 'Behind the text', 'top' => 'Above the text', 'side' => 'Beside the text'],
        'popup_trigger' => ['delay' => 'After a few seconds', 'scroll' => 'After scrolling down', 'exit' => 'When about to leave'],
        'popup_frequency' => ['once' => 'Never', 'days' => 'After some days', 'session' => 'On their next visit', 'always' => 'On the next page'],
        'popup_pages' => ['all' => 'Every page', 'home' => 'Home page only', 'only' => 'Only these pages', 'except' => 'Every page except these'],
        'popup_audience' => ['all' => 'Everyone', 'guests' => 'Visitors not logged in', 'customers' => 'Logged-in customers'],
        'popup_device' => ['all' => 'All devices', 'desktop' => 'Computers only', 'mobile' => 'Phones only'],
    ];

    /** Copy kept once per language: the primary one under the plain key, the others as `{key}_{code}`. */
    public const TRANSLATABLE = ['popup_title', 'popup_description', 'popup_button_label'];

    /** Places a popup would cost a sale or a sign-in, whatever the page rule says. */
    private const NEVER_ON = ['checkout', 'checkout.*', 'login', 'login.*', 'register', 'register.*', 'password.*', 'verification.*', 'two-factor.*'];

    /** @return array<int, string> every setting key the popup owns, the per-language ones included */
    public static function keys(): array
    {
        $keys = array_keys(self::DEFAULTS);

        foreach (Locale::translatable() as $language) {
            foreach (self::TRANSLATABLE as $key) {
                $keys[] = self::localKey($key, $language->code);
            }
        }

        return array_values(array_unique($keys));
    }

    public static function owns(string $key): bool
    {
        return in_array($key, self::keys(), true);
    }

    public static function localKey(string $key, string $locale): string
    {
        return $locale === Locale::primary() ? $key : $key.'_'.$locale;
    }

    /** A setting as the popup uses it: the stored value, or its default when blank or not on the list. */
    public static function value(string $key): string
    {
        return self::normalise($key, Setting::get($key));
    }

    public static function normalise(string $key, mixed $value): string
    {
        $value = trim((string) $value);
        $default = self::DEFAULTS[$key] ?? '';

        if ($value === '' || (isset(self::OPTIONS[$key]) && ! isset(self::OPTIONS[$key][$value]))) {
            return $default;
        }

        return $value;
    }

    /** @return array<int, mixed> validation rules for one setting */
    public static function rules(string $key): array
    {
        if (isset(self::OPTIONS[$key])) {
            return ['required', 'in:'.implode(',', array_keys(self::OPTIONS[$key]))];
        }

        return match ($key) {
            'popup_enabled', 'popup_countdown' => ['boolean'],
            'popup_color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'popup_delay' => ['required', 'integer', 'between:0,300'],
            'popup_scroll' => ['required', 'integer', 'between:1,100'],
            'popup_frequency_days' => ['required', 'integer', 'between:1,365'],
            'popup_starts_at', 'popup_ends_at' => ['nullable', 'date'],
            'popup_button_url' => ['nullable', 'string', 'max:500', 'regex:'.self::SAFE_URL],
            'popup_coupon' => ['nullable', 'string', 'exists:coupons,code'],
            'popup_page_paths', 'popup_image' => ['nullable', 'string', 'max:2000'],
            default => ['nullable', 'string', 'max:'.(str_starts_with($key, 'popup_description') ? 600 : 150)],
        };
    }

    /** A path on this site, a #section, or a web / mail / phone link. Never javascript:. */
    private const SAFE_URL = '~^(/(?![/\\\\])|#|https?://|mailto:|tel:)~i';

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'regex' => 'Start with / for a page on this site, or https:// for another one.',
            'settings.popup_color.regex' => 'Enter a hex color like #1e7bc4.',
            'exists' => 'That coupon no longer exists.',
        ];
    }

    private static function date(string $key): ?Carbon
    {
        $value = self::value($key);

        try {
            return $value === '' ? null : Carbon::parse($value, display_timezone())->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /** The coupon this popup hands out, whether or not it still works. */
    public static function coupon(): ?Coupon
    {
        $code = self::value('popup_coupon');

        return $code === '' || self::value('popup_type') === 'announcement' ? null : Coupon::where('code', $code)->first();
    }

    private static function works(Coupon $coupon): bool
    {
        return $coupon->status === 'active' && ! $coupon->isExpired() && ! $coupon->isExhausted();
    }

    /**
     * Whether visitors can get the popup now, and if not why, in words for the admin.
     *
     * @return array{state: 'live'|'off'|'scheduled'|'ended'|'blocked', message: string}
     */
    public static function status(): array
    {
        $state = fn (string $state, string $message): array => compact('state', 'message');

        if (! filter_var(self::value('popup_enabled'), FILTER_VALIDATE_BOOLEAN)) {
            return $state('off', 'Switched off. Visitors do not see it.');
        }

        if (self::text('popup_title') === '' && self::text('popup_description') === '') {
            return $state('blocked', 'Not showing: write a title or a description first.');
        }

        $ends = self::date('popup_ends_at');

        if ($ends?->isPast()) {
            return $state('ended', 'Ended on '.$ends->toDisplay('d M Y, h:i A').'.');
        }

        $type = self::value('popup_type');

        if ($type === 'newsletter' && ! Features::enabled('newsletter')) {
            return $state('blocked', 'Not showing: the Newsletter feature is switched off in Settings → Features.');
        }

        if ($type === 'coupon' && self::value('popup_coupon') === '') {
            return $state('blocked', 'Not showing: choose a coupon first.');
        }

        // A popup promising a code that checkout refuses is worse than no popup.
        if ($type !== 'announcement' && self::value('popup_coupon') !== '') {
            $coupon = self::coupon();

            if (! $coupon || ! self::works($coupon)) {
                $why = match (true) {
                    ! $coupon => 'was deleted',
                    $coupon->isExpired() => 'has expired',
                    $coupon->isExhausted() => 'has been used up',
                    default => 'is inactive',
                };

                return $state('blocked', 'Not showing: coupon '.self::value('popup_coupon').' '.$why.'.');
            }
        }

        $starts = self::date('popup_starts_at');

        if ($starts?->isFuture()) {
            return $state('scheduled', 'Starts on '.$starts->toDisplay('d M Y, h:i A').'.');
        }

        return $state('live', $ends ? 'Live until '.$ends->toDisplay('d M Y, h:i A').'.' : 'Live on the site now.');
    }

    /** Whether the button has somewhere to go on the site as it is now. */
    public static function buttonWorks(): bool
    {
        $url = self::value('popup_button_url');

        return $url !== '' && preg_match(self::SAFE_URL, $url) === 1 && Themes::canRenderLink(null, $url);
    }

    public static function previewing(Request $request): bool
    {
        return $request->query('popup_preview') === '1';
    }

    /**
     * The popup for this page view, or null. `?popup_preview=1` skips the page,
     * audience, device and frequency rules, never the switch or the schedule.
     *
     * @return array<string, mixed>|null
     */
    public static function forRequest(Request $request): ?array
    {
        if (! filter_var(self::value('popup_enabled'), FILTER_VALIDATE_BOOLEAN) || SiteEditor::active($request)) {
            return null;
        }

        if (! self::previewing($request) && ! (self::matchesPage($request) && self::matchesAudience())) {
            return null;
        }

        return self::status()['state'] === 'live' ? self::card() : null;
    }

    private static function matchesPage(Request $request): bool
    {
        if ($request->routeIs(...self::NEVER_ON)) {
            return false;
        }

        $path = trim($request->path(), '/');

        return match (self::value('popup_pages')) {
            'home' => $path === '',
            'only' => self::pathListed($path),
            'except' => ! self::pathListed($path),
            default => true,
        };
    }

    /** One path per line; `/products/*` covers everything under it. Pasted full addresses are fine. */
    private static function pathListed(string $path): bool
    {
        $lines = preg_split('/[\r\n,]+/', self::value('popup_page_paths')) ?: [];

        foreach (array_filter(array_map('trim', $lines), 'strlen') as $line) {
            $pattern = trim((string) parse_url($line, PHP_URL_PATH), '/');

            if (Str::is(rawurldecode($pattern), rawurldecode($path))) {
                return true;
            }
        }

        return false;
    }

    private static function matchesAudience(): bool
    {
        return match (self::value('popup_audience')) {
            'guests' => Auth::guest(),
            'customers' => Auth::check(),
            default => true,
        };
    }

    /** A translatable field in the visitor's language, else in the primary one. */
    private static function text(string $key): string
    {
        return trim((string) Setting::get(self::localKey($key, Locale::current()))) ?: self::value($key);
    }

    /** "10% off", "৳500 off". */
    public static function couponLabel(Coupon $coupon): string
    {
        $amount = $coupon->type === 'percentage'
            ? rtrim(rtrim(number_format((float) $coupon->value, 2, '.', ''), '0'), '.').'%'
            : format_money($coupon->value);

        return __(':amount off', ['amount' => $amount]);
    }

    /**
     * Everything the card template prints, from the saved settings.
     *
     * @return array<string, mixed>
     */
    public static function card(): array
    {
        $type = self::value('popup_type');
        $coupon = self::coupon();
        $ends = self::date('popup_ends_at') ?? $coupon?->expires_at;
        $color = self::value('popup_color');
        $layout = self::value('popup_layout');
        $image = $layout === 'bar' ? '' : self::value('popup_image');
        $button = self::text('popup_button_label');

        $minimum = (float) ($coupon?->min_order_amount ?? 0);

        return [
            'type' => $type,
            'layout' => $layout,
            'image' => $image,
            // The corner card is too narrow for a picture beside the text.
            'imageStyle' => $layout === 'corner' && self::value('popup_image_style') === 'side' ? 'top' : self::value('popup_image_style'),
            'title' => self::text('popup_title'),
            'description' => self::text('popup_description'),
            'buttonLabel' => $button !== '' && self::buttonWorks() ? $button : '',
            'buttonUrl' => self::value('popup_button_url'),
            'offer' => $coupon ? self::couponLabel($coupon) : '',
            'minimum' => $minimum > 0 ? __('On orders over :amount', ['amount' => format_money($minimum)]) : '',
            // An email signup hands its code over after the address, so the page must not carry it.
            'code' => $type === 'coupon' ? (string) $coupon?->code : '',
            'color' => $color,
            'onColor' => self::readableOn($color),
            'countdownTo' => self::value('popup_countdown') === '1' ? $ends?->toIso8601String() : null,
            // Changes with the offer, so somebody who closed the last one still gets the next one.
            'id' => substr(md5(implode('|', array_map(self::value(...), [
                'popup_type', 'popup_title', 'popup_description', 'popup_image', 'popup_coupon', 'popup_button_url', 'popup_starts_at', 'popup_ends_at',
            ]))), 0, 10),
            'behaviour' => [
                'trigger' => self::value('popup_trigger'),
                'delay' => (int) self::value('popup_delay'),
                'scroll' => (int) self::value('popup_scroll'),
                'frequency' => self::value('popup_frequency'),
                'days' => (int) self::value('popup_frequency_days'),
                'device' => self::value('popup_device'),
            ],
        ];
    }

    /** Black or white, whichever reads better on the colour. */
    private static function readableOn(string $hex): string
    {
        if (! preg_match('/^#[0-9a-f]{6}$/i', $hex)) {
            return '#ffffff';
        }

        [$r, $g, $b] = array_map(function (string $part): float {
            $c = hexdec($part) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.4 ? '#111827' : '#ffffff';
    }
}
