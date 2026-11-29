<?php

declare(strict_types=1);

use Noas\Http\Request;
use Noas\Http\Response;
use Noas\Http\SseStream;
use Noas\Kernel\Application;

/** @return array<string, mixed> */
function data(Response $response): array
{
    assert(is_string($response->body));
    /** @var array<string, mixed> $data */
    $data = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
    return $data;
}

$previousDsn = getenv('DATABASE_DSN');
$client = '2001:db8::' . implode(':', str_split(bin2hex(random_bytes(8)), 4));
$rateKey = 'noas_rl_' . hash('xxh128', $client . '|POST:/api/login');
putenv('DATABASE_DSN=sqlite::memory:');
try {
    $app = require __DIR__ . '/../bootstrap.php';
    assert($app instanceof Application);
    $health = $app->handle(new Request('GET', '/healthz'));
    assert($health->status === 200 && data($health) === ['status' => 'ok']);
    $invalidLogin = $app->handle(new Request('POST', '/api/login', rawBody: '{"email":"invalid","password":"short"}', attributes: ['remote_addr' => $client]));
    assert($invalidLogin->status === 422 && $invalidLogin->headers['content-type'] === 'application/problem+json');
    $loginProblem = data($invalidLogin);
    assert(is_array($loginProblem['errors']) && array_keys($loginProblem['errors']) === ['email', 'password']);
    $login = $app->handle(new Request('POST', '/api/login', rawBody: '{"email":"dev@noas.io","password":"example-password"}', attributes: ['remote_addr' => $client]));
    assert($login->status === 200 && data($login)['token'] === 'noas-demo-token');
    $headers = ['Authorization' => 'Bearer noas-demo-token'];
    $unauthorized = $app->handle(new Request('POST', '/api/tasks', rawBody: '{"title":"First task"}'));
    assert($unauthorized->status === 401 && isset($unauthorized->headers['www-authenticate']));
    $created = $app->handle(new Request('POST', '/api/tasks', $headers, rawBody: '{"title":"First task"}'));
    assert($created->status === 200 && data($created) === ['id' => 1, 'title' => 'First task', 'done' => false]);
    $found = $app->handle(new Request('GET', '/api/tasks/1'));
    assert($found->status === 200 && data($found)['title'] === 'First task');
    $listed = $app->handle(new Request('GET', '/api/tasks', query: ['page' => '1', 'limit' => '10']));
    assert($listed->body === '[{"id":1,"title":"First task","done":false}]');
    $missing = $app->handle(new Request('GET', '/api/tasks/999'));
    assert($missing->status === 404 && data($missing)['type'] === 'about:blank');
    $stream = $app->handle(new Request('GET', '/api/tasks/stream'));
    assert($stream->status === 200 && $stream->body instanceof SseStream);
    $oversized = $app->handle(new Request('POST', '/api/tasks', $headers, rawBody: str_repeat('x', 1_048_577)));
    assert($oversized->status === 413 && data($oversized)['status'] === 413);
    $me = $app->handle(new Request('GET', '/api/me', $headers));
    assert($me->status === 200 && data($me) === ['id' => 1, 'email' => 'dev@noas.io']);
    assert($app->handle(new Request('GET', '/api/me'))->status === 401);
    $rpcBody = '{"jsonrpc":"2.0","id":7,"method":"tools/call","params":{"name":"create_task","arguments":{"title":"x"}}}';
    assert($app->handle(new Request('POST', '/mcp', rawBody: $rpcBody))->status === 401);
    assert($app->handle(new Request('POST', '/mcp', ['Authorization' => 'Bearer invalid'], rawBody: $rpcBody))->status === 401);
    $rpc = $app->handle(new Request('POST', '/mcp', $headers, rawBody: $rpcBody));
    $rpcData = data($rpc);
    assert($rpc->status === 200 && $rpcData['id'] === 7 && is_array($rpcData['error']));
    assert($rpcData['error']['code'] === 422 && is_array($rpcData['error']['data']));
    assert(is_array($rpcData['error']['data']['errors']) && isset($rpcData['error']['data']['errors']['title']));
    $discovery = $app->handle(new Request('POST', '/mcp', $headers, rawBody: '{"jsonrpc":"2.0","id":8,"method":"tools/list"}'));
    $tools = data($discovery)['result']['tools'];
    assert(array_column($tools, 'name') === ['list_tasks', 'create_task']);
    $allowed = $app->handle(new Request('POST', '/mcp', $headers, rawBody: '{"jsonrpc":"2.0","id":9,"method":"tools/call","params":{"name":"create_task","arguments":{"title":"MCP task"}}}'));
    assert(isset(data($allowed)['result']));
    $denied = $app->handle(new Request('POST', '/mcp', $headers, rawBody: '{"jsonrpc":"2.0","id":10,"method":"tools/call","params":{"name":"other_tool","arguments":{}}}'));
    assert(data($denied)['error']['code'] === -32003);
    assert($app->handle(new Request('POST', '/mcp', rawBody: $rpcBody))->status === 401);
    $count = $app->container()->get(PDO::class)->query('SELECT COUNT(*) FROM tasks');
    assert($count instanceof PDOStatement && $count->fetchColumn() === 2);
    $types = $app->handle(new Request('GET', '/api/_types.ts'));
    assert(is_string($types->body) && str_contains($types->body, "'POST /api/tasks': { query: void; request: CreateTaskRequest; response: TaskResponse }"));
    $docs = $app->handle(new Request('GET', '/api/openapi.json'));
    $spec = data($docs);
    assert($docs->status === 200 && $spec['openapi'] === '3.1.0');
    assert(is_string($docs->body) && str_contains($docs->body, 'application/problem+json'));
    $docsPage = $app->handle(new Request('GET', '/api/docs'));
    assert($docsPage->status === 200 && $docsPage->headers['content-type'] === 'text/html; charset=utf-8');
    assert(is_string($docsPage->body) && str_contains($docsPage->body, '<!doctype html>'));
    assert(str_contains($docsPage->body, 'createApiReference') && str_contains($docsPage->body, '/api/openapi.json'));
    echo "Skeleton boot, CRUD, auth, Problem Details, MCP, TypeScript, OpenAPI and SSE passed.\n";
} finally {
    putenv($previousDsn === false ? 'DATABASE_DSN' : 'DATABASE_DSN=' . $previousDsn);
    if (function_exists('apcu_enabled') && apcu_enabled()) {
        apcu_delete($rateKey);
        apcu_delete($rateKey . '_reset');
    } else {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $rateKey . '.json';
        if (is_file($file)) {
            unlink($file);
        }
    }
}
