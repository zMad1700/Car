<?php

namespace App\Support;

use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SecurityLogger
{
    /**
     * Record a security or admin audit event without interrupting the primary request on log failure.
     */
    public static function log(
        ?Request $request,
        string $event,
        string $description,
        string $severity = 'info',
        ?User $user = null,
        ?string $actorEmail = null,
        array $metadata = []
    ): void {
        $resolvedUser = $user ?? $request?->user();
        $resolvedEmail = $actorEmail ?? $resolvedUser?->email;

        SecurityLog::create([
            'user_id' => $resolvedUser?->id,
            'event' => $event,
            'severity' => $severity,
            'actor_email' => $resolvedEmail ? Str::limit($resolvedEmail, 255, '') : null,
            'description' => Str::limit($description, 500),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
