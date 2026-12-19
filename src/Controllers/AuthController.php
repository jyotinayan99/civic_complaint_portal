<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Http\WebRequest;
use CivicPortal\Middleware\CsrfMiddleware;
use CivicPortal\Services\AuthService;
use CivicPortal\Support\Csrf;

final class AuthController
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly AuthService $auth,
        private readonly CsrfMiddleware $csrf,
    ) {
    }

    public function login(): void
    {
        $this->csrf->verify($_POST);
        $user = $this->auth->login($this->web->postString('email'), $this->web->postString('password'));
        if ($user === null) {
            $errors = ['credentials' => 'Email or password is incorrect, or this account is inactive.'];
            $this->web->render('auth/login', ['title' => 'Sign in', 'errors' => $errors]);
            return;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        Csrf::regenerate();
        $this->web->redirectWithNotice('/dashboard', 'Welcome to Civic Portal.');
    }

    public function register(): void
    {
        $this->csrf->verify($_POST);
        $user = $this->auth->register($_POST);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        Csrf::regenerate();
        $this->web->redirectWithNotice('/dashboard', 'Your citizen account is ready.');
    }

    public function logout(): void
    {
        $this->csrf->verify($_POST);
        $_SESSION = [];
        session_regenerate_id(true);
        Csrf::regenerate();
        $_SESSION['_notice'] = 'You have signed out.';
        $this->web->redirect('/');
    }
}
