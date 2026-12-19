<?php
declare(strict_types=1);

namespace CivicPortal\Services;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Validation\InputValidator;
use CivicPortal\Validation\ValidationException;
use PDOException;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly InputValidator $validator,
    ) {
    }

    public function register(array $input): User
    {
        $errors = $this->validator->registration($input);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        try {
            $id = $this->users->create(
                trim((string) $input['name']),
                strtolower(trim((string) $input['email'])),
                password_hash((string) $input['password'], PASSWORD_DEFAULT),
                Role::Citizen,
            );
        } catch (PDOException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                throw new ValidationException(['email' => 'An account already uses this email address.']);
            }
            throw $exception;
        }
        return $this->users->find($id) ?? throw new \RuntimeException('Created account could not be loaded.');
    }

    public function login(string $email, string $password): ?User
    {
        $row = $this->users->findByEmail(strtolower(trim($email)));
        if ($row === null || !(bool) $row['is_active'] || !password_verify($password, (string) $row['password_hash'])) {
            return null;
        }
        return User::fromRow($row);
    }
}
