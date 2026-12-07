<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $code): Response
    {
        $u = $request->user();
        if (! $u) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $activeRole = $request->attributes->get('role_aktif');
        $allowed = method_exists($u, 'hasPermissionForRole') && is_string($activeRole)
            ? $u->hasPermissionForRole($code, $activeRole)
            : method_exists($u, 'hasPermission') && $u->hasPermission($code);

        if (! $allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
