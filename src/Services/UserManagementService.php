<?php
declare(strict_types=1);

namespace CivicPortal\Services;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Validation\InputValidator;
use CivicPortal\Validation\ValidationException;
use PDO;
use PDOException;
use RuntimeException;

final class UserManagementService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly UserRepository $users,
        private readonly InputValidator $validator,
    ) {
    }

    public function createPrivileged(array $input, User $actor): void
    {
        $this->requireAdministrator($actor);
        $errors = $this->validator->privilegedUser($input);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        try {
            $this->users->create(
                trim((string) $input['name']),
                strtolower(trim((string) $input['email'])),
                password_hash((string) $input['password'], PASSWORD_DEFAULT),
                Role::from((string) $input['role']),
            );
        } catch (PDOException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                throw new ValidationException(['email' => 'An account already uses this email address.']);
            }
            throw $exception;
        }
    }

    public function changeRole(int $userId, Role $role, User $actor): void
    {
        $this->requireAdministrator($actor);
        if ($actor->id === $userId) {
            throw new RuntimeException('You cannot change your own role.');
        }
        $this->updateAccount($userId, $role);
    }

    public function toggleActivation(int $userId, User $actor): void
    {
        $this->requireAdministrator($actor);
        if ($actor->id === $userId) {
            throw new RuntimeException('You cannot deactivate your own account.');
        }
        $this->updateAccount($userId, null);
    }

    private function updateAccount(int $userId, ?Role $newRole): void
    {
        $this->pdo->beginTransaction();
        try {
            $user = $this->users->find($userId) ?? throw new RuntimeException('User not found.');
            $removesAccess = $newRole === null ? $user->isActive : $newRole !== Role::Engineer;
            if ($user->role === Role::Engineer && $removesAccess && $this->users->hasActiveAssignments($userId)) {
                throw new ValidationException([
                    'assignments' => 'Resolve and close or transfer outstanding complaints before changing this engineer account.',
                ]);
            }
            if ($newRole === null) {
                $this->users->toggleActive($userId);
            } else {
                $this->users->setRole($userId, $newRole);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function requireAdministrator(User $actor): void
    {
        if (!$actor->isActive || $actor->role !== Role::Administrator) {
            throw new RuntimeException('You are not authorised to manage user accounts.');
        }
    }
}
