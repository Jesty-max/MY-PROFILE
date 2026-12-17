<?php
declare(strict_types=1);

/**
 * Provides a shared, hardened PDO MySQL connection.
 */

function get_pdo(array $dbConfig): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = (string) ($dbConfig['host'] ?? '127.0.0.1');
    $port = (int) ($dbConfig['port'] ?? 3306);
    $dbname = (string) ($dbConfig['dbname'] ?? '');
    $username = (string) ($dbConfig['username'] ?? '');
    $password = (string) ($dbConfig['password'] ?? '');
    $charset = (string) ($dbConfig['charset'] ?? 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $host,
        $port,
        $dbname,
        $charset
    );

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
