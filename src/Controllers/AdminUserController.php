<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Domain\Enums\Role;
use CivicPortal\Http\WebRequest;
use CivicPortal\Middleware\CsrfMiddleware;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Services\UserManagementService;
use CivicPortal\Validation\ValidationException;

final class AdminUserController
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly UserRepository $users,
        private readonly UserManagementService $userManagement,
        private readonly CsrfMiddleware $csrf,
    ) {
    }

    public function adminUsers(int $status = 200): void
    {
        $this->web->requireRole(Role::Administrator);
        $this->web->render('admin/users', [
            'title' => 'Manage users',
            'users' => $this->users->all(),
        ], $status);
    }

    public function createPrivilegedUser(): void
    {
        $this->csrf->verify($_POST);
        $this->userManagement->createPrivileged($_POST, $this->web->requireRole(Role::Administrator));
        $this->web->redirectWithNotice('/admin/users', 'Staff account created.');
    }

    public function toggleUser(int $id): void
    {
        $this->csrf->verify($_POST);
        $this->userManagement->toggleActivation($id, $this->web->requireRole(Role::Administrator));
        $this->web->redirectWithNotice('/admin/users', 'Account access updated.');
    }

    public function changeUserRole(int $id): void
    {
        $this->csrf->verify($_POST);
        $actor = $this->web->requireRole(Role::Administrator);
        $role = Role::tryFrom($this->web->postString('role'));
        if ($role === null) {
            throw new ValidationException(['role' => 'Select a valid role.']);
        }
        $this->userManagement->changeRole($id, $role, $actor);
        $this->web->redirectWithNotice('/admin/users', 'User role updated.');
    }
}
