<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Maps a Google/Facebook identity onto a `users` row — shared by the storefront's
 * session login (Auth\SocialLoginController) and the API's token login
 * (Api\V1\Auth\SocialAuthController), so both link accounts the same way.
 */
class SocialAccount
{
    public const PROVIDERS = ['google', 'facebook'];

    public static function configured(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"));
    }

    public static function findOrCreate(string $provider, SocialiteUser $socialUser): User
    {
        $user = User::where('provider', $provider)->where('provider_id', $socialUser->getId())->first();

        if ($user) {
            return $user;
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user && self::mayBeSquatted($user)) {
            return self::reclaim($user, $provider, $socialUser);
        }

        if ($user) {
            $user->forceFill([
                'provider' => $user->provider ?? $provider,
                'provider_id' => $user->provider_id ?? $socialUser->getId(),
            ])->save();

            return $user;
        }

        $user = User::create([
            'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
            'email' => $socialUser->getEmail(),
            'password' => Str::random(40),
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
        ]);

        // Not mass assignable, so create() would drop it.
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * Whether whoever set this account up may not be the owner of its address.
     *
     * Nobody has to prove an address to register with it, so an unverified account
     * may have been opened by a stranger waiting for the real owner to arrive
     * through Google. One holding a role beyond customer was granted it by an
     * admin, who has vouched for it.
     */
    private static function mayBeSquatted(User $user): bool
    {
        return $user->email_verified_at === null
            && ! $user->roles()->where('name', '!=', 'customer')->exists();
    }

    /**
     * Hands an unproven account to the person the provider says owns the address,
     * and drops every way in that was set up before them. Changing the password
     * also ends the account's API tokens (User::booted()) and web sessions
     * (AuthenticateSession).
     */
    private static function reclaim(User $user, string $provider, SocialiteUser $socialUser): User
    {
        $user->passkeys()->delete();

        $user->forceFill([
            'password' => Str::random(40),
            'remember_token' => Str::random(60),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'email_otp_enabled_at' => null,
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
