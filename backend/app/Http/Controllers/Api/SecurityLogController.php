<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SecurityLog::with('user:id,name,email');

        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity'));
        }

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->string('search')->trim() . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('actor_email', 'like', $search)
                    ->orWhere('ip_address', 'like', $search)
                    ->orWhere('event', 'like', $search);
            });
        }

        $logs = $query->orderByDesc('id')->limit(200)->get();

        return response()->json([
            'summary' => [
                'total_events' => SecurityLog::count(),
                'failed_logins_24h' => SecurityLog::where('event', 'login_failed')
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
                'warnings_count' => SecurityLog::whereIn('severity', ['warning', 'critical'])->count(),
                'token_ttl_minutes' => (int) config('sanctum.expiration', 240),
            ],
            'logs' => $logs,
        ]);
    }
}
