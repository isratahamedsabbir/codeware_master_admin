<?php

use App\Livewire\Admin\Profile;
use App\Livewire\Admin\Users\Form;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create(['password' => 'old-password']);
    $this->profile = 'http://'.config('app.admin_host').'/profile';

    // A real session login, not actingAs(): what is being tested is what the
    // session itself is worth on the next request.
    $this->withSession([Auth::guard('web')->getName() => $this->admin->id])->get($this->profile)->assertOk();
    Auth::forgetGuards();
});

it('ends an open session when the password is changed elsewhere', function () {
    User::find($this->admin->id)->update(['password' => 'new-password']);

    $this->get($this->profile)->assertRedirect();
    expect(Auth::check())->toBeFalse();
});

it('keeps the session when something else changes', function () {
    User::find($this->admin->id)->update(['name' => 'Renamed']);

    $this->get($this->profile)->assertOk();
});

it('refreshes the signed-in user when they change their own password', function () {
    Livewire::actingAs($this->admin)->test(Profile::class)
        ->set('current_password', 'old-password')
        ->set('password', 'new-password-1')
        ->set('password_confirmation', 'new-password-1')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Auth::user()->password)->toBe($this->admin->fresh()->password);
});

it('refreshes the signed-in user when they edit themselves in the Users form', function () {
    // A separate instance from the one the form loads, as in a real request.
    $this->actingAs(User::find($this->admin->id));

    Livewire::test(Form::class, ['id' => $this->admin->id])
        ->set('password', 'new-password-1')
        ->call('save')
        ->assertHasNoErrors();

    expect(Auth::user()->password)->toBe($this->admin->fresh()->password);
});
