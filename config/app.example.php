<?php
/**
 * Application security & runtime configuration template.
 * Copy to config/app.php and configure values for your environment.
 */

return [
    // Set to 'production' on live hosting (InfinityFree) and 'local' on XAMPP
    'env' => getenv('APP_ENV') ?: 'production',

    // Used to hash visitor IPs for rate limiting without storing raw IP addresses.
    // Replace with a unique random 32+ character string in production.
    'app_key' => getenv('APP_KEY') ?: 'change-this-to-a-unique-random-secret-key',

    // Bcrypt/Argon2 password hash for /admin.php inbox access.
    // Generate locally with: php scripts/set-admin-password.php
    'admin_password_hash' => getenv('ADMIN_PASSWORD_HASH') ?: '',

    // Maximum contact submissions allowed per IP within the time window
    'rate_limit_max' => 5,
    'rate_limit_window_seconds' => 900, // 15 minutes
];
