<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffPortal
{
    /**
     * Allow authenticated admins and employees into the staff portal.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessStaffPortal()) {
            return response()->json([
                'message' => 'Unauthorized. Staff portal access only.',
            ], 403);
        }

        return $next($request);
    }
}
