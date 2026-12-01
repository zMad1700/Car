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
        $employees = User::where('role', 'employee')
            ->orderByDesc('id')
            ->get(['id', 'name', 'email', 'role', 'created_at', 'updated_at']);

        return response()->json($employees);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $employee = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'employee',
            'email_verified_at' => now(),
        ]);

        SecurityLogger::log(
            $request,
            'employee_created',
            "Created employee account {$employee->email}.",
            'info',
            $request->user(),
            $employee->email,
            ['employee_id' => $employee->id]
        );

        return response()->json($employee, 201);
    }

    public function update(Request $request, User $employee): JsonResponse
    {
        if (! $employee->isEmployee()) {
            return response()->json([
                'message' => 'Only employee accounts can be managed here.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $updates = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
            $employee->tokens()->delete();
        }

        $employee->update($updates);

        SecurityLogger::log(
            $request,
            'employee_updated',
            "Updated employee account {$employee->email}.",
            'info',
            $request->user(),
            $employee->email,
            ['employee_id' => $employee->id]
        );

        return response()->json($employee);
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        if (! $employee->isEmployee()) {
            return response()->json([
                'message' => 'Only employee accounts can be deleted here.',
            ], 422);
        }

        if ($employee->releasedRentals()->exists()) {
            return response()->json([
                'message' => 'Cannot delete an employee with linked rental release records.',
            ], 422);
        }

        $email = $employee->email;
        $employeeId = $employee->id;

        $employee->tokens()->delete();
        $employee->delete();

        SecurityLogger::log(
            $request,
            'employee_deleted',
            "Deleted employee account {$email}.",
            'warning',
            $request->user(),
            $email,
            ['employee_id' => $employeeId]
        );

        return response()->json([
            'message' => 'Employee account deleted successfully.',
        ]);
    }
}
