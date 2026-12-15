<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->isUserRole()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Akses khusus role User.'], 403);
            }
            abort(403, 'Akses khusus role User.');
        }

        return $next($request);
    }
}
