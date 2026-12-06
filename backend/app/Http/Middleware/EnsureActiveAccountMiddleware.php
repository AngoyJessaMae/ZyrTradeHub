<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureActiveAccountMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->fresh()?->status === 'active', 403, 'This account is not active.');

        return $next($request);
    }
}