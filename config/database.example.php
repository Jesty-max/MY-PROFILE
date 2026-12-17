<?php
/**
 * Database configuration template.
 * Copy to config/database.php and update with your environment credentials.
 *
 * XAMPP (Local):
 *   host     => '127.0.0.1'
 *   port     => 3306
 *   dbname   => 'profile_app'
 *   username => 'root'
 *   password => ''
 *
 * InfinityFree (Production):
 *   host     => 'sqlXXX.infinityfree.com' (from Control Panel -> MySQL Databases)
 *   port     => 3306
 *   dbname   => 'if0_XXXXXXXX_profile'
 *   username => 'if0_XXXXXXXX'
 *   password => 'your_hosting_password'
 */

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'dbname' => getenv('DB_NAME') ?: 'profile_app',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];
