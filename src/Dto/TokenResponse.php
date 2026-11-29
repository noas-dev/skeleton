<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class TokenResponse
{
    public function __construct(
        public string $token,
        public int $expiresIn,
    ) {}
}
