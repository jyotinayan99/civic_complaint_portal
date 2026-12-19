<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Http\WebRequest;
use CivicPortal\Middleware\CsrfMiddleware;
use CivicPortal\Repositories\ComplaintRepository;

final class NotificationController
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly ComplaintRepository $complaints,
        private readonly CsrfMiddleware $csrf,
    ) {
    }

    public function notifications(): void
    {
        $user = $this->web->requireUser();
        $this->web->render('notifications', ['title' => 'Notifications', 'items' => $this->complaints->notifications($user->id)]);
    }

    public function markRead(int $id): void
    {
        $this->csrf->verify($_POST);
        $this->complaints->markNotificationRead($id, $this->web->requireUser()->id);
        $this->web->redirectWithNotice('/notifications', 'Notification marked as read.');
    }
}
