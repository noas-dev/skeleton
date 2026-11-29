<?php

declare(strict_types=1);

namespace App\Dto;

use Noas\Attribute\Email;
use Noas\Attribute\Length;

final readonly class LoginRequest
{
    public function __construct(
        #[Email] public string $email,
        #[Length(min: 6)] public string $password,
    ) {}
}
