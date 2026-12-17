<?php
declare(strict_types=1);

/**
 * CLI-only helper to initialize the MySQL database and tables for local XAMPP.
 * Usage: php scripts/init-db.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

$dbConfigPath = dirname(__DIR__) . '/config/database.php';
if (!is_file($dbConfigPath)) {
    fwrite(STDERR, "Missing config/database.php. Copy config/database.example.php first.\n");
    exit(1);
}

$dbConfig = require $dbConfigPath;
$schemaPath = dirname(__DIR__) . '/database/schema.sql';

if (!is_file($schemaPath)) {
    fwrite(STDERR, "Missing database/schema.sql.\n");
    exit(1);
}

$host = (string) ($dbConfig['host'] ?? '127.0.0.1');
$port = (int) ($dbConfig['port'] ?? 3306);
$dbname = (string) ($dbConfig['dbname'] ?? 'profile_app');
$username = (string) ($dbConfig['username'] ?? 'root');
$password = (string) ($dbConfig['password'] ?? '');
$charset = (string) ($dbConfig['charset'] ?? 'utf8mb4');

if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbname)) {
    fwrite(STDERR, "Invalid database name: {$dbname}\n");
    exit(1);
}

try {
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
    $pdo = new PDO($serverDsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $dbname
    ));
    $pdo->exec(sprintf('USE `%s`', $dbname));

    $sql = file_get_contents($schemaPath);
    if ($sql === false) {
        throw new RuntimeException('Failed to read schema.sql');
    }

    $pdo->exec($sql);
    echo "Database '{$dbname}' and schema initialized successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Database initialization failed: " . $e->getMessage() . "\n");
    exit(1);
}
