<?php

use App\Livewire\Admin\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('generates a password that can be saved as the new one', function () {
    $user = User::factory()->create(['password' => 'old-Password-1!']);

    $component = Livewire::actingAs($user)->test(Profile::class)->call('generatePassword');

    $password = $component->get('password');

    expect($password)->toHaveLength(16)
        ->and($component->get('password_confirmation'))->toBe($password);

    $component->set('current_password', 'old-Password-1!')->call('updatePassword')->assertHasNoErrors();

    expect(Hash::check($password, $user->fresh()->password))->toBeTrue();
});
