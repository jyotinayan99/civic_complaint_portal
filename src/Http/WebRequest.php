<?php
declare(strict_types=1);

namespace CivicPortal\Http;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Middleware\AuthorizationMiddleware;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Support\Csrf;
use CivicPortal\Support\View;

final class WebRequest
{
    private ?User $user = null;
    public array $errors = [];
    public string $message = '';

    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthorizationMiddleware $authorization,
        private readonly View $views,
    ) {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        $this->user = $id > 0 ? $this->users->find($id) : null;
        if ($this->user !== null && !$this->user->isActive) {
            unset($_SESSION['user_id']);
            $this->user = null;
        }
    }

    public function requireUser(): User
    {
        if ($this->currentUser() === null) {
            $this->redirect('/login');
        }
        return $this->user;
    }

    public function requireRole(Role $role): User
    {
        return $this->authorization->requireRole($this->requireUser(), $role);
    }

    public function currentUser(): ?User
    {
        return $this->user;
    }

    public function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }

    public function postInt(string $key): int
    {
        $value = $this->postString($key);
        return ctype_digit($value) ? (int) $value : 0;
    }

    public function queryString(string $key): string
    {
        return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
    }

    public function queryInt(string $key): int
    {
        $value = $this->queryString($key);
        return ctype_digit($value) ? max(1, (int) $value) : 1;
    }

    public function render(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $notice = (string) ($_SESSION['_notice'] ?? '');
        unset($_SESSION['_notice']);
        $this->views->render($template, $data + [
            'user' => $this->currentUser(),
            'csrfToken' => Csrf::token(),
            'errors' => $this->errors,
            'message' => $this->message,
            'notice' => $notice,
        ]);
    }

    public function redirectWithNotice(string $path, string $notice): never
    {
        $_SESSION['_notice'] = $notice;
        $this->redirect($path);
    }

    public function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
