<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CustomRateLimitMiddleware
{
    public function __construct(private readonly RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next, string $profile): Response
    {
        $limit = config('security.rate_limits.'.$profile);
        abort_unless(is_array($limit), 500, 'Rate limit profile is not configured.');

        $maxAttempts = max((int) ($limit['max_attempts'] ?? 1), 1);
        $decaySeconds = max((int) ($limit['decay_seconds'] ?? 60), 1);
        $identities = $this->identities($request, $profile);
        $keys = array_map(fn (string $identity) => 'security:'.$profile.':'.hash('sha256', $identity), $identities);

        $blocked = collect($keys)->first(fn (string $key) => $this->limiter->tooManyAttempts($key, $maxAttempts));
        if ($blocked !== null) {
            $retryAfter = $this->limiter->availableIn($blocked);
            $response = $request->expectsJson() || $request->is('api/*')
                ? response()->json(['message' => 'Too many requests. Please try again shortly.', 'retry_after' => $retryAfter], 429)
                : response()->view('errors.429', ['retryAfter' => $retryAfter], 429);
            $response->headers->set('Retry-After', (string) $retryAfter);
            $response->headers->set('X-RateLimit-Limit', (string) $maxAttempts);
            $response->headers->set('X-RateLimit-Remaining', '0');
            return $response;
        }

        foreach ($keys as $key) {
            $this->limiter->hit($key, $decaySeconds);
        }

        $response = $next($request);
        $remaining = max($maxAttempts - max(array_map(fn (string $key) => $this->limiter->attempts($key), $keys)), 0);
        $response->headers->set('X-RateLimit-Limit', (string) $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);
        return $response;
    }

    private function identities(Request $request, string $profile): array
    {
        $ip = $request->ip() ?: 'unknown';
        if ($profile === 'login') {
            $email = Str::lower(trim((string) $request->input('email')));
            return ['ip:'.$ip, 'login:'.$ip.':'.hash('sha256', $email)];
        }
        if ($profile === 'registration') {
            return ['registration:'.$ip];
        }

        $actor = $request->user()?->getAuthIdentifier() ?? 'guest';
        return [$profile.':'.$actor.':'.$ip];
    }
}