<?php
declare(strict_types=1);

namespace CivicPortal\Tests\Integration;

use CivicPortal\Domain\Enums\ComplaintStatus;
use CivicPortal\Domain\Enums\Role;
use CivicPortal\Infrastructure\Database\ConnectionFactory;
use CivicPortal\Repositories\ComplaintRepository;
use CivicPortal\Repositories\UserRepository;
use CivicPortal\Services\AttachmentStorage;
use CivicPortal\Services\AuthService;
use CivicPortal\Services\ComplaintService;
use CivicPortal\Services\UserManagementService;
use CivicPortal\Validation\InputValidator;
use CivicPortal\Validation\ValidationException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ComplaintWorkflowTest extends TestCase
{
    private PDO $pdo;
    private UserRepository $users;
    private ComplaintRepository $complaints;
    private ComplaintService $service;
    private AuthService $auth;
    private string $databasePath;
    private int $adminId;
    private int $engineerId;
    private int $secondEngineerId;
    private int $citizenId;

    protected function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'civic-test-');
        $this->pdo = ConnectionFactory::create($this->databasePath);
        $schema = file_get_contents(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql');
        self::assertIsString($schema);
        $this->pdo->exec($schema);
        $this->users = new UserRepository($this->pdo);
        $this->complaints = new ComplaintRepository($this->pdo);
        $validator = new InputValidator();
        $this->service = new ComplaintService(
            $this->pdo,
            $this->complaints,
            $this->users,
            $validator,
            new AttachmentStorage(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'civic-uploads-' . bin2hex(random_bytes(5))),
        );
        $this->auth = new AuthService($this->users, $validator);
        $this->adminId = $this->users->create('Admin', 'admin@test.local', password_hash('admin-password-123', PASSWORD_DEFAULT), Role::Administrator);
        $this->engineerId = $this->users->create('Engineer One', 'engineer@test.local', password_hash('engineer-password-123', PASSWORD_DEFAULT), Role::Engineer);
        $this->secondEngineerId = $this->users->create('Engineer Two', 'engineer2@test.local', password_hash('engineer-password-123', PASSWORD_DEFAULT), Role::Engineer);
        $this->citizenId = $this->users->create('Citizen', 'citizen@test.local', password_hash('citizen-password-123', PASSWORD_DEFAULT), Role::Citizen);
    }

    protected function tearDown(): void
    {
        unset($this->service, $this->auth, $this->users, $this->complaints, $this->pdo);
        gc_collect_cycles();
        if (isset($this->databasePath) && is_file($this->databasePath)) {
            unlink($this->databasePath);
        }
    }

    public function testRegistrationAndLoginUseCitizenRoleAndHashedPasswords(): void
    {
        $registered = $this->auth->register([
            'name' => 'New Citizen',
            'email' => 'new@example.test',
            'password' => 'a-strong-password',
            'role' => Role::Administrator->value,
        ]);
        self::assertSame(Role::Citizen, $registered->role);
        $row = $this->users->findByEmail('new@example.test');
        self::assertNotFalse(password_get_info($row['password_hash'])['algo']);
        self::assertNull($this->auth->login('new@example.test', 'wrong-password'));
        self::assertSame($registered->id, $this->auth->login('new@example.test', 'a-strong-password')?->id);
    }

    public function testGuestTrackingRequiresPrivateToken(): void
    {
        $result = $this->service->submit($this->validComplaint(), null, null);
        self::assertNotNull($result['tracking_token']);
        self::assertFalse($this->service->canTrack($result['reference'], 'incorrect-token'));
        self::assertTrue($this->service->canTrack($result['reference'], $result['tracking_token']));
        $complaint = $this->complaints->findByReference($result['reference']);
        self::assertNotSame($result['tracking_token'], $complaint['tracking_token_hash']);
    }

    public function testAssignmentReassignmentLifecycleHistoryAndNotifications(): void
    {
        $citizen = $this->users->find($this->citizenId);
        $admin = $this->users->find($this->adminId);
        $engineer = $this->users->find($this->engineerId);
        $secondEngineer = $this->users->find($this->secondEngineerId);
        $result = $this->service->submit($this->validComplaint(), $citizen, null);

        $this->service->assign($result['reference'], $this->engineerId, $admin);
        $this->service->assign($result['reference'], $this->secondEngineerId, $admin);
        $complaintId = $this->complaints->findIdByReference($result['reference']);
        self::assertSame($this->secondEngineerId, $this->complaints->activeEngineerId($complaintId));
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM complaint_assignments WHERE is_active = 1')->fetchColumn());

        $this->service->transition($result['reference'], ComplaintStatus::InProgress, 'Work started.', $secondEngineer);
        $this->service->transition($result['reference'], ComplaintStatus::Resolved, 'Repair completed.', $secondEngineer);
        $this->service->transition($result['reference'], ComplaintStatus::Closed, 'Verified by administrator.', $admin);

        $detail = $this->complaints->findByReference($result['reference']);
        self::assertSame('Closed', $detail['status']);
        self::assertSame(6, count($detail['updates']));
        self::assertNull($this->complaints->activeEngineerId($complaintId));
        self::assertSame('Engineer Two', $detail['engineer_name']);
        self::assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM complaint_assignments WHERE complaint_id = ' . $complaintId)->fetchColumn());
        self::assertGreaterThanOrEqual(4, count($this->complaints->notifications($this->citizenId)));
    }

    public function testActiveWorkBlocksAccountChangesUntilTransferred(): void
    {
        $management = new UserManagementService($this->pdo, $this->users, new InputValidator());
        $admin = $this->users->find($this->adminId);
        $engineer = $this->users->find($this->engineerId);
        $reference = $this->service->submit($this->validComplaint(), $this->users->find($this->citizenId), null)['reference'];
        $this->service->assign($reference, $engineer->id, $admin);
        $this->service->transition($reference, ComplaintStatus::InProgress, 'Started', $engineer);

        foreach ([
            fn () => $management->toggleActivation($engineer->id, $admin),
            fn () => $management->changeRole($engineer->id, Role::Citizen, $admin),
        ] as $change) {
            try {
                $change();
                self::fail('Active work must be transferred first.');
            } catch (ValidationException $exception) {
                self::assertStringContainsString('transfer', $exception->errors['assignments']);
                self::assertFalse($this->pdo->inTransaction());
                self::assertTrue($this->users->find($engineer->id)->isActive);
                self::assertSame(Role::Engineer, $this->users->find($engineer->id)->role);
            }
        }

        $this->service->assign($reference, $this->secondEngineerId, $admin);
        $complaint = $this->complaints->findForWorkflow($reference);
        self::assertSame(ComplaintStatus::InProgress, $complaint->status);
        self::assertSame($this->secondEngineerId, $this->complaints->activeEngineerId($complaint->id));
        $history = $this->complaints->findByReference($reference)['updates'];
        self::assertCount(4, $history);
        self::assertSame('In Progress', $history[3]['new_status']);
        self::assertStringContainsString('Engineer Two', $history[3]['comment']);
        self::assertNull($this->complaints->notifications($engineer->id)[0]['reference']);
        self::assertSame($reference, $this->complaints->notifications($this->secondEngineerId)[0]['reference']);
        self::assertCount(3, $this->complaints->notifications($this->citizenId));
        $management->toggleActivation($engineer->id, $admin);
        self::assertFalse($this->users->find($engineer->id)->isActive);
        $this->expectException(RuntimeException::class);
        $this->service->addProgressComment($reference, 'Old session', $engineer);
    }

    public function testDatabaseRejectsTwoActiveAssignments(): void
    {
        $reference = $this->service->submit($this->validComplaint(), null, null)['reference'];
        $this->service->assign($reference, $this->engineerId, $this->users->find($this->adminId));
        $insert = $this->pdo->prepare(
            'INSERT INTO complaint_assignments (complaint_id, engineer_id, assigned_by) VALUES (?, ?, ?)'
        );
        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('UNIQUE constraint failed');
        $insert->execute([$this->complaints->findIdByReference($reference), $this->secondEngineerId, $this->adminId]);
    }

    public function testInvalidTransitionIsRejected(): void
    {
        $admin = $this->users->find($this->adminId);
        $first = $this->service->submit($this->validComplaint(), null, null);
        $this->expectException(RuntimeException::class);
        $this->service->transition($first['reference'], ComplaintStatus::Closed, 'close', $admin);
    }

    public function testCitizenAndEngineerListingsAreScopedToTheirOwnRecords(): void
    {
        $citizen = $this->users->find($this->citizenId);
        $admin = $this->users->find($this->adminId);
        $engineer = $this->users->find($this->engineerId);
        $otherEngineer = $this->users->find($this->secondEngineerId);
        $owned = $this->service->submit($this->validComplaint(), $citizen, null);
        $otherCitizenId = $this->users->create('Other', 'other2@test.local', password_hash('password-123456', PASSWORD_DEFAULT), Role::Citizen);
        $other = $this->service->submit($this->validComplaint('Other report'), $this->users->find($otherCitizenId), null);
        $this->service->assign($owned['reference'], $this->engineerId, $admin);
        $this->service->assign($other['reference'], $this->secondEngineerId, $admin);

        self::assertSame(1, $this->complaints->listing($this->citizenId, Role::Citizen, [], 1)['total']);
        self::assertSame(1, $this->complaints->listing($this->engineerId, Role::Engineer, [], 1)['total']);
        self::assertSame(1, $this->complaints->listing($otherEngineer->id, Role::Engineer, [], 1)['total']);
        self::assertSame(1, $this->complaints->listing($this->adminId, Role::Administrator, ['q' => 'Other report'], 1)['total']);
        self::assertSame(1, $this->complaints->listing($this->adminId, Role::Administrator, ['engineer' => 'Engineer One'], 1)['total']);
        try {
            $this->service->transition($owned['reference'], ComplaintStatus::InProgress, 'unauthorized', $otherEngineer);
            self::fail('An unassigned engineer must not transition a complaint.');
        } catch (RuntimeException) {
            self::assertSame('Assigned', $this->complaints->findByReference($owned['reference'])['status']);
        }
    }

    public function testComplaintAndHistoryWritesRollbackTogether(): void
    {
        $this->pdo->exec(
            "CREATE TRIGGER reject_history BEFORE INSERT ON complaint_updates
             BEGIN SELECT RAISE(ABORT, 'simulated history failure'); END"
        );
        try {
            $this->service->submit($this->validComplaint(), null, null);
            self::fail('Expected the history insert trigger to fail.');
        } catch (PDOException) {
            self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn());
        }
    }

    public function testComplaintValidationRejectsInvalidCategoryAndMissingDetails(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->submit(['title' => '', 'category' => 'Not a category'], null, null);
    }

    public function testCommittedComplaintPersistsWhenOpenedThroughANewConnection(): void
    {
        $result = $this->service->submit($this->validComplaint(), $this->users->find($this->citizenId), null);
        $reopened = ConnectionFactory::create($this->databasePath);
        $statement = $reopened->prepare('SELECT status, title FROM complaints WHERE reference = :reference');
        $statement->execute(['reference' => $result['reference']]);
        self::assertSame(['status' => 'New', 'title' => 'Pothole on Main Street'], $statement->fetch());
    }

    public function testEngineerNeedsAReasonAndClosedComplaintsAreTerminal(): void
    {
        $admin = $this->users->find($this->adminId);
        $engineer = $this->users->find($this->engineerId);
        $citizen = $this->users->find($this->citizenId);
        $result = $this->service->submit($this->validComplaint(), $citizen, null);
        $this->service->assign($result['reference'], $this->engineerId, $admin);
        $this->service->transition($result['reference'], ComplaintStatus::InProgress, 'Started.', $engineer);

        try {
            $this->service->transition($result['reference'], ComplaintStatus::Resolved, '', $engineer);
            self::fail('A resolution reason is mandatory.');
        } catch (ValidationException) {
            self::assertSame('In Progress', $this->complaints->findByReference($result['reference'])['status']);
        }

        $this->service->transition($result['reference'], ComplaintStatus::Resolved, 'Work completed.', $engineer);
        try {
            $this->service->transition($result['reference'], ComplaintStatus::InProgress, '  ', $admin);
            self::fail('Further work requires a reason.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('comment', $exception->errors);
            self::assertSame(ComplaintStatus::Resolved, $this->complaints->findForWorkflow($result['reference'])->status);
        }
        $this->service->transition($result['reference'], ComplaintStatus::Closed, '', $admin);
        self::assertNull($this->complaints->notifications($engineer->id)[0]['reference']);
        try {
            $this->service->transition($result['reference'], ComplaintStatus::InProgress, 'Reopen closed work.', $admin);
            self::fail('Closed complaints are terminal.');
        } catch (RuntimeException) {
            self::assertSame('Closed', $this->complaints->findByReference($result['reference'])['status']);
        }
    }

    public function testOnlyAdministratorsCanCreateAndManagePrivilegedUsers(): void
    {
        $management = new UserManagementService($this->pdo, $this->users, new InputValidator());
        $admin = $this->users->find($this->adminId);
        $engineer = $this->users->find($this->engineerId);
        $management->createPrivileged([
            'name' => 'New Engineer',
            'email' => 'new.engineer@test.local',
            'password' => 'a-strong-password',
            'role' => Role::Engineer->value,
        ], $admin);
        $created = $this->users->findByEmail('new.engineer@test.local');
        self::assertSame(Role::Engineer->value, $created['role']);

        $management->changeRole((int) $created['id'], Role::Citizen, $admin);
        self::assertSame(Role::Citizen, $this->users->find((int) $created['id'])->role);
        $management->toggleActivation((int) $created['id'], $admin);
        self::assertFalse($this->users->find((int) $created['id'])->isActive);

        try {
            $management->createPrivileged([
                'name' => 'Escalated',
                'email' => 'escalated@test.local',
                'password' => 'another-strong-password',
                'role' => Role::Administrator->value,
            ], $engineer);
            self::fail('Engineers must not be able to create privileged accounts.');
        } catch (RuntimeException) {
            self::assertNull($this->users->findByEmail('escalated@test.local'));
        }
    }

    /** @return array<string, string> */
    private function validComplaint(string $title = 'Pothole on Main Street'): array
    {
        return [
            'title' => $title,
            'description' => 'A large pothole is causing a hazard for road users.',
            'category' => 'Roads',
            'location' => 'Main Street near the library',
            'submitter_name' => 'Guest Reporter',
            'submitter_email' => 'guest@example.test',
            'submitter_phone' => '',
        ];
    }
}
