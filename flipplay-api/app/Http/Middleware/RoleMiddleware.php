<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Otorisasi berbasis role. Dipakai di route: RoleMiddleware::class . ':creator'
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Akses ditolak. Endpoint ini hanya untuk role: ' . implode(', ', $roles) . '.',
            ], 403);
        }

        return $next($request);
    }
}
