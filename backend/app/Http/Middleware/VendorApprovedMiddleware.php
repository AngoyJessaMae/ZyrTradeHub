<?php

namespace App\Http\Middleware;

use App\Enums\VendorStatus;
use Closure;
use Illuminate\Http\Request;

class VendorApprovedMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->route('login');
        }
        abort_unless($user->hasRole('vendor'), 403);
        abort_unless($user->vendorProfile?->status === VendorStatus::Approved, 403);
        return $next($request);
    }
}
