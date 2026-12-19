<?php
declare(strict_types=1);

namespace CivicPortal\Controllers;

use CivicPortal\Domain\Enums\ComplaintStatus;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Http\ComplaintAccess;
use CivicPortal\Http\WebRequest;
use CivicPortal\Middleware\CsrfMiddleware;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Services\ComplaintService;
use CivicPortal\Validation\ComplaintCategories;
use CivicPortal\Validation\ValidationException;
use RuntimeException;

final class ComplaintController
{
    public function __construct(
        private readonly WebRequest $web,
        private readonly ComplaintRepository $complaints,
        private readonly ComplaintService $complaintService,
        private readonly CsrfMiddleware $csrf,
        private readonly ComplaintAccess $access,
    ) {
    }

    public function complaintForm(int $status = 200): void
    {
        $user = $this->web->currentUser();
        $this->web->render('complaints/form', [
            'title' => 'Report a complaint',
            'categories' => ComplaintCategories::values(),
            'currentUser' => $user,
        ], $status);
    }

    public function submitComplaint(): void
    {
        $this->csrf->verify($_POST);
        $user = $this->web->currentUser();
        $result = $this->complaintService->submit($_POST, $user, $_FILES['attachment'] ?? null);
        $_SESSION['tracked_complaints'][$result['reference']] = $result['tracking_token'];
        $this->web->render('complaints/submitted', [
            'title' => 'Complaint submitted',
            'reference' => $result['reference'],
            'trackingToken' => $result['tracking_token'],
        ]);
    }

    public function trackComplaint(): void
    {
        $this->csrf->verify($_POST);
        $reference = strtoupper(trim($this->web->postString('reference')));
        $token = trim($this->web->postString('tracking_token'));
        if (!$this->complaintService->canTrack($reference, $token)) {
            throw new RuntimeException('The reference and private tracking token did not match.');
        }
        $_SESSION['tracked_complaints'][$reference] = $token;
        $this->web->redirectWithNotice('/complaints/' . rawurlencode($reference), 'Private tracking token verified.');
    }

    public function complaintList(): void
    {
        $user = $this->web->requireUser();
        $filters = [
            'q' => trim($this->web->queryString('q')),
            'status' => $this->web->queryString('status'),
            'category' => $this->web->queryString('category'),
            'engineer' => trim($this->web->queryString('engineer')),
            'sort' => $this->web->queryString('sort') ?: 'newest',
        ];
        if (!in_array($filters['sort'], ['newest', 'oldest', 'title', 'status'], true)) {
            $filters['sort'] = 'newest';
        }
        $validStatuses = array_map(static fn (ComplaintStatus $status): string => $status->value, ComplaintStatus::cases());
        if ($filters['status'] !== '' && !in_array($filters['status'], $validStatuses, true)) {
            $filters['status'] = '';
        }
        if ($filters['category'] !== '' && !in_array($filters['category'], ComplaintCategories::values(), true)) {
            $filters['category'] = '';
        }
        $listing = $this->complaints->listing(
            $user->id,
            $user->role,
            $filters,
            $this->web->queryInt('page'),
        );
        $this->web->render('complaints/list', [
            'title' => 'Complaints',
            'listing' => $listing,
            'filters' => $filters,
            'categories' => ComplaintCategories::values(),
            'statuses' => $validStatuses,
            'engineers' => $user->role === Role::Administrator ? $this->complaints->engineers() : [],
            'page' => min($this->web->queryInt('page'), $listing['pages']),
        ]);
    }

    public function complaintDetail(string $reference, int $status = 200): void
    {
        $complaint = $this->complaints->findByReference($reference);
        if ($complaint === null || !$this->access->canViewComplaint($complaint)) {
            if ($status === 422) {
                $this->web->render('errors/message', ['title' => 'Check your information'], $status);
                return;
            }
            throw new RuntimeException('Complaint not found or you are not authorised to view it.');
        }
        $user = $this->web->currentUser();
        $this->web->render('complaints/detail', [
            'title' => 'Complaint ' . $reference,
            'complaint' => $complaint,
            'engineers' => $user?->role === Role::Administrator ? $this->complaints->engineers() : [],
        ], $status);
    }

    public function assignComplaint(string $reference): void
    {
        $this->csrf->verify($_POST);
        $this->complaintService->assign($reference, $this->web->postInt('engineer_id'), $this->web->requireUser());
        $this->web->redirectWithNotice('/complaints/' . rawurlencode($reference), 'Engineer assignment updated.');
    }

    public function transitionComplaint(string $reference): void
    {
        $this->csrf->verify($_POST);
        $status = ComplaintStatus::tryFrom($this->web->postString('status'));
        if ($status === null) {
            throw new ValidationException(['status' => 'Select a valid status action.']);
        }
        $this->complaintService->transition($reference, $status, $this->web->postString('comment'), $this->web->requireUser());
        if ($status === ComplaintStatus::Rejected) {
            $this->web->redirectWithNotice('/complaints', 'Complaint rejected successfully.');
        }
        $this->web->redirectWithNotice('/complaints/' . rawurlencode($reference), 'Complaint status updated.');
    }

    public function comment(string $reference): void
    {
        $this->csrf->verify($_POST);
        $this->complaintService->addProgressComment($reference, $this->web->postString('comment'), $this->web->requireUser());
        $this->web->redirectWithNotice('/complaints/' . rawurlencode($reference), 'Progress update added.');
    }
}
