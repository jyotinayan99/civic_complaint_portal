<?php
declare(strict_types=1);

namespace CivicPortal\Http;

use CivicPortal\Controllers\AdminUserController;
use CivicPortal\Controllers\AttachmentController;
use CivicPortal\Controllers\AuthController;
use CivicPortal\Controllers\ComplaintController;
use CivicPortal\Controllers\DashboardController;
use CivicPortal\Controllers\NotificationController;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Infrastructure\Logging\FileLogger;
use CivicPortal\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class Router
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly FileLogger $logger,
        private readonly AuthController $authController,
        private readonly DashboardController $dashboardController,
        private readonly ComplaintController $complaintController,
        private readonly AdminUserController $adminController,
        private readonly NotificationController $notificationsController,
        private readonly AttachmentController $attachmentController,
    ) {
    }

    public function run(): void
    {
        try {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $this->dispatch($method, $path);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->web->errors = $exception->errors;
            $this->web->message = $exception->getMessage();
            $this->renderValidationPage(422);
        } catch (RuntimeException $exception) {
            $this->web->message = $exception->getMessage();
            $status = str_contains(strtolower($exception->getMessage()), 'not authorised') ? 403 : 400;
            $this->web->render('errors/message', ['title' => 'Unable to complete that action'], $status);
        } catch (Throwable $exception) {
            $this->logger->error($exception::class . ': ' . $exception->getMessage());
            $this->web->message = 'An unexpected error occurred. Please try again later.';
            $this->web->render('errors/message', ['title' => 'Something went wrong'], 500);
        }
    }

    private function dispatch(string $method, string $path): void
    {
        if ($path === '/' && $method === 'GET') {
            $this->web->render('home', ['title' => 'Civic Complaint Portal']);
            return;
        }
        if ($path === '/login') {
            if ($method === 'GET' && $this->web->currentUser() !== null) {
                $this->web->redirect('/dashboard');
            }
            $method === 'POST' ? $this->authController->login() : $this->web->render('auth/login', ['title' => 'Sign in']);
            return;
        }
        if ($path === '/register') {
            if ($method === 'GET' && $this->web->currentUser() !== null) {
                $this->web->redirect('/dashboard');
            }
            $method === 'POST' ? $this->authController->register() : $this->web->render('auth/register', ['title' => 'Create an account']);
            return;
        }
        if ($path === '/logout' && $method === 'POST') {
            $this->authController->logout();
        }
        if ($path === '/dashboard' && $method === 'GET') {
            $this->dashboardController->dashboard();
            return;
        }
        if ($path === '/complaints/new') {
            $method === 'POST' ? $this->complaintController->submitComplaint() : $this->complaintController->complaintForm();
            return;
        }
        if ($path === '/track') {
            $method === 'POST' ? $this->complaintController->trackComplaint() : $this->web->render('complaints/track', ['title' => 'Track a complaint']);
            return;
        }
        if ($path === '/complaints' && $method === 'GET') {
            $this->complaintController->complaintList();
            return;
        }
        if ($path === '/notifications' && $method === 'GET') {
            $this->notificationsController->notifications();
            return;
        }
        if (preg_match('#\A/complaints/([A-Z0-9-]+)\z#', $path, $matches) === 1 && $method === 'GET') {
            $this->complaintController->complaintDetail($matches[1]);
            return;
        }
        if (preg_match('#\A/complaints/([A-Z0-9-]+)/assign\z#', $path, $matches) === 1 && $method === 'POST') {
            $this->complaintController->assignComplaint($matches[1]);
            return;
        }
        if (preg_match('#\A/complaints/([A-Z0-9-]+)/transition\z#', $path, $matches) === 1 && $method === 'POST') {
            $this->complaintController->transitionComplaint($matches[1]);
            return;
        }
        if (preg_match('#\A/complaints/([A-Z0-9-]+)/comment\z#', $path, $matches) === 1 && $method === 'POST') {
            $this->complaintController->comment($matches[1]);
        }
        if (preg_match('#\A/notifications/(\d+)/read\z#', $path, $matches) === 1 && $method === 'POST') {
            $this->notificationsController->markRead((int) $matches[1]);
        }
        if ($path === '/admin/users' && $method === 'GET') {
            $this->adminController->adminUsers();
            return;
        }
        if ($path === '/admin/users' && $method === 'POST') {
            $this->adminController->createPrivilegedUser();
            return;
        }
        if (preg_match('#\A/admin/users/(\d+)/(activate|role)\z#', $path, $matches) === 1 && $method === 'POST') {
            $matches[2] === 'activate' ? $this->adminController->toggleUser((int) $matches[1]) : $this->adminController->changeUserRole((int) $matches[1]);
            return;
        }
        if (preg_match('#\A/attachments/(\d+)\z#', $path, $matches) === 1 && $method === 'GET') {
            $this->attachmentController->downloadAttachment((int) $matches[1]);
            return;
        }
        $this->web->render('errors/message', ['title' => 'Page not found'], 404);
    }

    private function renderValidationPage(int $status): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($path === '/login') {
            $this->web->render('auth/login', ['title' => 'Sign in'], $status);
            return;
        }
        if ($path === '/register') {
            $this->web->render('auth/register', ['title' => 'Create an account'], $status);
            return;
        }
        if ($path === '/complaints/new') {
            $this->complaintController->complaintForm($status);
            return;
        }
        if (preg_match('#\A/admin/users(?:/\d+/(?:activate|role))?\z#', $path) === 1 && $this->web->currentUser()?->role === Role::Administrator) {
            $this->adminController->adminUsers($status);
            return;
        }
        if (preg_match('#\A/complaints/([A-Z0-9-]+)/(?:assign|transition|comment)\z#', $path, $matches) === 1) {
            $this->complaintController->complaintDetail($matches[1], $status);
            return;
        }
        $this->web->render('errors/message', ['title' => 'Check your information'], $status);
    }
}
