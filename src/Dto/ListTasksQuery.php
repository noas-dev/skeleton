<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class ListTasksQuery
{
    public function __construct(
        public int $page = 1,
        public int $limit = 10,
    ) {}
}
