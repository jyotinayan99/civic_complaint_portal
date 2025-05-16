<?php

$logger = LoggerSingleton::getInstance(__DIR__ . '/logs/app.log');

function exitWithError(string $msg): void {
    http_response_code(500);
    echo $msg;
    exit();
}

function doStartupChecks(): void {
    $dbFile = __DIR__ . '/../db/database.sqlite';

    // If DB missing, create it by including setup
    if (!file_exists($dbFile)) {
        require_once __DIR__ . '/setup.php';
    }

    try {
        $db = new PDO("sqlite:$dbFile");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec("PRAGMA foreign_keys = ON");
    } catch (PDOException $e) {
        exitWithError("Database connection failed: " . $e->getMessage());
    }

    // Check for admin user
    try {
        $stmt = $db->prepare("SELECT COUNT(*) FROM Users WHERE username = :username");
        $stmt->execute([':username' => 'admin']);
        $adminCount = (int)$stmt->fetchColumn();

        if ($adminCount === 0) {
            $passwordHash = password_hash('admin', PASSWORD_DEFAULT);
            $insert = $db->prepare("
                INSERT INTO Users (username, email, password_hash, role) 
                VALUES (:username, :email, :password_hash, :role)
            ");
            $success = $insert->execute([
                ':username' => 'admin',
                ':email' => 'admin@example.com',
                ':password_hash' => $passwordHash,
                ':role' => 'admin'
            ]);
            if (!$success) {
                exitWithError("Failed to create admin user.");
            }
            $logger->log(LogeLevel::INFO, "Admin user created.\n");
        }
    } catch (PDOException $e) {
        exitWithError("Error checking/creating admin user: " . $e->getMessage());
    }
}
