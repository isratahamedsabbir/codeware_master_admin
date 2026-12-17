<?php

use App\Models\User;
use App\Support\SocialAccount;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Two\User as SocialiteUser;
use Spatie\Permission\Models\Role;

function providerUser(string $email, string $id = 'google-1'): SocialiteUser
{
    return (new SocialiteUser)->map(['id' => $id, 'name' => 'Jane', 'email' => $email]);
}

it('takes an unverified account away from whoever registered it', function () {
    $squatted = User::factory()->unverified()->withTwoFactor()->create([
        'email' => 'jane@example.com',
        'password' => 'strangers-password',
        'provider' => 'google',
        'provider_id' => 'strangers-google',
    ]);
    $squatted->createToken('stranger');
    $squatted->passkeys()->create([
        'name' => 'Stranger',
        'credential_id' => 'stranger-key',
        'credential' => ['type' => 'public-key'],
        'user_handle' => 'stranger',
        'attestation_type' => 'none',
    ]);

    $user = SocialAccount::findOrCreate('google', providerUser('jane@example.com'))->fresh();

    expect($user->id)->toBe($squatted->id)
        ->and(Hash::check('strangers-password', $user->password))->toBeFalse()
        ->and($user->tokens()->count())->toBe(0)
        ->and($user->passkeys()->count())->toBe(0)
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->provider_id)->toBe('google-1')
        ->and($user->email_verified_at)->not->toBeNull();
});

it('links a verified account without touching its password', function () {
    $existing = User::factory()->create(['email' => 'jane@example.com', 'password' => 'my-own-password']);

    $user = SocialAccount::findOrCreate('google', providerUser('jane@example.com'))->fresh();

    expect($user->id)->toBe($existing->id)
        ->and($user->provider_id)->toBe('google-1')
        ->and(Hash::check('my-own-password', $user->password))->toBeTrue();
});

it('leaves the password of an account an admin gave a role', function () {
    Role::findOrCreate('staff', 'web');
    $staff = User::factory()->unverified()->create(['email' => 'staff@example.com', 'password' => 'given-by-admin']);
    $staff->assignRole('staff');

    $user = SocialAccount::findOrCreate('google', providerUser('staff@example.com'))->fresh();

    expect(Hash::check('given-by-admin', $user->password))->toBeTrue();
});

it('marks a new social account verified', function () {
    $user = SocialAccount::findOrCreate('google', providerUser('new@example.com'));

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
