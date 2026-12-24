<?php

namespace App\Livewire\Admin\Portfolio;

use App\Concerns\HasPerPage;
use App\Concerns\WithSearch;
use App\Models\PortfolioItem;
use App\Support\AdminActivity;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The list behind Portfolio → Projects and Portfolio → Case Studies. One screen
 * for both kinds: the two thin subclasses below only say which `type` they show.
 */
abstract class Index extends Component
{
    use HasPerPage, WithPagination, WithSearch;

    public string $statusFilter = '';

    public ?int $deletingId = null;

    abstract protected function type(): string;

    abstract protected function labels(): array;

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $id): void
    {
        $item = PortfolioItem::where('type', $this->type())->findOrFail($id);
        $new = $item->status === 'active' ? 'inactive' : 'active';
        $item->update(['status' => $new]);

        AdminActivity::log('updated', "{$this->labels()['one']}: {$item->title} ".($new === 'active' ? 'activated' : 'deactivated'));
        $this->dispatch('notify', message: $this->labels()['one'].' status updated');
    }

    public function toggleFeatured(int $id): void
    {
        $item = PortfolioItem::where('type', $this->type())->findOrFail($id);
        $item->update(['is_featured' => ! $item->is_featured]);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->dispatch('open-modal', name: 'portfolio-delete');
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $item = PortfolioItem::where('type', $this->type())->findOrFail($this->deletingId);
            AdminActivity::log('deleted', "{$this->labels()['one']}: {$item->title}");
            $item->delete();
            $this->dispatch('notify', message: $this->labels()['one'].' deleted successfully');
            $this->deletingId = null;
        }

        $this->dispatch('close-modal', name: 'portfolio-delete');
    }

    public function render()
    {
        $items = PortfolioItem::query()
            ->where('type', $this->type())
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('title->en', 'like', "%{$this->search}%")
                ->orWhere('title->bn', 'like', "%{$this->search}%")
                ->orWhere('client', 'like', "%{$this->search}%")
                ->orWhere('category', 'like', "%{$this->search}%")))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.portfolio.index', [
            'items' => $items,
            'labels' => $this->labels(),
            'routes' => $this->routes(),
        ])->layout('layouts.admin', ['title' => $this->labels()['many'], 'hidePageHeading' => true]);
    }

    /** @return array{list: string, create: string, edit: string} */
    abstract protected function routes(): array;
}
