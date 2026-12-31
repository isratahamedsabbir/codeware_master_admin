<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an account that still has a password printed in this project's own
 * seeders out of the panels and the admin API until it is changed. Those
 * passwords are public knowledge, so holding one is the same as holding none.
 */
class BlockDefaultPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! config('security.block_default_passwords') || $request->is('profile') || ! $this->isDefault((string) $user->password)) {
            return $next($request);
        }

        $message = 'You are still using the default password. Change it to continue.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->to('/profile')->with('warning', $message);
    }

    /** Hashing is slow on purpose, so the answer is kept per stored hash: a new password asks again. */
    private function isDefault(string $hash): bool
    {
        return (bool) Cache::remember('default-password:'.hash('sha256', $hash), now()->addDay(), fn () => collect(config('security.default_passwords'))
            ->contains(fn (string $password) => Hash::check($password, $hash)) ? 1 : 0);
    }
}
