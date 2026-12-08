<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->is_active) {
            return response()->json(['message' => 'Akun pengguna tidak aktif. Hubungi administrator SIMUTU.'], 403);
        }

        return $next($request);
    }
}
