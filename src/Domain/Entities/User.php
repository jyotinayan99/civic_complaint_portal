<?php
declare(strict_types=1);

namespace CivicPortal\Domain\Entities;

use CivicPortal\Domain\Enums\Role;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public Role $role,
        public bool $isActive = true,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            Role::from((string) $row['role']),
            (bool) $row['is_active'],
        );
    }
}
