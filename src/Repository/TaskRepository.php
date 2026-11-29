<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\TaskResponse;
use PDO;
use PDOStatement;
use RuntimeException;

final readonly class TaskRepository
{
    public function __construct(private PDO $pdo) {}

    /** @return list<TaskResponse> */
    public function paginate(int $page, int $limit): array
    {
        $offset = max(0, ($page - 1) * $limit);
        $stmt = $this->prepare('SELECT id, title, done FROM tasks ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        /** @var list<array{id: int|string, title: string, done: int|string}> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            static fn(array $row): TaskResponse => new TaskResponse((int) $row['id'], $row['title'], (bool) $row['done']),
            $rows,
        );
    }

    public function create(string $title): TaskResponse
    {
        $stmt = $this->prepare('INSERT INTO tasks (title, done) VALUES (:title, 0)');
        $stmt->execute([':title' => $title]);
        return new TaskResponse((int) $this->pdo->lastInsertId(), $title, false);
    }

    public function findOrFail(int $id): TaskResponse
    {
        $stmt = $this->prepare('SELECT id, title, done FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        /** @var array{id: int|string, title: string, done: int|string}|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new RuntimeException("Task #{$id} not found.", 404);
        }
        return new TaskResponse((int) $row['id'], $row['title'], (bool) $row['done']);
    }

    private function prepare(string $sql): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Unable to prepare task query.');
        }
        return $statement;
    }
}
