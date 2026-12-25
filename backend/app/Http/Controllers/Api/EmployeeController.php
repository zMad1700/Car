<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = User::whereIn('role', ['admin', 'employee'])
            ->orderByDesc('id')
            ->get(['id', 'name', 'email', 'role', 'must_change_password', 'created_at', 'updated_at']);

        return response()->json($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['sometimes', Rule::in(['admin', 'employee'])],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $role = $validated['role'] ?? 'employee';

        $account = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);

        SecurityLogger::log(
            $request,
            'staff_account_created',
            'Created ' . $role . " account {$account->email} (first-login password change required).",
            'info',
            $request->user(),
            $account->email,
            ['account_id' => $account->id, 'role' => $role]
        );

        return response()->json($account, 201);
    }

    public function update(Request $request, User $employee): JsonResponse
    {
        if (! $employee->canAccessStaffPortal()) {
            return response()->json([
                'message' => 'Only administrator and employee accounts can be managed here.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'role' => ['sometimes', Rule::in(['admin', 'employee'])],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $nextRole = $validated['role'] ?? $employee->role;

        if ($employee->id === $request->user()->id && $nextRole !== 'admin') {
            return response()->json([
                'message' => 'You cannot demote your own administrator account.',
            ], 422);
        }

        if ($employee->isAdmin() && $nextRole !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return response()->json([
                'message' => 'At least one administrator account must remain in the system.',
            ], 422);
        }

        $updates = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'role' => $nextRole,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
            if ($employee->id !== $request->user()->id) {
                $updates['must_change_password'] = true;
            }
            $employee->tokens()->delete();
        }

        $employee->update($updates);

        SecurityLogger::log(
            $request,
            'staff_account_updated',
            "Updated {$employee->role} account {$employee->email}.",
            'info',
            $request->user(),
            $employee->email,
            ['account_id' => $employee->id, 'role' => $employee->role]
        );

        return response()->json($employee);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        if (! $employee->canAccessStaffPortal()) {
            return response()->json([
                'message' => 'Only administrator and employee accounts can be deleted here.',
            ], 422);
        }

        if ($employee->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot delete your own currently signed-in account.',
            ], 422);
        }

        if ($employee->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return response()->json([
                'message' => 'Cannot delete the last remaining administrator account.',
            ], 422);
        }

        if ($employee->releasedRentals()->exists()) {
            return response()->json([
                'message' => 'Cannot delete an account with linked rental release records.',
            ], 422);
        }

        $email = $employee->email;
        $role = $employee->role;
        $accountId = $employee->id;

        $employee->tokens()->delete();
        $employee->delete();

        SecurityLogger::log(
            $request,
            'staff_account_deleted',
            "Deleted {$role} account {$email}.",
            'warning',
            $request->user(),
            $email,
            ['account_id' => $accountId, 'role' => $role]
        );

        return response()->json([
            'message' => ucfirst($role) . ' account deleted successfully.',
        ]);
    }
}
