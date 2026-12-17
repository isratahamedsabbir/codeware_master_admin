<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiMfa;
use App\Support\ApiToken;
use App\Support\ApiUser;
use App\Support\Recaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // The role's captcha switch holds here too, or the API would be the way
        // around it. After the password, like the other logins.
        if (Recaptcha::requiredFor($user)) {
            Validator::make(
                ['captcha_token' => Recaptcha::tokenFrom($request)],
                ['captcha_token' => ['required', 'string', Recaptcha::rule()]],
            )->validate();
        }

        // Same lockouts as the web login (FortifyServiceProvider) — a correct
        // password is not enough for a blocked account or a deactivated role.
        if ($user->is_blocked || $user->hasInactiveRole()) {
            throw ValidationException::withMessages([
                'email' => [$user->is_blocked ? 'Your account has been blocked.' : 'Your account access has been disabled.'],
            ]);
        }

        // A password that checks out is not the whole sign-in once the account
        // has a second factor and the API policy is on (see App\Support\ApiMfa).
        // No token is minted in that case — the caller gets a challenge to answer
        // instead, and comes back to MfaController::store() for the real one.
        if (ApiMfa::isRequiredFor($user)) {
            return response()->json([
                'data' => ApiMfa::challengePayload($user, ApiMfa::issue($user)),
            ]);
        }

        $token = ApiToken::issue($user);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => ApiUser::payload($user),
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => ['message' => 'Logged out successfully']]);
    }
}
