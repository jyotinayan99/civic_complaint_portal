<?php
declare(strict_types=1);

use CivicPortal\Infrastructure\Database\ConnectionFactory;

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
$schemaPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    throw new RuntimeException('Unable to read database/schema.sql.');
}

$pdo = ConnectionFactory::create($config['database']);
$pdo->exec($schema);
echo 'Database schema is ready at ' . $config['database'] . PHP_EOL;
