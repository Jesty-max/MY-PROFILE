<?php
declare(strict_types=1);

/**
 * CLI-only helper to set the admin inbox password hash in config/app.php.
 * Usage:
 *   php scripts/set-admin-password.php
 *   php scripts/set-admin-password.php --password="YourStrongPassword"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

$password = '';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--password=')) {
        $password = substr($arg, 11);
    }
}

if ($password === '') {
    echo "Enter new admin password (minimum 10 characters): ";
    $line = fgets(STDIN);
    $password = $line !== false ? rtrim($line, "\r\n") : '';
}

if (mb_strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters long.\n");
    exit(1);
}

$appConfigPath = dirname(__DIR__) . '/config/app.php';
if (!is_file($appConfigPath)) {
    fwrite(STDERR, "Missing config/app.php. Copy config/app.example.php first.\n");
    exit(1);
}

$config = require $appConfigPath;
$config['admin_password_hash'] = password_hash($password, PASSWORD_DEFAULT);

$export = "<?php\n/**\n * Active application security & runtime configuration.\n */\n\nreturn "
    . var_export($config, true)
    . ";\n";

if (file_put_contents($appConfigPath, $export, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write config/app.php.\n");
    exit(1);
}

echo "Updated admin_password_hash in config/app.php successfully.\n";
