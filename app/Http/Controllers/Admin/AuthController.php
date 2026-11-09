<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Authenticate an admin user and return a Sanctum token.
     */
    public function login(LoginRequest $request)
    {
        $ip = $request->ip();
        $normalizedEmail = Str::lower(trim($request->email));

        $ipKey = 'login-ip:' . $ip;
        $emailIpKey = 'login-pair:' . $ip . '|' . $normalizedEmail;

        // Rate limit checks: max 5 attempts per minute per IP, max 5 per pair
        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($emailIpKey, 5)) {
            $seconds = max(
                RateLimiter::availableIn($ipKey),
                RateLimiter::availableIn($emailIpKey)
            );

            return response()->json([
                'message' => 'Слишком много попыток входа. Пожалуйста, подождите ' . $seconds . ' сек.',
            ], 429);
        }

        $user = User::where('email', $normalizedEmail)->first();

        // Check password and is_admin
        if (!$user || !Hash::check($request->password, $user->password) || !$user->is_admin) {
            RateLimiter::hit($ipKey, 60);
            RateLimiter::hit($emailIpKey, 60);

            // Unified message for invalid credentials or regular non-admin users
            return response()->json([
                'message' => 'Неверный email или пароль',
            ], 401);
        }

        // Clear rate limiter on success
        RateLimiter::clear($ipKey);
        RateLimiter::clear($emailIpKey);

        // Issue 1-hour Sanctum token
        $expiresAt = now()->addHour();
        $token = $user->createToken('admin-token', ['*'], $expiresAt);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toISOString(),
        ], 200, [
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->noContent();
    }
}

