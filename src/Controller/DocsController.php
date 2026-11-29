<?php
declare(strict_types=1);

namespace App\Controller;

use Noas\Attribute\Route;
use Noas\Http\Response;
use Noas\OpenApi\OpenApiGenerator;
use Noas\OpenApi\ScalarApiReference;

final readonly class DocsController
{
    #[Route(method: 'GET', path: '/api/docs')]
    public function index(): Response
    {
        return (new ScalarApiReference())->response('/api/openapi.json', 'Noas Tasks API documentation');
    }

    /** @return array<string, mixed> */
    #[Route(method: 'GET', path: '/api/openapi.json')]
    public function spec(): array
    {
        return (new OpenApiGenerator())->generate(
            controllers: [AuthController::class, TaskController::class],
            title: 'Noas Tasks API',
            version: '0.1.0'
        );
    }
}
