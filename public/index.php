<?php
declare(strict_types=1);

$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicRoot = realpath(__DIR__);
$requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($requestPath, '/\\'));
if ($requestPath !== '/' && $publicRoot !== false && $requestedFile !== false
    && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR) && is_file($requestedFile)) {
    return false;
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Support' . DIRECTORY_SEPARATOR . 'helpers.php';

use CivicPortal\Controllers\AuthController;
use CivicPortal\Controllers\DashboardController;
use CivicPortal\Controllers\ComplaintController;
use CivicPortal\Controllers\AdminUserController;
use CivicPortal\Controllers\NotificationController;
use CivicPortal\Controllers\AttachmentController;
use CivicPortal\Http\ComplaintAccess;
use CivicPortal\Http\Router;
use CivicPortal\Http\WebRequest;
use CivicPortal\Infrastructure\Database\ConnectionFactory;
use CivicPortal\Infrastructure\Logging\FileLogger;
use CivicPortal\Middleware\AuthorizationMiddleware;
use CivicPortal\Middleware\CsrfMiddleware;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Services\AttachmentStorage;
use CivicPortal\Services\AuthService;
use CivicPortal\Services\ComplaintService;
use CivicPortal\Services\UserManagementService;
use CivicPortal\Support\View;
use CivicPortal\Validation\InputValidator;

$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('civic_portal');
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

$pdo = ConnectionFactory::create($config['database']);
$users = new UserRepository($pdo);
$complaints = new ComplaintRepository($pdo);
$validator = new InputValidator();
$attachments = new AttachmentStorage($config['uploads']);
$web = new WebRequest($users, new AuthorizationMiddleware(), new View(dirname(__DIR__) . '/views'));
$csrf = new CsrfMiddleware();
$auth = new AuthService($users, $validator);
$complaintService = new ComplaintService($pdo, $complaints, $users, $validator, $attachments);
$userManagement = new UserManagementService($pdo, $users, $validator);
$access = new ComplaintAccess($web, $complaints, $complaintService);
$router = new Router(
    $web,
    new FileLogger($config['logs']),
    new AuthController($web, $auth, $csrf),
    new DashboardController($web, $complaints),
    new ComplaintController($web, $complaints, $complaintService, $csrf, $access),
    new AdminUserController($web, $users, $userManagement, $csrf),
    new NotificationController($web, $complaints, $csrf),
    new AttachmentController($complaints, $attachments, $access),
);
$router->run();
