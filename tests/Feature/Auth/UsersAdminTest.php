<?php

use App\Livewire\Admin\Users\Form as UsersForm;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Admin\Users\Show as UsersShow;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductDealer;
use App\Models\User;
use App\Models\UserDocument;
use App\Models\Wishlist;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    Role::findOrCreate('admin', 'web');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);

    $this->role = Role::findOrCreate('manager', 'web');
});

it('renders users index', function () {
    Livewire::test(UsersIndex::class)->assertStatus(200);
});

it('displays users in the table', function () {
    User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
    Livewire::test(UsersIndex::class)->assertSee('Jane Doe');
});

it('shows the generated unique code between the name and email in the table', function () {
    $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

    Livewire::test(UsersIndex::class)
        ->assertSeeInOrder(['Jane Doe', $user->code, 'jane@example.com']);
});

it('can filter users by role', function () {
    User::factory()->create(['name' => 'Manager User', 'email' => 'manager@example.com'])->assignRole('manager');
    User::factory()->create(['name' => 'Plain User', 'email' => 'plain@example.com']);

    Livewire::test(UsersIndex::class)
        ->set('roleFilter', 'manager')
        ->assertSee('Manager User')
        ->assertDontSee('Plain User');
});

it('renders user form for creation', function () {
    Livewire::test(UsersForm::class)->assertStatus(200);
});

it('renders user form for editing', function () {
    $user = User::factory()->create(['name' => 'Editable User', 'email' => 'editable@example.com']);
    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->assertStatus(200)
        ->assertSet('name', 'Editable User');
});

it('does not show inactive roles in the user form', function () {
    $this->role->update(['status' => 'inactive']);

    $html = Livewire::test(UsersForm::class)->html();

    expect($html)->not->toContain('manager');
});

it('does not pre-select a role that has since become inactive', function () {
    $user = User::factory()->create()->assignRole('manager');
    $this->role->update(['status' => 'inactive']);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->assertSet('selectedRoles', [])
        ->assertDontSee('manager');
});

it('can create a user with a role', function () {
    Livewire::test(UsersForm::class)
        ->set('name', 'New Person')
        ->set('email', 'person@example.com')
        ->set('password', 'password123')
        ->set('selectedRoles', ['manager'])
        ->call('save');

    $user = User::where('email', 'person@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->hasRole('manager'))->toBeTrue();
    expect($user->hasRole('admin'))->toBeFalsy();
});

it('can update a user and sync roles', function () {
    $user = User::factory()->create()->assignRole('manager');

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('name', 'Renamed User')
        ->set('email', 'renamed@example.com')
        ->set('selectedRoles', [])
        ->call('save');

    expect($user->fresh()->name)->toBe('Renamed User');
    expect($user->fresh()->email)->toBe('renamed@example.com');
    expect($user->fresh()->roles)->toBeEmpty();
});

it('validates unique email on update', function () {
    $user = User::factory()->create(['email' => 'keep@example.com']);
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('email', 'taken@example.com')
        ->call('save')
        ->assertHasErrors(['email']);
});

it('assigns a user to more than one dealer when the dealer role is selected', function () {
    Role::findOrCreate('dealer', 'web');
    $dealerA = ProductDealer::factory()->create();
    $dealerB = ProductDealer::factory()->create();

    Livewire::test(UsersForm::class)
        ->set('name', 'Dealer Rep')
        ->set('email', 'rep@example.com')
        ->set('password', 'password123')
        ->set('selectedRoles', ['dealer'])
        ->set('dealer_ids', [$dealerA->id, $dealerB->id])
        ->call('save');

    $user = User::where('email', 'rep@example.com')->sole();
    expect($user->dealers->pluck('id')->sort()->values()->all())->toBe([$dealerA->id, $dealerB->id]);
});

it('updates a user\'s assigned dealers, removing ones no longer selected', function () {
    Role::findOrCreate('dealer', 'web');
    $dealerA = ProductDealer::factory()->create();
    $dealerB = ProductDealer::factory()->create();
    $user = User::factory()->create()->assignRole('dealer');
    $user->dealers()->attach([$dealerA->id, $dealerB->id]);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->assertSet('dealer_ids', fn ($ids) => in_array($dealerA->id, $ids) && in_array($dealerB->id, $ids))
        ->set('dealer_ids', [$dealerA->id])
        ->call('save');

    expect($user->fresh()->dealers->pluck('id')->all())->toBe([$dealerA->id]);
});

it('revokes a user\'s dealer assignments when the dealer role is removed', function () {
    Role::findOrCreate('dealer', 'web');
    $dealer = ProductDealer::factory()->create();
    $user = User::factory()->create()->assignRole('dealer');
    $user->dealers()->attach($dealer->id);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('selectedRoles', [])
        ->call('save');

    expect($user->fresh()->dealers)->toBeEmpty();
});

it('uploads documents against an existing user', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('newDocuments', [
            UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('photo-id.jpg'),
        ])
        ->call('uploadDocuments');

    expect($user->documents()->count())->toBe(2);
    $document = $user->documents()->where('name', 'nid.pdf')->sole();
    Storage::disk('public')->assertExists($document->file);
});

it('rejects a document of an unsupported file type', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('newDocuments', [UploadedFile::fake()->create('malware.exe', 10)])
        ->call('uploadDocuments')
        ->assertHasErrors(['newDocuments.0']);

    expect($user->documents()->count())->toBe(0);
});

it('lists uploaded documents by name, without showing who uploaded them', function () {
    $user = User::factory()->create();
    $user->documents()->create(['name' => 'nid.pdf', 'file' => 'user-documents/x.pdf']);

    $html = Livewire::test(UsersForm::class, ['id' => $user->id])->html();

    expect($html)->toContain('nid.pdf')
        ->not->toContain('uploaded by')
        ->not->toContain('Uploaded by');
});

it('deletes a user document', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Storage::disk('public')->put('user-documents/doc.pdf', 'contents');
    $document = UserDocument::create(['user_id' => $user->id, 'name' => 'doc.pdf', 'file' => 'user-documents/doc.pdf']);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->call('deleteDocument', $document->id);

    expect(UserDocument::find($document->id))->toBeNull();
    Storage::disk('public')->assertMissing('user-documents/doc.pdf');
});

it('cannot delete own account', function () {
    Livewire::test(UsersIndex::class)
        ->call('confirmDelete', $this->admin->id)
        ->call('delete');

    expect(User::find($this->admin->id))->not->toBeNull();
});

it('can delete another user', function () {
    $user = User::factory()->create();

    Livewire::test(UsersIndex::class)
        ->call('confirmDelete', $user->id)
        ->call('delete');

    expect(User::find($user->id))->toBeNull();
});

it('can block and unblock another user', function () {
    $user = User::factory()->create(['is_blocked' => false]);

    Livewire::test(UsersIndex::class)->call('toggleBlock', $user->id);
    expect($user->fresh()->is_blocked)->toBeTrue();

    Livewire::test(UsersIndex::class)->call('toggleBlock', $user->id);
    expect($user->fresh()->is_blocked)->toBeFalse();
});

it('cannot block own account', function () {
    Livewire::test(UsersIndex::class)->call('toggleBlock', $this->admin->id);

    expect($this->admin->fresh()->is_blocked)->toBeFalse();
});

it('ends the sessions of a user when they are blocked', function () {
    $user = User::factory()->create();
    DB::table('sessions')->insert([
        'id' => 'session-blocked-user', 'user_id' => $user->id,
        'ip_address' => '127.0.0.1', 'user_agent' => 'test',
        'payload' => 'x', 'last_activity' => time(),
    ]);

    Livewire::test(UsersIndex::class)->call('toggleBlock', $user->id);

    expect(DB::table('sessions')->where('id', 'session-blocked-user')->exists())->toBeFalse();
});

it('can give a customer the delivery_boy role', function () {
    Role::findOrCreate('customer', 'web');
    Role::findOrCreate('delivery_boy', 'web');
    $user = User::factory()->create()->assignRole('customer');

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('selectedRoles', ['customer', 'delivery_boy'])
        ->call('save')
        ->assertHasNoErrors();

    expect($user->fresh()->hasRole('delivery_boy'))->toBeTrue()
        ->and($user->fresh()->isDeliveryBoy())->toBeTrue();
});

it('rejects combining the delivery_boy role with admin, staff or dealer', function (string $role) {
    Role::findOrCreate($role, 'web');
    Role::findOrCreate('delivery_boy', 'web');
    $user = User::factory()->create()->assignRole($role);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->set('selectedRoles', [$role, 'delivery_boy'])
        ->call('save')
        ->assertHasErrors(['selectedRoles']);

    expect($user->fresh()->hasRole('delivery_boy'))->toBeFalse();
})->with(['admin', 'staff', 'dealer']);

it('does not touch sessions when a user is unblocked', function () {
    $user = User::factory()->create(['is_blocked' => true]);
    DB::table('sessions')->insert([
        'id' => 'session-unblocked-user', 'user_id' => $user->id,
        'ip_address' => '127.0.0.1', 'user_agent' => 'test',
        'payload' => 'x', 'last_activity' => time(),
    ]);

    Livewire::test(UsersIndex::class)->call('toggleBlock', $user->id);

    expect($user->fresh()->is_blocked)->toBeFalse();
    expect(DB::table('sessions')->where('id', 'session-unblocked-user')->exists())->toBeTrue();
});

it('lets an admin reset another user\'s two-factor data from the edit page', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt('[]'),
        'two_factor_confirmed_at' => now(),
        'email_otp_enabled_at' => now(),
    ])->save();
    DB::table('passkeys')->insert([
        'user_id' => $user->id,
        'name' => 'Laptop',
        'credential_id' => 'abc',
        'credential' => '{}',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::test(UsersForm::class, ['id' => $user->id])
        ->assertSee('Reset two-factor data')
        ->call('resetMfa');

    $user->refresh();

    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->email_otp_enabled_at)->toBeNull()
        ->and(DB::table('passkeys')->where('user_id', $user->id)->count())->toBe(0);
});

it('does not reset the signed-in admin\'s own two-factor data from the edit page', function () {
    $this->admin->forceFill(['email_otp_enabled_at' => now()])->save();

    Livewire::test(UsersForm::class, ['id' => $this->admin->id])->call('resetMfa');

    expect($this->admin->refresh()->email_otp_enabled_at)->not->toBeNull();
});

it('shows only the picked user\'s orders on the history page', function () {
    $customer = User::factory()->create();
    $mine = Order::factory()->create(['user_id' => $customer->id]);
    $other = Order::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::test(UsersShow::class, ['user' => $customer])
        ->assertSee($mine->order_number)
        ->assertDontSee($other->order_number);
});

it('links each user to their history page', function () {
    $user = User::factory()->create(['name' => 'Jane Doe']);
    Wishlist::create(['user_id' => $user->id, 'product_id' => Product::factory()->create()->id]);

    Livewire::test(UsersIndex::class)->assertSee(route('admin.users.show', $user->id));

    $this->get(route('admin.users.show', $user->id))->assertOk()->assertSee('Jane Doe')->assertSee('Wishlist');

    Livewire::test(UsersShow::class, ['user' => $user])
        ->assertDontSee('Reviews')
        ->call('selectTab', 'wishlist')
        ->assertDontSee('This user has not placed any order yet.');
});
