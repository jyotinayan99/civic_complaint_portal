<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Domain\Enums\Role;
use CivicPortal\Http\WebRequest;
use CivicPortal\Repositories\ComplaintRepository;

final class DashboardController
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly ComplaintRepository $complaints,
    ) {
    }

    public function dashboard(): void
    {
        $user = $this->web->requireUser();
        $recent = $this->complaints->listing($user->id, $user->role, [], 1, 6);
        $data = [
            'title' => 'Dashboard',
            'stats' => $this->complaints->statistics($user->id, $user->role),
            'recent' => $recent['items'],
        ];
        if ($user->role === Role::Administrator) {
            $data['categories'] = $this->complaints->categoryStatistics();
            $data['workloads'] = $this->complaints->engineerWorkloads();
        }
        $this->web->render('dashboard', $data);
    }
}
