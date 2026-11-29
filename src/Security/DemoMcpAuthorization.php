<?php

declare(strict_types=1);

namespace App\Security;

use Noas\Mcp\ToolAuthorizationInterface;

final readonly class DemoMcpAuthorization implements ToolAuthorizationInterface
{
    public function canDiscover(array|object $identity, string $tool): bool
    {
        return $identity instanceof UserIdentity
            && in_array($tool, ['list_tasks', 'create_task'], true);
    }

    public function canInvoke(array|object $identity, string $tool, array $arguments): bool
    {
        return $this->canDiscover($identity, $tool);
    }
}
