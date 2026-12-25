<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            SecurityLogger::log(
                $request,
                'login_failed',
                'Failed admin login attempt with invalid credentials.',
                'warning',
                $user,
                $credentials['email']
            );

            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (! $user->canAccessStaffPortal()) {
            SecurityLogger::log(
                $request,
                'login_failed',
                'Blocked login attempt from unauthorized account.',
                'warning',
                $user,
                $user->email
            );

            return response()->json([
                'message' => 'Unauthorized. Admin or Employee access only.',
            ], 403);
        }

        if (! method_exists($user, 'createToken')) {
            return response()->json([
                'message' => 'Sanctum is not installed. Run: php artisan install:api',
            ], 500);
        }

        $ttlMinutes = (int) config('sanctum.expiration', 240);
        if ($ttlMinutes > 0) {
            $user->tokens()->where('created_at', '<', now()->subMinutes($ttlMinutes))->delete();
        }

        $token = $user->createToken('admin-token')->plainTextToken;

        $roleLabel = ucfirst($user->role);

        SecurityLogger::log(
            $request,
            'login_success',
            "{$roleLabel} signed in ({$user->email}).",
            'info',
            $user,
            $user->email
        );

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        SecurityLogger::log(
            $request,
            'logout',
            'Admin signed out.',
            'info',
            $user
        );

        $user?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            SecurityLogger::log(
                $request,
                'password_change_failed',
                'Password update rejected due to incorrect current password.',
                'warning',
                $user
            );

            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $wasFirstLoginChange = (bool) $user->must_change_password;

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        // Revoke all previous sessions and issue a fresh token for the active session
        $user->tokens()->delete();
        $newToken = $user->createToken('admin-token')->plainTextToken;

        $roleLabel = ucfirst($user->role);

        SecurityLogger::log(
            $request,
            'password_changed',
            $wasFirstLoginChange
                ? "{$roleLabel} completed mandatory first-login password change ({$user->email})."
                : "{$roleLabel} password updated and previous sessions revoked ({$user->email}).",
            'info',
            $user
        );

        return response()->json([
            'message' => 'Password updated successfully.',
            'token' => $newToken,
            'user' => $user->fresh(),
        ]);
    }
}
