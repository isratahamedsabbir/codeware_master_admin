<?php

use App\Livewire\Admin\Profile;
use App\Models\User;
use Livewire\Livewire;

it('offers to generate a password beside the new password fields', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Profile::class)
        ->assertSeeHtml('data-test="generate-password-button"')
        ->assertSeeHtml('autocomplete="new-password"');
});

it('puts the generator on every theme reset password page', function () {
    foreach (glob(base_path('themes/*/views/auth/reset-password.blade.php')) as $view) {
        expect(file_get_contents($view))->toContain('<x-password-generator />');
    }
});
