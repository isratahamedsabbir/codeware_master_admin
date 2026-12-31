<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiMfa;
use App\Support\ApiToken;
use App\Support\SocialAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Google/Facebook login for customer accounts (same `users` table as
 * Login/RegisterController — no admin role here). Stateless because the
 * frontend and this API sit on separate origins, so there is no shared session
 * to keep the OAuth state in, and Socialite's stateless mode checks none.
 *
 * Flow: the frontend GETs /redirect, keeps the `state` it is given (e.g. in
 * sessionStorage) and sends the browser to `url`. The provider returns to
 * /callback here, which 302s to `{FRONTEND_URL}/auth/callback?code=…`. The
 * frontend POSTs that code together with the state it kept to /auth/social/token
 * and receives the Sanctum token in the response body.
 *
 * The state is what ties the sign-in to the browser that began it: somebody
 * tricked into opening another person's callback link has no matching state, so
 * the code is worthless there. And the token itself never appears in a URL,
 * where history, logs and referrers would keep it. Codes work once, for a minute.
 *
 * When the account has a second factor and the policy is on, a challenge comes
 * back instead of a code (see App\Support\ApiMfa) — the frontend shows the
 * second-factor screen and posts the answer to /auth/mfa/verify. The provider
 * only establishes who the person is, never the second factor.
 */
class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(string $provider): JsonResponse
    {
        $this->ensureSupported($provider);

        $state = Str::random(40);
        Cache::put($this->stateKey($state), $provider, now()->addMinutes(10));

        $url = Socialite::driver($provider)->stateless()->with(['state' => $state])->redirect()->getTargetUrl();

        return response()->json(['data' => ['url' => $url, 'state' => $state]]);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureSupported($provider);

        $frontendCallback = rtrim(config('app.frontend_url'), '/').'/auth/callback';

        $state = $request->query('state');

        // Only a sign-in this API started, for this provider, and only once.
        if (! is_string($state) || Cache::pull($this->stateKey($state)) !== $provider) {
            return redirect()->away("{$frontendCallback}?error=oauth_failed");
        }

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (Throwable) {
            return redirect()->away("{$frontendCallback}?error=oauth_failed");
        }

        if (! $socialUser->getEmail()) {
            return redirect()->away("{$frontendCallback}?error=no_email");
        }

        $user = SocialAccount::findOrCreate($provider, $socialUser);

        if ($user->is_blocked || $user->hasInactiveRole()) {
            return redirect()->away("{$frontendCallback}?error=account_disabled");
        }

        // A Google/Facebook sign-in has already proved possession of the provider
        // account, but it has proved nothing about the second factor this account
        // may also have enrolled — and unlike the password flow, the identity
        // provider is not going to ask about it. Same policy as
        // Api\V1\Auth\LoginController: with the API policy on and a factor
        // enrolled, no token is minted.
        //
        // Handed to the frontend in the query string of the callback redirect. The value is an encrypted blob whose
        // plaintext would be harmless to a third party, and it is short-lived.
        if (ApiMfa::isRequiredFor($user)) {
            $token = rawurlencode(ApiMfa::issue($user));
            $methods = implode(',', ApiMfa::methodsFor($user));

            return redirect()->away(
                "{$frontendCallback}?error=mfa_required&mfa_token={$token}&methods={$methods}"
            );
        }

        $code = Str::random(64);
        Cache::put($this->codeKey($code), ['user' => $user->id, 'state' => $state], now()->addMinute());

        return redirect()->away("{$frontendCallback}?code={$code}");
    }

    /** Swaps the one-time code from the callback for a token. */
    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:100',
            'state' => 'required|string|max:100',
        ]);

        $grant = Cache::pull($this->codeKey($validated['code']));
        $user = is_array($grant) && hash_equals($grant['state'], $validated['state'])
            ? User::find($grant['user'])
            : null;

        if (! $user || $user->is_blocked || $user->hasInactiveRole()) {
            throw ValidationException::withMessages(['code' => ['This sign-in has expired. Please try again.']]);
        }

        return response()->json(['data' => ['token' => ApiToken::issue($user)]]);
    }

    private function stateKey(string $state): string
    {
        return 'social-login:state:'.hash('sha256', $state);
    }

    private function codeKey(string $code): string
    {
        return 'social-login:code:'.hash('sha256', $code);
    }

    private function ensureSupported(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }
}
