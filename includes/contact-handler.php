<?php
declare(strict_types=1);

/**
 * Handles contact form validation, rate limiting, and MySQL persistence.
 */

function handle_contact_submission(array $dbConfig, array $appConfig, ?PDO $injectedPdo = null): array
{
    $result = [
        'submitted' => false,
        'success' => false,
        'message' => '',
        'errors' => [],
        'old' => [
            'name' => '',
            'email' => '',
            'subject' => '',
            'message' => '',
        ],
    ];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $result;
    }

    start_secure_session();
    $result['submitted'] = true;

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        $result['errors']['form'] = 'Security verification failed. Please refresh the page and try again.';
        return $result;
    }

    // Simple honeypot field for bot filtering
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        $result['success'] = true;
        $result['message'] = 'Thank you for your message.';
        return $result;
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $body = trim((string) ($_POST['message'] ?? ''));

    $result['old'] = [
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $body,
    ];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $result['errors']['name'] = 'Please enter your name (2–100 characters).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) {
        $result['errors']['email'] = 'Please provide a valid email address.';
    }

    if (mb_strlen($subject) < 3 || mb_strlen($subject) > 140) {
        $result['errors']['subject'] = 'Please add a short subject (3–140 characters).';
    }

    if (mb_strlen($body) < 10 || mb_strlen($body) > 3000) {
        $result['errors']['message'] = 'Please write a message between 10 and 3000 characters.';
    }

    if (!empty($result['errors'])) {
        $result['message'] = 'Please fix the highlighted fields before sending.';
        return $result;
    }

    try {
        $pdo = $injectedPdo ?? get_pdo($dbConfig);

        $appKey = (string) ($appConfig['app_key'] ?? 'default-key');
        $ipHash = get_client_ip_hash($appKey);
        $rateMax = (int) ($appConfig['rate_limit_max'] ?? 5);
        $rateWindow = (int) ($appConfig['rate_limit_window_seconds'] ?? 900);

        if ($ipHash !== null && $rateMax > 0 && $rateWindow > 0) {
            $cutoff = gmdate('Y-m-d H:i:s', time() - $rateWindow);
            $rateStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM contact_messages WHERE ip_hash = :ip_hash AND created_at >= :cutoff'
            );
            $rateStmt->execute([
                ':ip_hash' => $ipHash,
                ':cutoff' => $cutoff,
            ]);
            if ((int) $rateStmt->fetchColumn() >= $rateMax) {
                $result['errors']['form'] = 'Too many messages sent recently. Please wait a few minutes and try again.';
                return $result;
            }
        }

        $referenceCode = strtoupper(bin2hex(random_bytes(8)));
        $userAgent = mb_substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);

        $insertStmt = $pdo->prepare(
            'INSERT INTO contact_messages
                (reference_code, name, email, subject, message, status, ip_hash, user_agent, created_at)
             VALUES
                (:reference_code, :name, :email, :subject, :message, :status, :ip_hash, :user_agent, :created_at)'
        );

        $insertStmt->execute([
            ':reference_code' => $referenceCode,
            ':name' => $name,
            ':email' => $email,
            ':subject' => $subject,
            ':message' => $body,
            ':status' => 'unread',
            ':ip_hash' => $ipHash,
            ':user_agent' => $userAgent !== '' ? $userAgent : null,
            ':created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        app_log('error', 'Contact form MySQL persistence failed', [
            'exception' => $e->getMessage(),
        ]);
        $result['errors']['form'] = 'Unable to save your message right now. Please try again shortly.';
        return $result;
    }

    rotate_csrf_token();

    $result['success'] = true;
    $result['message'] = 'Thanks, ' . $name . '! Your message has been received (Ref: ' . $referenceCode . ').';
    $result['old'] = [
        'name' => '',
        'email' => '',
        'subject' => '',
        'message' => '',
    ];

    return $result;
}
