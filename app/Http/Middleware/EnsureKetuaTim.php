<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKetuaTim
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->isKetuaTim()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Akses khusus role Ketua Tim.'], 403);
            }
            abort(403, 'Akses khusus role Ketua Tim.');
        }

        return $next($request);
    }
}
