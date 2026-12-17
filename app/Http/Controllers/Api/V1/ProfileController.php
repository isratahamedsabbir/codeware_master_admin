<?php

namespace App\Http\Controllers\Api\V1;

use App\Concerns\ProfileValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    use ProfileValidationRules;

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->formatUser($request->user())]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        // User::email() lowercases on write, so a change of case alone is no change.
        $emailChanged = Str::lower(trim((string) $request->input('email'))) !== $user->email;

        $validated = $request->validate([
            ...$this->profileRules($user->id),
            'current_password' => $this->emailChangePasswordRules($emailChanged, 'sanctum'),
        ]);

        $user->fill(Arr::only($validated, ['name', 'email']));

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['data' => $this->formatUser($user->fresh())]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'photo_url' => $user->photo_url,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'email_verified_at_display' => $user->email_verified_at?->toDisplay(),
            'created_at' => $user->created_at?->toIso8601String(),
            'created_at_display' => $user->created_at?->toDisplay(),
        ];
    }
}
