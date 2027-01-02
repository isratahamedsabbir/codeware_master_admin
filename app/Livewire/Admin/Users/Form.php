<?php

namespace App\Livewire\Admin\Users;

use App\Concerns\ConfirmsPassword;
use App\Models\ProductDealer;
use App\Models\User;
use App\Models\UserDocument;
use App\Support\AdminActivity;
use App\Support\SafeUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use ConfirmsPassword, WithFileUploads;

    public ?int $userId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|email|max:255')]
    public string $email = '';

    public string $password = '';

    public array $selectedRoles = [];

    /**
     * Dealer ids this user can log into the Dealer Portal for — a user can be
     * assigned to more than one dealer, see User::dealers().
     *
     * @var array<int, int>
     */
    public array $dealer_ids = [];

    /** A freshly-chosen upload, previewed via ->temporaryUrl() until saved. */
    public $photo = null;

    /** The currently stored photo path (editing only), for preview/removal/deletion. */
    public ?string $existingPhotoPath = null;

    public bool $removePhoto = false;

    /**
     * Either the existing stored signature path (unchanged), a fresh
     * "data:image/png;base64,..." string just drawn on the signature pad, or
     * null (no signature / explicitly cleared).
     */
    public ?string $signature = null;

    /** Freshly-chosen document uploads, pending until uploadDocuments() persists them. */
    public array $newDocuments = [];

    public function mount(?int $id = null): void
    {
        if ($id) {
            if ($id === 1) {
                $this->dispatch('notify', message: 'The primary admin account cannot be edited');
                $this->redirect(route('admin.users'), navigate: true);

                return;
            }

            $user = User::findOrFail($id);
            $this->userId = $id;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->selectedRoles = $user->roles->pluck('name')->all();
            $this->dealer_ids = $user->dealers->pluck('id')->all();
            $this->signature = $user->signature;
            $this->existingPhotoPath = $user->photo;

            return;
        }

        // New users default to 'customer' — the same role a public
        // registration gets (see CreateNewUser) — rather than no role at all.
        // An inactive role is hidden from the picker and locks the account out
        // on login, so it is never preselected.
        $this->selectedRoles = Role::where('name', 'customer')->where('status', 'active')->pluck('name')->all();
    }

    /**
     * The delivery_boy role can't be combined with admin/staff/dealer — only
     * a customer account can be a delivery rider.
     */
    private function hasDeliveryRoleConflict(): bool
    {
        return array_intersect(User::portalRoleNames('delivery'), $this->selectedRoles) !== []
            && array_intersect(User::DELIVERY_INELIGIBLE_ROLES, $this->selectedRoles) !== [];
    }

    public function updatedPhoto(): void
    {
        $this->validate(['photo' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:2048']);
        $this->removePhoto = false;
    }

    /**
     * Uploads any pending documents against an already-saved user — a new user
     * has no id to attach them to, so the Documents section only appears once
     * editing an existing one (see the Blade view).
     */
    public function uploadDocuments(): void
    {
        $this->validate([
            'newDocuments.*' => 'file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,webp,avif',
        ]);

        foreach ($this->newDocuments as $file) {
            $path = $file->storeAs('user-documents', Str::uuid().'.'.SafeUpload::extension($file), UserDocument::DISK);

            UserDocument::create([
                'user_id' => $this->userId,
                'name' => $file->getClientOriginalName(),
                'file' => $path,
            ]);
        }

        $this->newDocuments = [];
        $this->dispatch('notify', message: 'Document(s) uploaded successfully');
    }

    public function deleteDocument(int $documentId): void
    {
        $document = UserDocument::where('user_id', $this->userId)->findOrFail($documentId);

        Storage::disk(UserDocument::DISK)->delete($document->file);

        $document->delete();

        $this->dispatch('notify', message: 'Document deleted');
    }

    /**
     * Wipes every second factor on the account (passkeys, authenticator app +
     * its recovery codes, emailed code) for someone who can no longer answer
     * their challenge. Their password still works; if a policy requires MFA for
     * their role, the next login lands on the enrolment screen where they
     * register fresh factors (see EnsureMfaEnforced). Sessions are dropped so a
     * stale login cannot outlive the factors it was approved with.
     */
    public function resetMfa(): void
    {
        if (! $this->userId || ! $this->passwordConfirmed('resetMfa')) {
            return;
        }

        if ($this->userId === auth()->id()) {
            $this->dispatch('notify', message: 'Manage your own two-factor settings from your profile');

            return;
        }

        $user = User::findOrFail($this->userId);

        DB::transaction(function () use ($user) {
            $user->passkeys()->delete();
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'email_otp_enabled_at' => null,
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        AdminActivity::log('updated', "Reset two-factor authentication for user: {$user->email}");
        $this->dispatch('notify', message: 'Two-factor data cleared. The user can set it up again.');
    }

    public function save(): void
    {
        if ($this->userId === 1) {
            $this->dispatch('notify', message: 'The primary admin account cannot be edited');
            $this->redirect(route('admin.users'), navigate: true);

            return;
        }

        if ($this->hasDeliveryRoleConflict()) {
            $this->addError('selectedRoles', 'The delivery_boy role cannot be combined with admin, staff or dealer.');

            return;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [$this->userId ? 'nullable' : 'required', 'string', Password::default()],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
            'dealer_ids' => ['array'],
            'dealer_ids.*' => ['integer', 'exists:product_dealers,id'],
        ]);

        $user = $this->userId
            ? User::findOrFail($this->userId)
            : new User;

        $creating = ! $this->userId;
        $before = $creating ? [] : $user->roles->pluck('name')->all();
        $roles = $this->assignableRoles($before);
        $rolesChanged = array_diff($roles, $before) !== [] || array_diff($before, $roles) !== [];

        // The same rule as the API. It also means there is always an admin left.
        if ($rolesChanged && $user->is(auth()->user())) {
            $this->addError('selectedRoles', 'You cannot change your own roles. Ask another admin.');

            return;
        }

        // Whatever lets somebody in or decides what they may do.
        $givesAccess = $creating
            ? array_diff($roles, ['customer']) !== []
            : $rolesChanged || $this->password !== '' || $user->email !== $data['email'];

        if ($givesAccess && ! $this->passwordConfirmed('save')) {
            return;
        }

        $changes = collect([
            ! $creating && $user->email !== $data['email'] ? "email was {$user->email}" : null,
            ! $creating && $this->password !== '' ? 'password changed' : null,
        ])->filter()->implode(', ');

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->signature = $this->persistSignature($user);
        $user->photo = $this->persistPhoto();

        if ($this->password) {
            $user->password = $this->password;
        }

        $user->save();

        AdminActivity::log(
            $creating ? 'created' : 'updated',
            "User: {$user->email}".($changes !== '' ? " ({$changes})" : '').($rolesChanged ? ' — roles'.AdminActivity::diff($before, $roles) : ''),
        );

        // Changing your own password here must not count as somebody else changing
        // it: the session is checked against the signed-in user's password hash.
        if ($user->is(auth()->user())) {
            auth()->setUser($user);
        }

        $user->syncRoles($roles);

        // Only a user with the 'dealer' role may hold dealer assignments — sync
        // an empty set instead of $this->dealer_ids when the role isn't selected,
        // so removing the role also revokes any access-dealer-portal already
        // granted through a prior assignment (see the gate in AppServiceProvider).
        $dealerIds = array_intersect(User::portalRoleNames('dealer'), $this->selectedRoles) !== [] ? $this->dealer_ids : [];
        $user->dealers()->sync($dealerIds);

        $this->dispatch('notify', message: $creating ? 'User created successfully' : 'User updated successfully');

        $this->redirect(route('admin.users.edit', $user->id), navigate: true);
    }

    /**
     * The ticked roles that may be given: active ones, and switched-off ones the
     * user already holds. A switched-off role ("Your account access has been
     * disabled") locks the account, so it is never handed out — and never dropped
     * by an unrelated edit either, which would silently unlock the account.
     *
     * @param  list<string>  $held
     * @return list<string>
     */
    private function assignableRoles(array $held): array
    {
        return Role::whereIn('name', $this->selectedRoles)
            ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('name', $held))
            ->pluck('name')->all();
    }

    /**
     * Resolves $this->signature into the path that should be stored on the
     * user: decodes and saves a freshly-drawn "data:image/..." string (deleting
     * the old file first), deletes the old file and returns null when cleared,
     * or passes an already-stored path through untouched.
     */
    private function persistSignature(User $user): ?string
    {
        if ($this->signature === $user->signature) {
            return $this->signature;
        }

        if ($user->signature && Storage::disk('public')->exists($user->signature)) {
            Storage::disk('public')->delete($user->signature);
        }

        if ($this->signature === null) {
            return null;
        }

        [, $encoded] = explode(',', $this->signature, 2);
        $path = 'signatures/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, base64_decode($encoded));

        return $path;
    }

    /**
     * Resolves the profile photo to store: a freshly-chosen upload replaces
     * (and deletes) any existing one, an explicit removal deletes it and
     * returns null, otherwise the existing path passes through untouched.
     */
    private function persistPhoto(): ?string
    {
        if ($this->photo) {
            if ($this->existingPhotoPath && Storage::disk('public')->exists($this->existingPhotoPath)) {
                Storage::disk('public')->delete($this->existingPhotoPath);
            }

            return $this->photo->storeAs(
                'profiles',
                Str::uuid()->toString().'.'.SafeUpload::extension($this->photo),
                'public',
            );
        }

        if ($this->removePhoto) {
            if ($this->existingPhotoPath && Storage::disk('public')->exists($this->existingPhotoPath)) {
                Storage::disk('public')->delete($this->existingPhotoPath);
            }

            return null;
        }

        return $this->existingPhotoPath;
    }

    /**
     * Which second factors the edited account currently has, for the sidebar card.
     *
     * @return array{passkeys: int, totp: bool, email: bool, any: bool}
     */
    private function mfaState(): array
    {
        $user = User::findOrFail($this->userId);

        $passkeys = $user->passkeys()->count();
        $totp = filled($user->two_factor_secret);
        $email = $user->email_otp_enabled_at !== null;

        return [
            'passkeys' => $passkeys,
            'totp' => $totp,
            'email' => $email,
            'any' => $passkeys > 0 || $totp || $email,
        ];
    }

    public function render()
    {
        return view('livewire.admin.users.form', [
            'roles' => Role::withCount('permissions')
                ->where(fn ($q) => $q->where('status', 'active')
                    ->when($this->userId, fn ($q) => $q->orWhereHas('users', fn ($u) => $u->whereKey($this->userId))))
                ->orderBy('name')->get(),
            'dealers' => ProductDealer::orderBy('name')->get(['id', 'name']),
            'mfa' => $this->userId ? $this->mfaState() : null,
            'documents' => $this->userId
                ? UserDocument::where('user_id', $this->userId)->latest()->get()
                : collect(),
        ])->layout('layouts.admin', ['title' => $this->userId ? 'Edit User' : 'New User']);
    }
}
