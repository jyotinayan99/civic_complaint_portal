<?php
declare(strict_types=1);

namespace CivicPortal\Repositories;

use CivicPortal\Domain\Entities\Complaint;
use CivicPortal\Domain\Enums\Role;
use PDO;

final class ComplaintRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO complaints
                (reference, tracking_token_hash, submitter_user_id, submitter_name, submitter_email, submitter_phone,
                 title, description, category, location)
             VALUES
                (:reference, :token_hash, :user_id, :name, :email, :phone, :title, :description, :category, :location)'
        );
        $statement->execute([
            'reference' => $data['reference'],
            'token_hash' => $data['tracking_token_hash'],
            'user_id' => $data['submitter_user_id'],
            'name' => $data['submitter_name'],
            'email' => $data['submitter_email'],
            'phone' => $data['submitter_phone'],
            'title' => $data['title'],
            'description' => $data['description'],
            'category' => $data['category'],
            'location' => $data['location'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function addAttachment(int $complaintId, array $attachment): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO complaint_attachments (complaint_id, original_name, stored_name, mime_type, size_bytes)
             VALUES (:complaint_id, :original_name, :stored_name, :mime_type, :size_bytes)'
        );
        $statement->execute([
            'complaint_id' => $complaintId,
            'original_name' => $attachment['original_name'],
            'stored_name' => $attachment['stored_name'],
            'mime_type' => $attachment['mime_type'],
            'size_bytes' => $attachment['size_bytes'],
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findByReference(string $reference): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*, u.name AS account_name, a.engineer_id, e.name AS engineer_name
             FROM complaints c
             LEFT JOIN users u ON u.id = c.submitter_user_id
             LEFT JOIN complaint_assignments a ON a.id = (
                 SELECT latest.id FROM complaint_assignments latest
                 WHERE latest.complaint_id = c.id ORDER BY latest.id DESC LIMIT 1
             )
             LEFT JOIN users e ON e.id = a.engineer_id
             WHERE c.reference = :reference'
        );
        $statement->execute(['reference' => $reference]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        $updates = $this->pdo->prepare(
            'SELECT cu.*, u.name AS actor_name FROM complaint_updates cu
             LEFT JOIN users u ON u.id = cu.actor_id WHERE cu.complaint_id = :id ORDER BY cu.created_at, cu.id'
        );
        $updates->execute(['id' => $row['id']]);
        $row['updates'] = $updates->fetchAll();

        $attachments = $this->pdo->prepare('SELECT * FROM complaint_attachments WHERE complaint_id = :id ORDER BY id');
        $attachments->execute(['id' => $row['id']]);
        $row['attachments'] = $attachments->fetchAll();
        return $row;
    }

    public function findForWorkflow(string $reference): ?Complaint
    {
        $statement = $this->pdo->prepare(
            'SELECT id, reference, status, tracking_token_hash FROM complaints WHERE reference = :reference'
        );
        $statement->execute(['reference' => $reference]);
        $row = $statement->fetch();
        return $row === false ? null : Complaint::fromRow($row);
    }

    public function findIdByReference(string $reference): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM complaints WHERE reference = :reference');
        $statement->execute(['reference' => $reference]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** @param array<string, string> $filters
     *  @return array{items: list<array<string, mixed>>, total: int, pages: int}
     */
    public function listing(?int $userId, ?Role $role, array $filters, int $page, int $perPage = 10): array
    {
        $where = [];
        $params = [];
        if ($role === Role::Citizen) {
            $where[] = 'c.submitter_user_id = :scope_user';
            $params['scope_user'] = $userId;
        } elseif ($role === Role::Engineer) {
            $where[] = 'EXISTS (SELECT 1 FROM complaint_assignments scope_a WHERE scope_a.complaint_id = c.id AND scope_a.engineer_id = :scope_user AND scope_a.is_active = 1)';
            $params['scope_user'] = $userId;
        }
        foreach (['status', 'category'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $where[] = "c.$field = :$field";
                $params[$field] = $filters[$field];
            }
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(c.reference LIKE :query_reference OR c.title LIKE :query_title
                OR c.submitter_name LIKE :query_name OR c.submitter_email LIKE :query_email
                OR c.category LIKE :query_category OR e.name LIKE :query_engineer)';
            $search = '%' . $filters['q'] . '%';
            foreach (['reference', 'title', 'name', 'email', 'category', 'engineer'] as $field) {
                $params['query_' . $field] = $search;
            }
        }
        if (($filters['engineer'] ?? '') !== '') {
            $where[] = 'e.name LIKE :engineer';
            $params['engineer'] = '%' . $filters['engineer'] . '%';
        }
        $from = ' FROM complaints c
            LEFT JOIN complaint_assignments a ON a.id = (
                SELECT latest.id FROM complaint_assignments latest
                WHERE latest.complaint_id = c.id ORDER BY latest.id DESC LIMIT 1
            )
            LEFT JOIN users e ON e.id = a.engineer_id';
        $clause = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $count = $this->pdo->prepare('SELECT COUNT(DISTINCT c.id)' . $from . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max($page, 1), $pages);
        $order = match ($filters['sort'] ?? 'newest') {
            'oldest' => 'c.created_at ASC, c.id ASC',
            'title' => 'c.title COLLATE NOCASE ASC, c.id DESC',
            'status' => 'c.status COLLATE NOCASE ASC, c.created_at DESC',
            default => 'c.created_at DESC, c.id DESC',
        };
        $query = $this->pdo->prepare(
            'SELECT c.*, e.name AS engineer_name' . $from . $clause .
            ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $query->bindValue(':' . $key, $value);
        }
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();
        return ['items' => $query->fetchAll(), 'total' => $total, 'pages' => $pages];
    }

    public function assign(int $complaintId, int $engineerId, int $actorId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE complaint_assignments SET is_active = 0, ended_at = CURRENT_TIMESTAMP
             WHERE complaint_id = :complaint_id AND is_active = 1'
        );
        $statement->execute(['complaint_id' => $complaintId]);
        $statement = $this->pdo->prepare(
            'INSERT INTO complaint_assignments (complaint_id, engineer_id, assigned_by)
             VALUES (:complaint_id, :engineer_id, :actor_id)'
        );
        $statement->execute(['complaint_id' => $complaintId, 'engineer_id' => $engineerId, 'actor_id' => $actorId]);
    }

    public function activeEngineerId(int $complaintId): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT engineer_id FROM complaint_assignments WHERE complaint_id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $complaintId]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function endActiveAssignment(int $complaintId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE complaint_assignments SET is_active = 0, ended_at = CURRENT_TIMESTAMP
             WHERE complaint_id = :complaint_id AND is_active = 1'
        );
        $statement->execute(['complaint_id' => $complaintId]);
    }

    public function addUpdate(int $complaintId, ?int $actorId, ?string $previous, string $next, string $comment): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO complaint_updates (complaint_id, actor_id, previous_status, new_status, comment)
             VALUES (:complaint_id, :actor_id, :previous, :next, :comment)'
        );
        $statement->execute([
            'complaint_id' => $complaintId,
            'actor_id' => $actorId,
            'previous' => $previous,
            'next' => $next,
            'comment' => $comment,
        ]);
        $statement = $this->pdo->prepare('UPDATE complaints SET updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute(['id' => $complaintId]);
    }

    public function setStatus(int $complaintId, string $status): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE complaints SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute(['status' => $status, 'id' => $complaintId]);
    }

    public function notify(int $userId, int $complaintId, string $message): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, complaint_id, message) VALUES (:user, :complaint, :message)'
        );
        $statement->execute(['user' => $userId, 'complaint' => $complaintId, 'message' => $message]);
    }

    /** @return list<array<string, mixed>> */
    public function notifications(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT n.*, c.reference FROM notifications n
             JOIN users u ON u.id = n.user_id
             LEFT JOIN complaints c ON c.id = n.complaint_id AND (
                 u.role = \'Administrator\'
                 OR (u.role = \'Citizen\' AND c.submitter_user_id = u.id)
                 OR (u.role = \'Engineer\' AND EXISTS (
                     SELECT 1 FROM complaint_assignments a
                     WHERE a.complaint_id = c.id AND a.engineer_id = u.id AND a.is_active = 1
                 ))
             )
             WHERE n.user_id = :user ORDER BY n.created_at DESC, n.id DESC LIMIT 50'
        );
        $statement->execute(['user' => $userId]);
        return $statement->fetchAll();
    }

    public function markNotificationRead(int $notificationId, int $userId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user'
        );
        $statement->execute(['id' => $notificationId, 'user' => $userId]);
    }

    /** @return array<string, mixed>|null */
    public function attachment(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.*, c.id AS id, c.reference, c.submitter_user_id, c.tracking_token_hash FROM complaint_attachments a
             JOIN complaints c ON c.id = a.complaint_id WHERE a.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return array<string, int> */
    public function statistics(?int $userId, ?Role $role): array
    {
        $scope = '';
        $params = [];
        if ($role === Role::Citizen) {
            $scope = ' WHERE submitter_user_id = :user';
            $params['user'] = $userId;
        } elseif ($role === Role::Engineer) {
            $scope = ' WHERE id IN (SELECT complaint_id FROM complaint_assignments WHERE engineer_id = :user AND is_active = 1)';
            $params['user'] = $userId;
        }
        $statement = $this->pdo->prepare('SELECT status, COUNT(*) AS amount FROM complaints' . $scope . ' GROUP BY status');
        $statement->execute($params);
        $stats = array_fill_keys(['New', 'Assigned', 'In Progress', 'Resolved', 'Closed', 'Rejected'], 0);
        foreach ($statement->fetchAll() as $row) {
            $stats[$row['status']] = (int) $row['amount'];
        }
        return $stats;
    }

    /** @return list<array<string, mixed>> */
    public function categoryStatistics(): array
    {
        return $this->pdo->query(
            'SELECT category, COUNT(*) AS amount FROM complaints GROUP BY category ORDER BY amount DESC, category'
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function engineerWorkloads(): array
    {
        return $this->pdo->query(
            "SELECT u.id, u.name, COUNT(a.id) AS workload FROM users u
             LEFT JOIN complaint_assignments a ON a.engineer_id = u.id AND a.is_active = 1
             WHERE u.role = 'Engineer' AND u.is_active = 1 GROUP BY u.id ORDER BY workload DESC, u.name"
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function engineers(): array
    {
        return $this->pdo->query(
            "SELECT id, name, email FROM users WHERE role = 'Engineer' AND is_active = 1 ORDER BY name"
        )->fetchAll();
    }

    public function citizenNotification(int $complaintId, string $message): void
    {
        $statement = $this->pdo->prepare('SELECT submitter_user_id FROM complaints WHERE id = :id');
        $statement->execute(['id' => $complaintId]);
        $userId = $statement->fetchColumn();
        if ($userId !== false && $userId !== null) {
            $this->notify((int) $userId, $complaintId, $message);
        }
    }
}
