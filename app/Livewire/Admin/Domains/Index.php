<?php

namespace App\Livewire\Admin\Domains;

use App\Support\AdminActivity;
use App\Support\Domains;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Index extends Component
{
    /** @var array<string, string> */
    public array $urls = [];

    public function mount(): void
    {
        $saved = DB::table('domains')->pluck('url', 'key');

        foreach (array_keys(Domains::LABELS) as $key) {
            $this->urls[$key] = (string) ($saved[$key] ?? '');
        }
    }

    public function save(): void
    {
        Gate::authorize('access-admin-system');

        $this->validate(['urls.*' => 'nullable|url:http,https'], [], ['urls.*' => 'domain URL']);

        // Two panels on one host would shadow each other's routes. The API may
        // share the main site's host; the panels may not.
        $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $used = [];

        foreach ($this->urls as $key => $url) {
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));

            if ($host === '') {
                continue;
            }

            if (in_array($host, $used, true) || ($key !== 'api' && $host === $siteHost)) {
                $this->addError("urls.{$key}", 'This domain is already in use.');

                return;
            }

            $used[] = $host;
        }

        Domains::save($this->urls);
        AdminActivity::log('updated', 'Panel domains updated');

        $this->dispatch('notify', message: 'Domains saved.');
    }

    public function render()
    {
        return view('livewire.admin.domains.index')->layout('layouts.admin', ['title' => 'Domains']);
    }
}
