<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Settings → Custom Code. The two original textareas (custom_head_code /
 * custom_body_code) plus custom_body_open_code are the "Global" code, output on
 * every storefront page: header (in <head>), body (right after <body>) and
 * footer (before </body>). The footer keeps its original `body` key.
 *
 * On top of that, `custom_code_rules` holds any number of named snippets
 * (name + head + body_open + body). A snippet does nothing by itself: a page opts in by
 * picking it in the "Custom Code" card on its edit screen, which stores the
 * snippet's id on the Page.
 */
class CustomCode
{
    public const SETTING = 'custom_code_rules';

    /** @return array<int, array{id: string, name: string, head: string, body_open: string, body: string}> */
    public static function rules(): array
    {
        $rules = json_decode((string) Setting::get(self::SETTING, '[]'), true);

        return collect(is_array($rules) ? $rules : [])
            ->filter(fn ($rule) => is_array($rule))
            ->map(fn (array $rule) => [
                'id' => (string) ($rule['id'] ?? '') ?: self::newId(),
                'name' => (string) ($rule['name'] ?? ''),
                'head' => (string) ($rule['head'] ?? ''),
                'body_open' => (string) ($rule['body_open'] ?? ''),
                'body' => (string) ($rule['body'] ?? ''),
            ])
            ->values()
            ->all();
    }

    public static function newId(): string
    {
        return Str::lower(Str::random(12));
    }

    /** @return array<string, string> snippet id => name, for the page dropdowns */
    public static function options(): array
    {
        return collect(self::rules())
            ->mapWithKeys(fn (array $rule) => [$rule['id'] => $rule['name'] !== '' ? $rule['name'] : 'Untitled'])
            ->all();
    }

    /** The snippet a page picked, or null if none/deleted. */
    public static function forPage(?Page $page): ?array
    {
        if (! $page?->custom_code_id) {
            return null;
        }

        return collect(self::rules())->firstWhere('id', $page->custom_code_id);
    }

    /**
     * Global code first, then the snippet the current page picked, if any.
     * $position is 'head', 'body_open' or 'body' (the footer).
     */
    public static function render(string $position, ?Page $page = null): string
    {
        $key = in_array($position, ['head', 'body_open'], true) ? $position : 'body';

        $parts = [(string) Setting::get("custom_{$key}_code"), self::forPage($page)[$key] ?? ''];

        return implode("\n", array_filter($parts, fn ($code) => filled($code)));
    }
}
