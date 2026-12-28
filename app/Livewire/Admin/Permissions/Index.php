<?php

namespace App\Livewire\Admin\Permissions;

use App\Concerns\WithSearch;
use App\Support\AdminAccess;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

class Index extends Component
{
    // WithSearch resets the page on a new term, so it needs WithPagination present.
    use WithPagination, WithSearch;

    public bool $showCreateModal = false;

    #[Validate('required|string|max:255')]
    public string $newName = '';

    /**
     * Listens for a global JS event rather than relying on wire:click, since
     * the trigger button lives in @push('page-header-actions') — rendered by
     * the layout in the header, outside this component's own DOM root, where
     * wire:click has no component to route to.
     */
    #[On('open-permission-create-modal')]
    public function openCreateModal(): void
    {
        $this->reset('newName');
        $this->showCreateModal = true;
        $this->dispatch('open-modal', name: 'permission-create');
    }

    public function create(): void
    {
        $this->validate();

        Permission::findOrCreate(Str::slug($this->newName), 'web');

        $this->dispatch('notify', message: 'Permission created successfully');
        $this->showCreateModal = false;
        $this->dispatch('close-modal', name: 'permission-create');
    }

    /** Grouped by module — the whole list is short enough to show without pages. */
    public function render()
    {
        $all = Permission::query()->with(['creator', 'roles:id,name'])->orderBy('name')->get();

        $modules = $all
            ->when(trim((string) $this->search) !== '', fn ($list) => $list->filter(
                fn (Permission $permission) => Str::contains($permission->name, trim($this->search), ignoreCase: true),
            ))
            // "view product categories" belongs to "product categories".
            ->groupBy(fn (Permission $permission) => Str::contains($permission->name, ' ') ? Str::after($permission->name, ' ') : 'general')
            ->sortKeys()
            ->map(fn ($permissions) => $permissions->sortBy(function (Permission $permission) {
                $at = array_search(Str::before($permission->name, ' '), AdminAccess::VERBS, true);

                return [$at === false ? count(AdminAccess::VERBS) : $at, $permission->name];
            })->values());

        return view('livewire.admin.permissions.index', [
            'modules' => $modules,
            // Modules whose permissions are actually enforced; the rest are admin-only screens.
            'enforced' => [...array_merge(...array_values(AdminAccess::SECTIONS)), 'file manager', 'admin panel', 'dealer portal', 'delivery portal'],
            'stats' => [
                'total' => $all->count(),
                'modules' => $all->groupBy(fn ($p) => Str::contains($p->name, ' ') ? Str::after($p->name, ' ') : 'general')->count(),
                'used' => $all->filter(fn ($p) => $p->roles->isNotEmpty())->count(),
                'unused' => $all->filter(fn ($p) => $p->roles->isEmpty())->count(),
            ],
        ])->layout('layouts.admin', ['title' => 'Permissions']);
    }
}
