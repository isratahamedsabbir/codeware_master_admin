<?php

namespace App\Livewire\Admin\Roles;

use App\Concerns\ConfirmsPassword;
use App\Concerns\StaysOnForm;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use ConfirmsPassword, StaysOnForm;

    public ?int $roleId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    /** A new role starts with the Admin Panel login ticked. */
    public array $selectedPermissions = ['access admin panel'];

    /** Which panel each "access …" permission opens — shown as Login URL, not in the grid. */
    private const PORTALS = [
        'access admin panel' => ['key' => 'admin', 'label' => 'Admin Panel', 'role' => 'admin'],
        'access dealer portal' => ['key' => 'dealer', 'label' => 'Dealer Portal', 'role' => 'dealer'],
        'access delivery portal' => ['key' => 'delivery', 'label' => 'Delivery Portal', 'role' => 'delivery_boy'],
    ];

    /**
     * The same two switches the roles table carries, editable here too so a
     * role can be set up in one pass instead of saved and then toggled.
     */
    #[Validate('boolean')]
    public bool $mfaEnabled = false;

    #[Validate('boolean')]
    public bool $recaptchaEnabled = false;

    public function mount(?int $id = null): void
    {
        if ($id) {
            $role = Role::findOrFail($id);
            $this->roleId = $id;
            $this->name = $role->name;
            $this->selectedPermissions = $role->permissions->pluck('name')->toArray();
            $this->mfaEnabled = (bool) $role->mfa_enabled;
            $this->recaptchaEnabled = (bool) $role->recaptcha_enabled;
        }
    }

    public function toggleGroup(string $group): void
    {
        $names = collect($this->permissionGroups()[$group]['permissions'] ?? [])->pluck('name')->toArray();

        $allSelected = collect($names)->every(fn (string $name) => in_array($name, $this->selectedPermissions));

        $this->selectedPermissions = $allSelected
            ? array_values(array_diff($this->selectedPermissions, $names))
            : array_values(array_unique(array_merge($this->selectedPermissions, $names)));
    }

    public function save(): void
    {
        $this->validate();

        if (! $this->passwordConfirmed('save')) {
            return;
        }

        $name = Str::slug($this->name);

        $creating = $this->roleId === null;

        // On both paths: the two switches are part of what a role *is*, not a
        // separate step, and leaving them out of the create branch would make a
        // brand new role come out with the table's toggles out of step with
        // what was just checked on the form that made it.
        $requirements = [
            'mfa_enabled' => $this->mfaEnabled,
            'recaptcha_enabled' => $this->recaptchaEnabled,
        ];

        if ($this->roleId) {
            $role = Role::findOrFail($this->roleId);
            $before = $role->permissions->pluck('name')->all();

            // The code knows these by name ("delivery_boy" must not become "delivery-boy").
            if (in_array($role->name, ['staff', 'dealer', 'delivery_boy', 'customer'], true)) {
                $name = $role->name;
            }

            if ($role->name !== 'admin') {
                $role->update(['name' => $name, 'guard_name' => 'web'] + $requirements);
            } else {
                $role->update($requirements);
            }
            $role->syncPermissions($this->selectedPermissions);
            $this->dispatch('notify', message: 'Role updated successfully');
        } else {
            $before = [];
            $role = Role::create(['name' => $name, 'guard_name' => 'web', 'status' => 'active'] + $requirements);
            $role->syncPermissions($this->selectedPermissions);
            $this->dispatch('notify', message: 'Role created successfully');
        }

        AdminActivity::log(
            $creating ? 'created' : 'updated',
            "Role: {$role->name}".AdminActivity::diff($before, $role->fresh()->permissions->pluck('name')),
        );

        $this->stayOnForm($creating, 'admin.roles.edit', $role->id);
    }

    public function permissionGroups(): array
    {
        $groups = [];

        foreach (Permission::orderBy('name')->get() as $permission) {
            if (isset(self::PORTALS[$permission->name])) {
                continue;
            }

            $parts = explode(' ', $permission->name);
            $group = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : 'general';
            $groups[$group]['label'] = Str::title($group);
            $groups[$group]['permissions'][] = $permission;
        }

        ksort($groups);

        return $groups;
    }

    /**
     * The permission table: one row per module, a column per common verb.
     *
     * @return array{rows: array<string, array<string, mixed>>, columns: array<string, array<int, string>>, all: array<int, string>}
     */
    private function matrix(): array
    {
        // Modules whose permissions are actually enforced; the rest are admin-only screens.
        $enforced = AdminAccess::enforcedNouns();

        $rows = [];
        $columns = array_fill_keys(AdminAccess::VERBS, []);
        $all = [];

        foreach ($this->permissionGroups() as $module => $group) {
            $row = ['label' => $group['label'], 'used' => in_array($module, $enforced, true), 'verbs' => [], 'other' => [], 'names' => []];

            foreach ($group['permissions'] as $permission) {
                $verb = Str::before($permission->name, ' ');

                if (isset($columns[$verb])) {
                    $row['verbs'][$verb] = $permission->name;
                    $columns[$verb][] = $permission->name;
                } else {
                    $row['other'][$verb] = $permission->name;
                }

                $row['names'][] = $all[] = $permission->name;
            }

            $rows[$module] = $row;
        }

        return ['rows' => $rows, 'columns' => $columns, 'all' => $all];
    }

    /**
     * The Login URL rows. A built-in role cannot lose its own panel, and admin,
     * staff and dealer accounts can never be delivery riders.
     *
     * @return array<string, array{label: string, url: string, locked: bool, note: ?string}>
     */
    private function portals(?Role $role): array
    {
        $portals = [];

        foreach (self::PORTALS as $permission => $portal) {
            $builtIn = $role?->name === $portal['role'];
            $blocked = $portal['key'] === 'delivery' && in_array($role?->name, User::DELIVERY_INELIGIBLE_ROLES, true);

            $portals[$permission] = [
                'label' => $portal['label'],
                'icon' => ['admin' => 'computer-desktop', 'dealer' => 'building-storefront', 'delivery' => 'truck'][$portal['key']],
                // A locked box shows what the role really has, not the stored permission.
                'on' => $builtIn,
                'url' => (string) config("app.{$portal['key']}_url"),
                'locked' => $builtIn || $blocked,
                'note' => match (true) {
                    $blocked => 'Not available to this role.',
                    $portal['key'] === 'dealer' => 'The user also needs a dealer assigned.',
                    default => null,
                },
            ];
        }

        return $portals;
    }

    public function render()
    {
        $role = $this->roleId ? Role::findOrFail($this->roleId) : null;

        return view('livewire.admin.roles.form', [
            'matrix' => $this->matrix(),
            'role' => $role,
            'portals' => $this->portals($role),
        ])->layout('layouts.admin', ['title' => $this->roleId ? 'Edit Role' : 'New Role']);
    }
}
