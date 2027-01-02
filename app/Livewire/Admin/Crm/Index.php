<?php

namespace App\Livewire\Admin\Crm;

use App\Concerns\HasPerPage;
use App\Jobs\QueueCrmSync;
use App\Models\CrmLink;
use App\Models\CrmSync;
use App\Models\Setting;
use App\Services\Crm\CrmClient;
use App\Support\AdminActivity;
use App\Support\Crm;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Index extends Component
{
    use HasPerPage, WithPagination;

    public bool $enabled = false;

    public string $url = '';

    /** Blank keeps the saved one; it is never sent back to the browser. */
    public string $accessToken = '';

    /** @var array<string, string> */
    public array $directions = [];

    /** A secret or key just generated: shown this once. */
    public ?string $newSecret = null;

    public ?string $newApiKey = null;

    public string $statusFilter = '';

    public string $resourceFilter = '';

    public function mount(): void
    {
        $this->enabled = (bool) Setting::get('crm_enabled');
        $this->url = Crm::url();

        foreach (array_keys(Crm::RESOURCES) as $resource) {
            $this->directions[$resource] = Crm::direction($resource);
        }
    }

    public function save(): void
    {
        Gate::authorize('access-admin-system');

        // Customer data goes to this address: plain http is for development only.
        $this->validate([
            'enabled' => 'boolean',
            'url' => ['nullable', 'max:500', app()->isProduction() ? 'url:https' : 'url:http,https'],
            'accessToken' => 'nullable|string|max:1000',
            'directions' => 'required|array:'.implode(',', array_keys(Crm::RESOURCES)),
            'directions.*' => ['required', Rule::in(array_keys(Crm::DIRECTIONS))],
        ], [], ['url' => 'webhook URL', 'accessToken' => 'access token']);

        $pushing = array_intersect($this->directions, ['push', 'both']) !== [];

        if ($this->enabled && $pushing && $this->url !== '' && Crm::secret() === null) {
            $this->addError('url', 'Generate a signing secret first: it is how the CRM knows a message is from this site.');

            return;
        }

        Crm::set('crm_enabled', $this->enabled ? '1' : '0');
        Crm::set('crm_webhook_url', trim($this->url));

        if ($this->accessToken !== '') {
            Crm::set('crm_access_token', Crypt::encryptString($this->accessToken));
            $this->accessToken = '';
        }

        foreach ($this->directions as $resource => $direction) {
            Crm::set("crm_{$resource}_direction", $direction);
        }

        AdminActivity::log('updated', 'CRM settings updated');
        $this->dispatch('notify', message: 'CRM settings saved.');
    }

    public function removeAccessToken(): void
    {
        Gate::authorize('access-admin-system');

        Crm::set('crm_access_token', null);
        AdminActivity::log('updated', 'CRM access token removed');
        $this->dispatch('notify', message: 'Access token removed.');
    }

    public function generateSecret(): void
    {
        Gate::authorize('access-admin-system');

        $this->newSecret = Crm::rotateSecret();
        AdminActivity::log('updated', 'CRM signing secret regenerated');
    }

    public function generateApiKey(): void
    {
        Gate::authorize('access-admin-system');

        $this->newApiKey = Crm::rotateApiKey();
        AdminActivity::log('updated', 'CRM API key regenerated');
    }

    /** Sends a `ping` to the saved address, now. */
    public function testConnection(CrmClient $client): void
    {
        Gate::authorize('access-admin-system');

        try {
            $response = $client->send((string) Str::uuid(), 'ping', ['message' => 'Connection test']);
            $message = $response->successful()
                ? "Connected: the CRM answered {$response->status()}."
                : "The CRM answered with an error: HTTP {$response->status()}.";
        } catch (Throwable $e) {
            $message = 'Could not connect: '.Str::limit($e->getMessage(), 200);
        }

        $this->dispatch('notify', message: $message);
    }

    public function syncAll(string $resource): void
    {
        Gate::authorize('access-admin-system');

        if (! isset(Crm::RESOURCES[$resource]) || ! Crm::pushes($resource)) {
            $this->dispatch('notify', message: 'Save the connection with this set to send to the CRM first.');

            return;
        }

        QueueCrmSync::dispatch($resource);
        AdminActivity::log('updated', "CRM: full {$resource} sync started");
        $this->dispatch('notify', message: 'Sync started. Progress shows in the log below.');
    }

    public function retry(int $id): void
    {
        Gate::authorize('access-admin-system');

        $this->requeue(CrmSync::where('direction', 'out')->where('status', 'failed')->whereKey($id)->get());
    }

    /** Up to 500 at a time; the rest stay listed. */
    public function retryFailed(): void
    {
        Gate::authorize('access-admin-system');

        $this->requeue(CrmSync::where('direction', 'out')->where('status', 'failed')->latest('id')->limit(500)->get());
    }

    private function requeue($syncs): void
    {
        foreach ($syncs as $sync) {
            // Through enqueue(), so a record waiting already is not queued twice.
            $sync->delete();
            Crm::enqueue($sync->resource, $sync->record_id, $sync->force);
        }

        $this->dispatch('notify', message: $syncs->count().' queued again.');
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['statusFilter', 'resourceFilter'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        return view('livewire.admin.crm.index', [
            'syncs' => CrmSync::query()
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->when($this->resourceFilter, fn ($q) => $q->where('resource', $this->resourceFilter))
                ->latest('id')
                ->paginate($this->perPage),
            'linked' => CrmLink::whereNotNull('last_synced_at')->selectRaw('resource, count(*) as n')->groupBy('resource')->pluck('n', 'resource'),
            'failed' => CrmSync::where('direction', 'out')->where('status', 'failed')->count(),
            'waiting' => CrmSync::whereIn('status', ['pending', 'sending'])->count(),
            'hasSecret' => Crm::secret() !== null,
            'hasApiKey' => filled(Setting::get('crm_api_key_hash')),
            'hasAccessToken' => Crm::accessToken() !== null,
            'apiBase' => Str::beforeLast(route('api.v1.crm.index', ['resource' => 'customers']), '/'),
        ])->layout('layouts.admin', ['title' => 'CRM']);
    }
}
