<?php

declare(strict_types=1);

namespace App\Security;

use Noas\Http\Request;
use Noas\Http\Response;
use Noas\Middleware\BearerTokenMiddleware;
use Noas\Middleware\MiddlewareInterface;

final readonly class McpAuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(private BearerTokenMiddleware $bearer) {}

    public function handle(Request $request, callable $next): Response
    {
        if ($request->method !== 'POST' || $request->path !== '/mcp') {
            return $next($request);
        }

        return $this->bearer->handle($request, $next);
    }
}
