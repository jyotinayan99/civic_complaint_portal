<?php
declare(strict_types=1);

namespace CivicPortal\Repositories;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\Role;
use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function hasActiveAssignments(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM complaint_assignments WHERE engineer_id = :id AND is_active = 1 LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function find(int $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return is_array($row) ? User::fromRow($row) : null;
    }

    public function create(string $name, string $email, string $passwordHash, Role $role): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password, :role)'
        );
        $statement->execute([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $passwordHash,
            'role' => $role->value,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function all(?string $role = null): array
    {
        if ($role === null) {
            return $this->pdo->query('SELECT id, name, email, role, is_active, created_at FROM users ORDER BY name')->fetchAll();
        }
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, role, is_active, created_at FROM users WHERE role = :role ORDER BY name'
        );
        $statement->execute(['role' => $role]);
        return $statement->fetchAll();
    }

    public function setRole(int $id, Role $role): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute(['role' => $role->value, 'id' => $id]);
    }

    public function toggleActive(int $id): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET is_active = CASE is_active WHEN 1 THEN 0 ELSE 1 END, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }
}
