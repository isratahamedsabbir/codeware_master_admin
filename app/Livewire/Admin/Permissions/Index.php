<?php

namespace App\Livewire\Admin\Permissions;

use App\Concerns\ConfirmsPassword;
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** "What can this role do?" — pick a role, switch things on or off, save. */
class Index extends Component
{
    use ConfirmsPassword;

    /** Which panel a role signs in to is chosen on the role form, which has the rules for it. */
    private const PORTALS = ['access admin panel', 'access dealer portal', 'access delivery portal'];

    private const PHRASES = ['view' => 'Can view', 'create' => 'Can add new', 'update' => 'Can edit', 'delete' => 'Can delete', 'upload' => 'Can upload', 'manage' => 'Can manage', 'use' => 'Can use', 'refund' => 'Can refund'];

    #[Url(as: 'role')]
    public ?int $roleId = null;

    /** @var array<int, string> the switches as they are on screen */
    public array $selected = [];

    /** @var array<int, string> the switches as last saved, to tell whether anything changed */
    public array $saved = [];

    public bool $showCreateModal = false;

    #[Validate('required|string|max:255')]
    public string $newName = '';

    public function mount(): void
    {
        $role = ($this->roleId ? Role::find($this->roleId) : null)
            ?? Role::where('name', '!=', 'admin')->whereHas('permissions', fn ($q) => $q->where('name', 'access admin panel'))->orderBy('name')->first()
            ?? Role::orderBy('name')->first();

        $this->load($role);
    }

    public function selectRole(int $id): void
    {
        $this->load(Role::findOrFail($id));
    }

    public function save(): void
    {
        Gate::authorize('access-admin-system');

        $role = Role::findOrFail($this->roleId);

        // admin always has everything.
        abort_if($role->name === 'admin', 403);

        if (! $this->passwordConfirmed('save')) {
            return;
        }

        $before = $role->permissions->pluck('name')->all();

        // Only what this screen offers is changed; panel access stays as it is.
        $names = Permission::whereIn('name', array_diff($this->selected, self::PORTALS))->pluck('name')
            ->merge($role->permissions->pluck('name')->intersect(self::PORTALS));

        $role->syncPermissions($names->all());

        $this->load($role->fresh());

        AdminActivity::log('updated', "Role: {$role->name}".AdminActivity::diff($before, $names));
        $this->dispatch('notify', message: 'Permissions saved.');
    }

    public function discard(): void
    {
        $this->selected = $this->saved;
    }

    private function load(?Role $role): void
    {
        $this->roleId = $role?->id;
        $this->selected = $this->saved = $role
            ? $role->permissions()->pluck('name')->diff(self::PORTALS)->sort()->values()->all()
            : [];
    }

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

    public function render()
    {
        // Modules whose permissions are actually enforced; the rest are admin-only screens.
        $enforced = AdminAccess::enforcedNouns();

        $modules = Permission::whereNotIn('name', self::PORTALS)->orderBy('name')->get()
            // "view product categories" belongs to "product categories".
            ->groupBy(fn (Permission $p) => Str::contains($p->name, ' ') ? Str::after($p->name, ' ') : 'general')
            ->sortKeys()
            ->map(fn ($permissions, string $module) => [
                'used' => in_array($module, $enforced, true),
                'items' => $permissions
                    ->sortBy(function (Permission $p) {
                        $at = array_search(Str::before($p->name, ' '), AdminAccess::VERBS, true);

                        return $at === false ? count(AdminAccess::VERBS) : $at;
                    })
                    ->map(fn (Permission $p) => [
                        'name' => $p->name,
                        'label' => self::PHRASES[Str::before($p->name, ' ')] ?? Str::ucfirst(Str::before($p->name, ' ')),
                    ])
                    ->values(),
            ]);

        $roles = Role::orderBy('name')->get();

        return view('livewire.admin.permissions.index', [
            'roles' => $roles,
            'role' => $roles->firstWhere('id', $this->roleId),
            // Screens that do something come first; admin-only ones are tucked underneath.
            'modules' => $modules->filter(fn (array $m) => $m['used']),
            'adminOnly' => $modules->reject(fn (array $m) => $m['used']),
        ])->layout('layouts.admin', ['title' => 'Permissions']);
    }
}
