<?php

declare(strict_types=1);

namespace App\Dto;

use Noas\Attribute\Length;

final readonly class CreateTaskRequest
{
    public function __construct(
        #[Length(min: 2, max: 120)] public string $title,
    ) {}
}
