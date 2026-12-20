<?php

namespace App\Livewire\Admin\ProductDealers;

use App\Concerns\HasBulkSelection;
use App\Concerns\HasPerPage;
use App\Concerns\WithSearch;
use App\Models\ProductDealer;
use App\Support\AdminActivity;
use App\Support\EnvFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

class Index extends Component
{
    use HasBulkSelection, HasPerPage, WithPagination, WithSearch;

    public ?int $deletingId = null;

    /** The DEALER_URL .env value, edited from the Settings modal (see saveDealerUrl()). */
    public string $dealerUrl = '';

    public function mount(): void
    {
        $this->dealerUrl = EnvFile::get('DEALER_URL', '') ?? '';
    }

    /**
     * Persists the Dealer Portal's subdomain (see bootstrap/app.php) straight from
     * this page's Settings modal, rather than sending the admin off to the full
     * Settings → Env tab for a single field.
     */
    public function saveDealerUrl(): void
    {
        // The trigger button/modal are hidden from staff in the Blade view (this
        // page's route only requires access-admin, not access-admin-system), but
        // a Livewire component's public methods are still directly callable —
        // this is the actual enforcement, not the hidden UI.
        Gate::authorize('access-admin-system');

        $this->validate(['dealerUrl' => 'nullable|url'], [], ['dealerUrl' => 'dealer portal URL']);

        try {
            EnvFile::set(['DEALER_URL' => $this->dealerUrl]);
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: 'Could not save the dealer portal URL: '.$e->getMessage());

            return;
        }

        Artisan::call('config:clear');

        // DEALER_URL controls which host the Dealer Portal route group binds to
        // — if routes are ever cached (route:cache, as a production deploy
        // might run), that cache would keep serving the old host otherwise.
        Artisan::call('route:clear');

        AdminActivity::log('updated', 'Dealer portal URL updated');

        $this->dispatch('close-modal', name: 'dealer-url-settings');
        $this->dispatch('notify', message: 'Dealer portal URL saved.');
    }

    public function toggleStatus(int $id): void
    {
        $dealer = ProductDealer::findOrFail($id);
        $newStatus = $dealer->status === 'active' ? 'inactive' : 'active';

        $dealer->update(['status' => $newStatus]);

        AdminActivity::log('updated', "Product Dealer: {$dealer->name} ".($newStatus === 'active' ? 'activated' : 'deactivated'));
        $this->dispatch('notify', message: 'Dealer status updated');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->dispatch('open-modal', name: 'product-dealer-delete');
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $dealer = ProductDealer::findOrFail($this->deletingId);
            AdminActivity::log('deleted', "Product Dealer: {$dealer->name}");
            $dealer->delete();
            $this->dispatch('notify', message: 'Dealer deleted successfully');
            $this->deletingId = null;
        }
        $this->dispatch('close-modal', name: 'product-dealer-delete');
    }

    public function confirmBulkDelete(): void
    {
        if ($this->selectedIds === []) {
            return;
        }

        $this->dispatch('open-modal', name: 'product-dealer-bulk-delete');
    }

    public function bulkDelete(): void
    {
        $dealers = ProductDealer::whereIn('id', $this->selectedIds)->get();

        foreach ($dealers as $dealer) {
            AdminActivity::log('deleted', "Product Dealer: {$dealer->name}");
            $dealer->delete();
        }

        $count = $dealers->count();
        $this->selectedIds = [];

        $this->dispatch('notify', message: "{$count} ".Str::plural('dealer', $count).' deleted successfully');
        $this->dispatch('close-modal', name: 'product-dealer-bulk-delete');
    }

    public function render()
    {
        return view('livewire.admin.product-dealers.index', [
            'productDealers' => ProductDealer::query()
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate($this->perPage),
        ])->layout('layouts.admin', ['title' => 'Product Dealers', 'hidePageHeading' => true]);
    }
}
