<?php

namespace App\Livewire\Admin\Services;

use App\Concerns\HasBulkSelection;
use App\Concerns\HasPerPage;
use App\Concerns\ImportsCsv;
use App\Concerns\ManagesPagesListing;
use App\Concerns\ManagesUrlPrefix;
use App\Concerns\WithSearch;
use App\Models\Service;
use App\Services\Import\CsvImporter;
use App\Services\Import\ServiceCsvImporter;
use App\Support\AdminActivity;
use App\Support\PuckEditor;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasBulkSelection, HasPerPage, ImportsCsv, ManagesPagesListing, ManagesUrlPrefix, WithPagination, WithSearch;

    protected function pagesListingTypes(): array
    {
        return ['service'];
    }

    protected function urlPrefixType(): string
    {
        return 'service';
    }

    public string $statusFilter = '';

    public ?int $deletingId = null;

    protected function csvImporter(): CsvImporter
    {
        return new ServiceCsvImporter;
    }

    protected function importModalName(): string
    {
        return 'service-import';
    }

    protected function importEntityLabel(): string
    {
        return 'service';
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $id): void
    {
        $service = Service::findOrFail($id);
        $newStatus = $service->status === 'active' ? 'inactive' : 'active';

        $service->update(['status' => $newStatus]);

        AdminActivity::log('updated', "Service: {$service->name} ".($newStatus === 'active' ? 'activated' : 'deactivated'));
        $this->dispatch('notify', message: 'Service status updated');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->dispatch('open-modal', name: 'service-delete');
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $service = Service::findOrFail($this->deletingId);
            AdminActivity::log('deleted', "Service: {$service->name}");
            $service->delete();
            $this->dispatch('notify', message: 'Service deleted successfully');
            $this->deletingId = null;
        }
        $this->dispatch('close-modal', name: 'service-delete');
    }

    public function confirmBulkDelete(): void
    {
        if ($this->selectedIds === []) {
            return;
        }

        $this->dispatch('open-modal', name: 'service-bulk-delete');
    }

    public function bulkDelete(): void
    {
        $services = Service::whereIn('id', $this->selectedIds)->get();

        foreach ($services as $service) {
            AdminActivity::log('deleted', "Service: {$service->name}");
            $service->delete();
        }

        $count = $services->count();
        $this->selectedIds = [];

        $this->dispatch('notify', message: "{$count} ".Str::plural('service', $count).' deleted successfully');
        $this->dispatch('close-modal', name: 'service-bulk-delete');
    }

    public function openPuckEditor(int $serviceId): void
    {
        $service = Service::with('page')->findOrFail($serviceId);

        // Every service owns a paired Page (see Service::booted()); it is
        // created on save, so it only goes missing for rows written around the model.
        $page = $service->page;
        abort_unless($page, 404);

        $token = PuckEditor::token(auth()->user(), "puck-builder-{$page->id}");

        $url = config('cms.editor_base_url')."/puck/edit/{$page->type}/{$page->id}#token={$token}";
        $this->js('window.open('.json_encode($url).', \'_blank\')');
    }

    public function render()
    {
        return view('livewire.admin.services.index', [
            'services' => Service::query()
                ->with(['creator', 'page'])
                ->when($this->search, fn ($q) => $q->where('name->en', 'like', "%{$this->search}%")
                    ->orWhere('name->bn', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%"))
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->paginate($this->perPage),
        ])->layout('layouts.admin', ['title' => 'Services', 'hidePageHeading' => true]);
    }
}
