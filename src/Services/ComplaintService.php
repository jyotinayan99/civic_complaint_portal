<?php
declare(strict_types=1);

namespace CivicPortal\Services;

use CivicPortal\Domain\Entities\User;
use CivicPortal\Domain\Enums\ComplaintStatus;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Validation\InputValidator;
use CivicPortal\Validation\ValidationException;
use PDO;
use RuntimeException;
use Throwable;

final class ComplaintService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ComplaintRepository $complaints,
        private readonly UserRepository $users,
        private readonly InputValidator $validator,
        private readonly AttachmentStorage $attachments,
    ) {
    }

    /** @return array{reference: string, tracking_token: ?string} */
    public function submit(array $input, ?User $submitter, ?array $upload): array
    {
        if ($submitter !== null) {
            if (!$submitter->isActive || $submitter->role !== Role::Citizen) {
                throw new RuntimeException('Only active citizen accounts can submit an account-linked complaint.');
            }
            $input['submitter_name'] = $submitter->name;
            $input['submitter_email'] = $submitter->email;
        }
        $errors = $this->validator->complaint($input);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        $storedAttachment = $this->attachments->store($upload);
        $reference = 'CC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $token = $submitter === null ? bin2hex(random_bytes(32)) : null;
        try {
            $this->pdo->beginTransaction();
            $id = $this->complaints->create([
                'reference' => $reference,
                'tracking_token_hash' => $token === null ? null : hash('sha256', $token),
                'submitter_user_id' => $submitter?->id,
                'submitter_name' => $submitter?->name ?? trim((string) $input['submitter_name']),
                'submitter_email' => $submitter?->email ?? strtolower(trim((string) $input['submitter_email'])),
                'submitter_phone' => trim((string) ($input['submitter_phone'] ?? '')) ?: null,
                'title' => trim((string) $input['title']),
                'description' => trim((string) $input['description']),
                'category' => (string) $input['category'],
                'location' => trim((string) $input['location']),
            ]);
            $this->complaints->addUpdate($id, $submitter?->id, null, ComplaintStatus::New->value, 'Complaint submitted.');
            if ($storedAttachment !== null) {
                $this->complaints->addAttachment($id, $storedAttachment);
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($storedAttachment !== null) {
                $path = $this->attachments->path($storedAttachment['stored_name']);
                if (is_file($path) && !unlink($path)) {
                    throw new RuntimeException('Database save failed and the uploaded attachment could not be removed.', 0, $exception);
                }
            }
            throw $exception;
        }
        return ['reference' => $reference, 'tracking_token' => $token];
    }

    public function assign(string $reference, int $engineerId, User $actor): void
    {
        $this->requireRole($actor, Role::Administrator);
        $this->transaction(function () use ($reference, $engineerId, $actor): void {
            $complaint = $this->complaints->findForWorkflow($reference);
            $engineer = $this->users->find($engineerId);
            if ($complaint === null || $engineer === null || !$engineer->isActive || $engineer->role !== Role::Engineer) {
                throw new RuntimeException('Select an active engineer and a valid complaint.');
            }
            if (!in_array($complaint->status, [ComplaintStatus::New, ComplaintStatus::Assigned, ComplaintStatus::InProgress], true)) {
                throw new RuntimeException('Only new, assigned or in-progress complaints can be assigned.');
            }
            $complaintId = $complaint->id;
            $previous = $complaint->status->value;
            $next = $complaint->status === ComplaintStatus::InProgress ? $previous : ComplaintStatus::Assigned->value;
            if ($this->complaints->activeEngineerId($complaintId) === $engineerId) {
                throw new ValidationException(['engineer_id' => 'Select a different engineer to transfer this complaint.']);
            }
            $this->complaints->assign($complaintId, $engineerId, $actor->id);
            $this->complaints->setStatus($complaintId, $next);
            $comment = 'Assigned to ' . $engineer->name . '.';
            $this->complaints->addUpdate($complaintId, $actor->id, $previous, $next, $comment);
            $this->complaints->notify($engineerId, $complaintId, 'Complaint ' . $complaint->reference . ' was assigned to you.');
            $this->complaints->citizenNotification($complaintId, 'Your complaint ' . $complaint->reference . ' was assigned.');
        });
    }

    public function transition(string $reference, ComplaintStatus $next, string $comment, User $actor): void
    {
        $this->transaction(function () use ($reference, $next, $comment, $actor): void {
            $complaint = $this->complaints->findForWorkflow($reference);
            if ($complaint === null) {
                throw new RuntimeException('Complaint not found.');
            }
            $current = $complaint->status;
            $comment = trim($comment);
            $commentLength = preg_match_all('/./us', $comment);
            if ($commentLength === false || $commentLength > 2000) {
                throw new ValidationException(['comment' => 'Comments must be no more than 2,000 characters.']);
            }
            if (in_array($next, [ComplaintStatus::Resolved, ComplaintStatus::Rejected, ComplaintStatus::InProgress], true) && $comment === '') {
                throw new ValidationException(['comment' => 'A reason or progress note is required for this action.']);
            }
            $this->assertTransitionAllowed($current, $next, $actor, $complaint->id);
            $complaintId = $complaint->id;
            $engineerId = $this->complaints->activeEngineerId($complaintId);
            $this->complaints->setStatus($complaintId, $next->value);
            if (in_array($next, [ComplaintStatus::Closed, ComplaintStatus::Rejected], true)) {
                $this->complaints->endActiveAssignment($complaintId);
            }
            $this->complaints->addUpdate($complaintId, $actor->id, $current->value, $next->value, $comment);
            $message = 'Complaint ' . $complaint->reference . ' is now ' . $next->value . '.';
            $this->complaints->citizenNotification($complaintId, $message);
            if ($engineerId !== null && $engineerId !== $actor->id) {
                $this->complaints->notify($engineerId, $complaintId, $message);
            }
        });
    }

    public function addProgressComment(string $reference, string $comment, User $actor): void
    {
        $comment = trim($comment);
        $commentLength = preg_match_all('/./us', $comment);
        if ($comment === '' || $commentLength === false || $commentLength > 2000) {
            throw new ValidationException(['comment' => 'Enter a progress note of at most 2,000 characters.']);
        }
        $this->transaction(function () use ($reference, $comment, $actor): void {
            $complaint = $this->complaints->findForWorkflow($reference);
            if ($complaint === null || !$actor->isActive || $actor->role !== Role::Engineer
                || $this->complaints->activeEngineerId($complaint->id) !== $actor->id
                || $complaint->status !== ComplaintStatus::InProgress) {
                throw new RuntimeException('You cannot add a progress note to this complaint.');
            }
            $status = $complaint->status->value;
            $this->complaints->addUpdate($complaint->id, $actor->id, $status, $status, $comment);
            $this->complaints->citizenNotification($complaint->id, 'A progress update was added to complaint ' . $complaint->reference . '.');
        });
    }

    public function canTrack(string $reference, string $token): bool
    {
        $complaint = $this->complaints->findForWorkflow($reference);
        return $complaint !== null && $complaint->trackingTokenHash !== null
            && hash_equals((string) $complaint->trackingTokenHash, hash('sha256', $token));
    }

    private function assertTransitionAllowed(ComplaintStatus $current, ComplaintStatus $next, User $actor, int $complaintId): void
    {
        $allowed = $actor->isActive && match ($current) {
            ComplaintStatus::Assigned => $next === ComplaintStatus::InProgress && $actor->role === Role::Engineer
                && $this->complaints->activeEngineerId($complaintId) === $actor->id,
            ComplaintStatus::InProgress => in_array($next, [ComplaintStatus::Resolved, ComplaintStatus::Rejected], true)
                && $actor->role === Role::Engineer && $this->complaints->activeEngineerId($complaintId) === $actor->id,
            ComplaintStatus::Resolved => in_array($next, [ComplaintStatus::Closed, ComplaintStatus::InProgress], true)
                && $actor->role === Role::Administrator,
            default => false,
        };
        if (!$allowed) {
            throw new RuntimeException('That complaint status transition is not permitted.');
        }
    }

    private function requireRole(User $user, Role $role): void
    {
        if (!$user->isActive || $user->role !== $role) {
            throw new RuntimeException('You are not authorised to perform this action.');
        }
    }

    private function transaction(callable $operation): void
    {
        $this->pdo->beginTransaction();
        try {
            $operation();
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
