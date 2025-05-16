<?php
require_once __DIR__ . '/../logger/loggersingleton.php';
require_once __DIR__ . '/../logger/loglevel.php';

$dbFile = __DIR__ . '/../db/database.sqlite';
$logger = LoggerSingleton::getInstance(__DIR__ . '/../logs/app.log');

try {
    $db = new PDO("sqlite:$dbFile");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($username && $email && $password && $role) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO Users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
        try {
            $stmt->execute([$username, $email, $passwordHash, $role]);
            $message = "User '$username' added successfully.";
            $logger->log(LogLevel::INFO, "New user added: $username with role $role");
        } catch (PDOException $ex) {
            $message = "Error adding user: " . $ex->getMessage();
            $logger->log(LogLevel::ERROR, $message);
        }
    } else {
        $message = "All fields are required to add a user.";
    }
}

$filterRole = $_GET['role'] ?? '';

try {
    if ($filterRole) {
        $stmt = $db->prepare("SELECT id, username, email, role, created_at FROM Users WHERE role = ?");
        $stmt->execute([$filterRole]);
    } else {
        $stmt = $db->query("SELECT id, username, email, role, created_at FROM Users");
    }
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    die("Failed to fetch users: " . $ex->getMessage());
}

$roles = ['admin', 'engineer', 'user', 'guest'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin Panel - User Management</title>
<style>
    body { font-family: Arial, sans-serif; padding: 20px; max-width: 900px; margin: auto; }
    h1 { color: #333; }
    form { margin-bottom: 20px; }
    label { display: block; margin-top: 10px; }
    input, select { padding: 6px; width: 100%; max-width: 300px; }
    button { margin-top: 10px; padding: 8px 15px; }
    table { border-collapse: collapse; width: 100%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #f4f4f4; }
    .message { margin: 15px 0; padding: 10px; border-radius: 4px; }
    .success { background-color: #d4edda; color: #155724; }
    .error { background-color: #f8d7da; color: #721c24; }
</style>
</head>
<body>

<h1>Admin User Management</h1>

<?php if ($message): ?>
    <div class="message <?= strpos($message, 'Error') === 0 ? 'error' : 'success' ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Role filter form -->
<form method="GET">
    <label for="role">Filter users by role:</label>
    <select name="role" id="role" onchange="this.form.submit()">
        <option value="">-- All roles --</option>
        <?php foreach ($roles as $role): ?>
            <option value="<?= $role ?>" <?= ($filterRole === $role) ? 'selected' : '' ?>>
                <?= ucfirst($role) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<!-- Add user form -->
<form method="POST">
    <h2>Add New User</h2>
    <input type="hidden" name="add_user" value="1" />
    <label for="username">Username:</label>
    <input type="text" id="username" name="username" required />

    <label for="email">Email:</label>
    <input type="email" id="email" name="email" required />

    <label for="password">Password:</label>
    <input type="password" id="password" name="password" required />

    <label for="role_select">Role:</label>
    <select name="role" id="role_select" required>
        <option value="">Select role</option>
        <?php foreach ($roles as $role): ?>
            <option value="<?= $role ?>"><?= ucfirst($role) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Add User</button>
</form>

<!-- Users table -->
<h2>User List <?= $filterRole ? "(Role: " . htmlspecialchars($filterRole) . ")" : "(All)" ?></h2>
<table>
    <thead>
        <tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created At</th></tr>
    </thead>
    <tbody>
        <?php if ($users): ?>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars($user['role']) ?></td>
                    <td><?= $user['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5" style="text-align:center;">No users found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</body>
</html>