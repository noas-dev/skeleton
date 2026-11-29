<?php
declare(strict_types=1);
namespace App\Security;
use Noas\Security\TokenVerifierInterface;
final readonly class DemoTokenVerifier implements TokenVerifierInterface
{
public function verify(string $token): ?UserIdentity
{
if ($token === 'noas-demo-token') {
return new UserIdentity(id: 1, email: 'dev@noas.io');
}
return null;
}
}
