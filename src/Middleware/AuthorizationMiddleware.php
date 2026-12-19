<?php
declare(strict_types=1);

namespace CivicPortal\Middleware;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\Role;
use RuntimeException;

final class AuthorizationMiddleware
{
    public function requireRole(User $user, Role $role): User
    {
        if (!$user->isActive || $user->role !== $role) {
            throw new RuntimeException('You are not authorised to access this page.');
        }
        return $user;
    }
}
