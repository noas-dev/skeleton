<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\Controller\AuthController;
use App\Controller\DocsController;
use App\Controller\TaskController;
use App\Security\DemoMcpAuthorization;
use App\Security\DemoTokenVerifier;
use App\Security\McpAuthenticationMiddleware;
use Noas\Kernel\Application;
use Noas\Middleware\BearerTokenMiddleware;
use Noas\Security\TokenVerifierInterface;
use Noas\Telemetry\TracedPDOStatement;

$app = new Application(mcpAuthorization: new DemoMcpAuthorization());
$app->container()->bind(TokenVerifierInterface::class, static fn() => new DemoTokenVerifier());
$app->addMiddleware(new McpAuthenticationMiddleware(
    new BearerTokenMiddleware($app->container()->get(TokenVerifierInterface::class)),
));
$app->container()->bind(PDO::class, static function (): PDO {
    $dsn = getenv('DATABASE_DSN');
    $pdo = new PDO($dsn === false ? 'sqlite:' . __DIR__ . '/database.sqlite' : $dsn, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STATEMENT_CLASS => [TracedPDOStatement::class],
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS tasks (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, done INTEGER NOT NULL DEFAULT 0)');
    return $pdo;
});
$app->addHealthCheck(static fn(): bool => $app->container()->get(PDO::class)->query('SELECT 1') !== false);
$app->registerControllers([AuthController::class, TaskController::class, DocsController::class]);

return $app;
