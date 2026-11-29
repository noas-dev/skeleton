<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateTaskRequest;
use App\Dto\ListTasksQuery;
use App\Dto\TaskResponse;
use App\Repository\TaskRepository;
use Noas\Attribute\Body;
use Noas\Attribute\McpTool;
use Noas\Attribute\Query;
use Noas\Attribute\Route;
use Noas\Attribute\UseMiddleware;
use Noas\Http\SseStream;
use Noas\Middleware\BearerTokenMiddleware;
use Noas\Middleware\JsonBodyLimitMiddleware;

#[UseMiddleware(JsonBodyLimitMiddleware::class)]
final readonly class TaskController
{
    public function __construct(private TaskRepository $tasks) {}

    /** @return list<TaskResponse> */
    #[Route(method: 'GET', path: '/api/tasks')]
    #[McpTool(name: 'list_tasks', description: 'Lists paginated tasks from the database.')]
    public function list(#[Query] ListTasksQuery $query): array
    {
        return $this->tasks->paginate($query->page, $query->limit);
    }

    #[Route(method: 'POST', path: '/api/tasks')]
    #[UseMiddleware(BearerTokenMiddleware::class)]
    #[McpTool(name: 'create_task', description: 'Creates a new task with a given title.')]
    public function create(#[Body] CreateTaskRequest $payload): TaskResponse
    {
        return $this->tasks->create($payload->title);
    }

    #[Route(method: 'GET', path: '/api/tasks/stream')]
    public function stream(): SseStream
    {
        return new SseStream(static function (): \Generator {
            for ($i = 1; $i <= 3; $i++) {
                yield 'tick' => ['step' => $i, 'message' => "Live update #{$i}"];
                usleep(200_000);
            }
        });
    }

    #[Route(method: 'GET', path: '/api/tasks/{id}')]
    public function show(int $id): TaskResponse
    {
        return $this->tasks->findOrFail($id);
    }
}
