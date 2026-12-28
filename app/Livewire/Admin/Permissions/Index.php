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
use Spatie\Permission\Models\Role;

class Index extends Component
{
    // WithSearch resets the page on a new term, so it needs WithPagination present.
    use WithPagination, WithSearch;

    public bool $showCreateModal = false;

    /** Name of the role to look at, or '' for every role. */
    public string $role = '';

    /** all | used | unused */
    public string $filter = 'all';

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

    /** One row per module — the whole list is short enough to show without pages. */
    public function render()
    {
        $all = Permission::query()->with(['creator', 'roles:id,name'])->orderBy('name')->get();
        // "view product categories" belongs to "product categories".
        $module = fn (Permission $permission) => Str::contains($permission->name, ' ') ? Str::after($permission->name, ' ') : 'general';
        $term = trim($this->search);

        $rows = $all
            ->when($term !== '', fn ($list) => $list->filter(fn (Permission $p) => Str::contains($p->name, $term, ignoreCase: true)))
            ->when($this->filter === 'used', fn ($list) => $list->filter(fn (Permission $p) => $p->roles->isNotEmpty()))
            ->when($this->filter === 'unused', fn ($list) => $list->filter(fn (Permission $p) => $p->roles->isEmpty()))
            ->groupBy($module)
            ->sortKeys()
            ->map(function ($permissions) {
                $byVerb = $permissions->keyBy(fn (Permission $p) => Str::before($p->name, ' '));

                return [
                    'verbs' => $byVerb->only(AdminAccess::VERBS),
                    'other' => $byVerb->except(AdminAccess::VERBS),
                ];
            });

        $used = $all->filter(fn (Permission $p) => $p->roles->isNotEmpty())->count();

        return view('livewire.admin.permissions.index', [
            'rows' => $rows,
            'shown' => $rows->sum(fn (array $row) => $row['verbs']->count() + $row['other']->count()),
            'verbs' => AdminAccess::VERBS,
            'roles' => Role::orderBy('name')->pluck('name'),
            // Modules whose permissions are actually enforced; the rest are admin-only screens.
            'enforced' => [...array_merge(...array_values(AdminAccess::SECTIONS)), 'file manager', 'admin panel', 'dealer portal', 'delivery portal'],
            'stats' => [
                'total' => $all->count(),
                'modules' => $all->groupBy($module)->count(),
                'used' => $used,
                'unused' => $all->count() - $used,
            ],
        ])->layout('layouts.admin', ['title' => 'Permissions']);
    }
}
