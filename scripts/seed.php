<?php
declare(strict_types=1);

use CivicPortal\Infrastructure\Database\ConnectionFactory;

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
$pdo = ConnectionFactory::create($config['database']);
$demoUsers = [];
$passwords = [];
$roles = [
    ['Portal Administrator', 'admin@civic.example.test', 'Administrator'],
    ['Alex Morgan', 'engineer.alex@civic.example.test', 'Engineer'],
    ['Sam Patel', 'engineer.sam@civic.example.test', 'Engineer'],
    ['Taylor Reed', 'engineer.taylor@civic.example.test', 'Engineer'],
    ['Jamie Rivera', 'citizen.jamie@civic.example.test', 'Citizen'],
    ['Avery Chen', 'citizen.avery@civic.example.test', 'Citizen'],
    ['Morgan Ellis', 'citizen.morgan@civic.example.test', 'Citizen'],
    ['Jordan Brooks', 'citizen.jordan@civic.example.test', 'Citizen'],
    ['Casey Singh', 'citizen.casey@civic.example.test', 'Citizen'],
];
$existing = $pdo->query("SELECT COUNT(*) FROM users WHERE email LIKE '%@civic.example.test'")->fetchColumn();
if ((int) $existing > 0) {
    echo "Demo accounts already exist. No data or passwords were changed." . PHP_EOL;
    exit(0);
}

$categories = ['Roads', 'Water Supply', 'Sanitation', 'Electricity', 'Street Lighting', 'Drainage', 'Other'];
$statuses = ['New', 'New', 'New', 'Assigned', 'Assigned', 'Assigned', 'In Progress', 'In Progress', 'In Progress', 'Resolved', 'Resolved', 'Closed', 'Closed', 'Rejected', 'Rejected'];
$titles = [
    'Pothole near the community library', 'Low water pressure on Cedar Avenue', 'Overflowing public litter bin',
    'Intermittent power on Birch Street', 'Street light out near the bus stop', 'Blocked storm drain by the park',
    'Damaged road marking at the crossing', 'Water leak beside the recreation centre', 'Missed sanitation collection',
    'Flickering light along Maple Walk', 'Drain cover needs attention', 'Broken pavement near the clinic',
    'Repeated water interruption in the neighbourhood', 'Public tap handle is damaged', 'Graffiti on the underpass wall',
];
$engineerNames = ['Alex Morgan', 'Sam Patel', 'Taylor Reed'];
$citizenNames = ['Jamie Rivera', 'Avery Chen', 'Morgan Ellis', 'Jordan Brooks', 'Casey Singh'];
$engineerIds = [];
$citizenIds = [];

$pdo->beginTransaction();
try {
    $insertUser = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)');
    foreach ($roles as [$name, $email, $role]) {
        $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $insertUser->execute(['name' => $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
        $id = (int) $pdo->lastInsertId();
        $demoUsers[$email] = ['name' => $name, 'role' => $role, 'id' => $id];
        $passwords[$email] = $password;
        if ($role === 'Engineer') {
            $engineerIds[] = $id;
        } elseif ($role === 'Citizen') {
            $citizenIds[] = $id;
        }
    }

    $insertComplaint = $pdo->prepare(
        'INSERT INTO complaints
        (reference, submitter_user_id, submitter_name, submitter_email, title, description, category, location, status)
        VALUES (:reference, :user, :name, :email, :title, :description, :category, :location, :status)'
    );
    $insertUpdate = $pdo->prepare(
        'INSERT INTO complaint_updates (complaint_id, actor_id, previous_status, new_status, comment)
         VALUES (:complaint, :actor, :previous, :next, :comment)'
    );
    $insertAssignment = $pdo->prepare(
        'INSERT INTO complaint_assignments (complaint_id, engineer_id, assigned_by, is_active)
         VALUES (:complaint, :engineer, :admin, :active)'
    );
    $insertNotification = $pdo->prepare(
        'INSERT INTO notifications (user_id, complaint_id, message) VALUES (:user, :complaint, :message)'
    );
    $adminId = $demoUsers['admin@civic.example.test']['id'];
    foreach ($statuses as $index => $status) {
        $citizenIndex = $index % count($citizenIds);
        $engineerIndex = $index % count($engineerIds);
        $reference = sprintf('CC-%s-%08X', date('Y'), $index + 1);
        $insertComplaint->execute([
            'reference' => $reference,
            'user' => $citizenIds[$citizenIndex],
            'name' => $citizenNames[$citizenIndex],
            'email' => $roles[4 + $citizenIndex][1],
            'title' => $titles[$index],
            'description' => 'Demonstration report for the ' . strtolower($categories[$index % count($categories)]) . ' service. Please review the reported location and provide an update.',
            'category' => $categories[$index % count($categories)],
            'location' => ['Cedar Avenue', 'Northside', 'Riverside Park', 'Central District'][$index % 4],
            'status' => $status,
        ]);
        $complaintId = (int) $pdo->lastInsertId();
        $isAssigned = $status !== 'New';
        if ($isAssigned) {
            $assignmentIsActive = !in_array($status, ['Closed', 'Rejected'], true);
            $insertAssignment->execute([
                'complaint' => $complaintId,
                'engineer' => $engineerIds[$engineerIndex],
                'admin' => $adminId,
                'active' => $assignmentIsActive ? 1 : 0,
            ]);
        }
        $insertUpdate->execute([
            'complaint' => $complaintId,
            'actor' => $adminId,
            'previous' => null,
            'next' => $status,
            'comment' => 'Demonstration complaint created in ' . $status . ' status.',
        ]);
        $insertNotification->execute([
            'user' => $citizenIds[$citizenIndex],
            'complaint' => $complaintId,
            'message' => 'Demonstration complaint ' . $reference . ' is currently ' . $status . '.',
        ]);
        if ($isAssigned) {
            $insertNotification->execute([
                'user' => $engineerIds[$engineerIndex],
                'complaint' => $complaintId,
                'message' => 'Demonstration complaint ' . $reference . ' is assigned to your team.',
            ]);
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo "Fictional demo accounts created. Save these locally; passwords are shown only this run:" . PHP_EOL;
foreach ($demoUsers as $email => $account) {
    printf("%-15s %-38s %s\n", $account['role'], $email, $passwords[$email]);
}
echo 'Created 15 fictional complaints with assignments, history and notifications.' . PHP_EOL;
