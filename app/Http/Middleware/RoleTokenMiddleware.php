<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

class RoleTokenMiddleware
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();

        if (!$user || $user->role !== $role) {
            if ($request->expectsJson()) {
                // API request → send JSON response
                return response()->json(['message' => 'Access Denied'], 403);
            }

            // Web request → redirect to login if not authenticated
            if (!$user) {
                return redirect()->route('login');
            }

            // Web request but wrong role → show 403 error page
            abort(403, 'Access Denied');
        }

        return $next($request);
    }
}

