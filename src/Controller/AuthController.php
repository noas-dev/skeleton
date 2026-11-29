<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\LoginRequest;
use App\Dto\TokenResponse;
use App\Security\UserIdentity;
use Noas\Attribute\AuthUser;
use Noas\Attribute\Body;
use Noas\Attribute\Route;
use Noas\Attribute\UseMiddleware;
use Noas\Middleware\BearerTokenMiddleware;
use Noas\Middleware\RateLimitMiddleware;

final readonly class AuthController
{
    #[Route(method: 'POST', path: '/api/login')]
    #[UseMiddleware(RateLimitMiddleware::class, args: ['maxRequests' => 5, 'windowSeconds' => 60])]
    public function login(#[Body] LoginRequest $payload): TokenResponse
    {
        return new TokenResponse(token: 'noas-demo-token', expiresIn: 3600);
    }
    #[Route(method: 'GET', path: '/api/me')]
    #[UseMiddleware(BearerTokenMiddleware::class)]
    public function me(#[AuthUser] UserIdentity $user): UserIdentity
    {
        return $user;
    }
}
