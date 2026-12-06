<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuditSecurityMiddleware
{
    public function __construct(private readonly AuditService $audit) {}

    public function handle(Request $request, Closure $next)
    {
        try {
            $response = $next($request);
        } catch (AuthorizationException $exception) {
            $this->recordDenied($request, 403);
            throw $exception;
        } catch (HttpExceptionInterface $exception) {
            $this->recordDenied($request, $exception->getStatusCode());
            throw $exception;
        }

        $this->recordDenied($request, $response->getStatusCode());
        return $response;
    }

    private function recordDenied(Request $request, int $status): void
    {
        if (! in_array($status, [401, 403, 429], true)) {
            return;
        }

        $resource = null;
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model) {
                $resource = $parameter;
                break;
            }
        }

        $limited = $status === 429;
        $this->audit->record(
            $request->user(),
            $limited ? 'security.rate_limited' : ($status === 401 ? 'security.unauthenticated' : 'security.access_denied'),
            $resource,
            $limited ? 'rate_limited' : 'denied',
            ['route' => $request->route()?->getName(), 'method' => $request->method(), 'status' => $status],
        );
    }
}