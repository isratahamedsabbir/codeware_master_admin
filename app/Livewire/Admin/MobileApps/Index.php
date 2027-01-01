<?php

namespace App\Livewire\Admin\MobileApps;

use App\Models\MobileApp;
use App\Support\AdminActivity;
use Livewire\Component;

class Index extends Component
{
    /** The stores, and the addresses a link to each may have. Icons are the inside of a 24×24 svg. */
    public const STORES = [
        'google_play' => [
            'name' => 'Google Play',
            'device' => 'Android',
            'tagline' => 'Get it on',
            'hosts' => ['play.google.com'],
            'placeholder' => 'https://play.google.com/store/apps/details?id=...',
            'icon' => '<path fill="#34A853" d="M3.5 2.7c-.4.2-.6.6-.6 1.2v16.2c0 .6.2 1 .6 1.2l9.1-9.3L3.5 2.7Z"/><path fill="#4285F4" d="m3.5 2.7 11.1 6.1-2 3.2-9.1-9.3Z"/><path fill="#FBBC04" d="m3.5 21.3 11.1-6.1-2-3.2-9.1 9.3Z"/><path fill="#EA4335" d="m14.6 8.8 4.9 2.7c.9.5.9 1.4 0 1.9l-4.9 2.7-2-3.2 2-4.1Z"/>',
        ],
        'app_store' => [
            'name' => 'App Store',
            'device' => 'iPhone & iPad',
            'tagline' => 'Download on the',
            'hosts' => ['apps.apple.com', 'itunes.apple.com'],
            'placeholder' => 'https://apps.apple.com/app/...',
            'icon' => '<path d="M16.6 12.8c0-2 1.6-3 1.7-3.1a3.7 3.7 0 0 0-2.9-1.6c-1.2-.1-2.3.7-2.9.7s-1.5-.7-2.5-.7a3.9 3.9 0 0 0-3.3 2c-1.4 2.4-.4 6 1 8 .7 1 1.4 2 2.4 2s1.3-.6 2.5-.6 1.5.6 2.5.6 1.7-.9 2.3-1.9a8.4 8.4 0 0 0 1-2.1 3.3 3.3 0 0 1-1.8-3.3ZM14.7 6.9a3.6 3.6 0 0 0 .8-2.6 3.7 3.7 0 0 0-2.4 1.2 3.4 3.4 0 0 0-.8 2.5 3.1 3.1 0 0 0 2.4-1.1Z"/>',
        ],
    ];

    /** @var array<string, string> platform => what is typed in its box */
    public array $urls = [];

    public function mount(): void
    {
        $saved = MobileApp::pluck('url', 'platform');

        foreach (self::STORES as $platform => $store) {
            $this->urls[$platform] = (string) $saved->get($platform);
        }
    }

    /** Saves one store's link; what is typed in the other box stays as it is, unsaved. */
    public function save(string $platform): void
    {
        if (! isset(self::STORES[$platform])) {
            return;
        }

        $store = self::STORES[$platform];
        $field = "urls.{$platform}";
        $url = trim((string) ($this->urls[$platform] ?? ''));

        // Pasted without its https://
        if ($url !== '' && in_array(strtolower(strtok($url, '/')), $store['hosts'], true)) {
            $url = 'https://'.$url;
        }

        $this->urls[$platform] = $url;

        $this->validateOnly($field, [$field => ['nullable', 'url:https,http', 'max:2048', function ($attribute, $value, $fail) use ($store) {
            if (! in_array(strtolower((string) parse_url((string) $value, PHP_URL_HOST)), $store['hosts'], true)) {
                $fail(__('This link is not from :store. It should start with https://:host/', ['store' => $store['name'], 'host' => $store['hosts'][0]]));
            }
        }]], ["{$field}.url" => __('Enter the full link, like :example', ['example' => $store['placeholder']])]);

        MobileApp::updateOrCreate(['platform' => $platform], ['url' => $url !== '' ? $url : null]);

        AdminActivity::log('updated', "{$store['name']} app link updated");

        $this->dispatch('notify', message: $url !== ''
            ? __(':store link saved.', ['store' => $store['name']])
            : __(':store badge hidden.', ['store' => $store['name']]));
    }

    public function render()
    {
        return view('livewire.admin.mobile-apps.index', [
            'stores' => self::STORES,
            'saved' => MobileApp::pluck('url', 'platform')->filter(),
        ])->layout('layouts.admin', ['title' => 'Mobile Apps']);
    }
}
