<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->activo || !$user->esSuperadmin()) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos de superadministrador para realizar esta acción.',
            ], 403);
        }

        return $next($request);
    }
}
