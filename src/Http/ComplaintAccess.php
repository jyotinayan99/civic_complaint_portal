<?php
declare(strict_types=1);

namespace CivicPortal\Http;

use CivicPortal\Domain\Enums\Role;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Services\ComplaintService;

final class ComplaintAccess
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly ComplaintRepository $complaints,
        private readonly ComplaintService $complaintService,
    ) {
    }

    public function canViewComplaint(array $complaint): bool
    {
        $user = $this->web->currentUser();
        if ($user?->role === Role::Administrator) {
            return true;
        }
        if ($user?->role === Role::Citizen && (int) $complaint['submitter_user_id'] === $user->id) {
            return true;
        }
        if ($user?->role === Role::Engineer && $this->complaints->activeEngineerId((int) $complaint['id']) === $user->id) {
            return true;
        }
        $token = $_SESSION['tracked_complaints'][$complaint['reference']] ?? null;
        return is_string($token) && $this->complaintService->canTrack((string) $complaint['reference'], $token);
    }
}
