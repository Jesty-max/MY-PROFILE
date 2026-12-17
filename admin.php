<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';

send_security_headers();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$profile = require __DIR__ . '/config/profile.php';
start_secure_session();

$adminHash = (string) ($appConfig['admin_password_hash'] ?? '');
$isConfigured = $adminHash !== '';
$isAuthenticated = !empty($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true;

$flashError = '';
$flashSuccess = '';

// Handle POST actions (login, logout, message status updates, delete)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        $flashError = 'Security verification failed. Please try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'logout') {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            header('Location: admin.php');
            exit;
        }

        if ($action === 'login' && $isConfigured) {
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0);
            $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);

            if ($lockedUntil > time()) {
                $remaining = $lockedUntil - time();
                $flashError = "Too many failed login attempts. Try again in {$remaining} seconds.";
            } else {
                $password = (string) ($_POST['password'] ?? '');
                if ($password !== '' && password_verify($password, $adminHash)) {
                    session_regenerate_id(true);
                    $_SESSION['admin_authenticated'] = true;
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['login_locked_until'] = 0;
                    rotate_csrf_token();
                    header('Location: admin.php');
                    exit;
                }

                $attempts++;
                $_SESSION['login_attempts'] = $attempts;
                if ($attempts >= 5) {
                    $_SESSION['login_locked_until'] = time() + 300;
                    $_SESSION['login_attempts'] = 0;
                    $flashError = 'Too many failed login attempts. Locked for 5 minutes.';
                } else {
                    $flashError = 'Invalid password.';
                }
            }
        } elseif ($isAuthenticated && in_array($action, ['mark_read', 'mark_unread', 'archive', 'delete'], true)) {
            $messageId = (int) ($_POST['message_id'] ?? 0);
            if ($messageId > 0) {
                try {
                    $pdo = get_pdo($dbConfig);
                    if ($action === 'delete') {
                        $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
                        $stmt->execute([':id' => $messageId]);
                        $flashSuccess = 'Message deleted.';
                    } else {
                        $statusMap = [
                            'mark_read' => 'read',
                            'mark_unread' => 'unread',
                            'archive' => 'archived',
                        ];
                        $stmt = $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
                        $stmt->execute([
                            ':status' => $statusMap[$action],
                            ':id' => $messageId,
                        ]);
                        $flashSuccess = 'Message status updated.';
                    }
                    rotate_csrf_token();
                } catch (Throwable $e) {
                    app_log('error', 'Admin action failed', ['exception' => $e->getMessage()]);
                    $flashError = 'Database action failed. Check storage/app.log for details.';
                }
            }
        }
    }
}

$csrfToken = get_csrf_token();

$allowedFilters = ['all', 'unread', 'read', 'archived'];
$filter = (string) ($_GET['status'] ?? 'all');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$counts = ['all' => 0, 'unread' => 0, 'read' => 0, 'archived' => 0];
$messages = [];
$totalPages = 1;
$dbError = '';

if ($isConfigured && $isAuthenticated) {
    try {
        $pdo = get_pdo($dbConfig);

        $countStmt = $pdo->query('SELECT status, COUNT(*) AS cnt FROM contact_messages GROUP BY status');
        foreach ($countStmt->fetchAll() as $row) {
            $st = (string) $row['status'];
            $cnt = (int) $row['cnt'];
            if (isset($counts[$st])) {
                $counts[$st] = $cnt;
            }
            $counts['all'] += $cnt;
        }

        $totalFiltered = $counts[$filter] ?? 0;
        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        if ($filter === 'all') {
            $listStmt = $pdo->prepare(
                'SELECT id, reference_code, name, email, subject, message, status, created_at
                 FROM contact_messages
                 ORDER BY created_at DESC, id DESC
                 LIMIT :limit OFFSET :offset'
            );
        } else {
            $listStmt = $pdo->prepare(
                'SELECT id, reference_code, name, email, subject, message, status, created_at
                 FROM contact_messages
                 WHERE status = :status
                 ORDER BY created_at DESC, id DESC
                 LIMIT :limit OFFSET :offset'
            );
            $listStmt->bindValue(':status', $filter, PDO::PARAM_STR);
        }

        $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();
        $messages = $listStmt->fetchAll();
    } catch (Throwable $e) {
        app_log('error', 'Admin inbox query failed', ['exception' => $e->getMessage()]);
        $dbError = 'Could not connect to MySQL. Ensure the database is initialized and config/database.php is configured.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Inbox — <?= escape_html($profile['identity']['short_name']) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('profile-theme');
                if (savedTheme === 'light' || savedTheme === 'dark') {
                    document.documentElement.setAttribute('data-theme', savedTheme);
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>
    <header class="site-header">
        <div class="container nav-inner">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true"><?= escape_html($profile['identity']['initials']) ?></span>
                <span class="brand-text">Inbox Admin</span>
            </a>

            <div class="nav-actions">
                <a href="index.php" class="btn btn-secondary btn-sm">View Profile</a>
                <?php if ($isAuthenticated): ?>
                    <form method="post" action="admin.php" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="btn btn-secondary btn-sm">Log Out</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="section">
        <div class="container">
            <?php if (!$isConfigured): ?>
                <div class="admin-auth-card">
                    <span class="eyebrow">Setup Required</span>
                    <h1>Admin Inbox Locked</h1>
                    <p class="admin-muted">
                        To protect your inbox in production, set <code>admin_password_hash</code> in <code>config/app.php</code> before logging in.
                    </p>
                    <p class="admin-muted">
                        Run this command locally in XAMPP to configure your password hash:
                    </p>
                    <pre class="code-snippet">php scripts/set-admin-password.php</pre>
                </div>
            <?php elseif (!$isAuthenticated): ?>
                <div class="admin-auth-card">
                    <span class="eyebrow">Protected Area</span>
                    <h1>Sign in to Inbox</h1>
                    <p class="admin-muted">Enter your admin password to manage contact messages stored in MySQL.</p>

                    <?php if ($flashError !== ''): ?>
                        <div class="form-alert is-error" role="alert"><?= escape_html($flashError) ?></div>
                    <?php endif; ?>

                    <form method="post" action="admin.php">
                        <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group">
                            <label for="password">Admin Password</label>
                            <input type="password" id="password" name="password" required autofocus autocomplete="current-password">
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Sign In</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="section-header section-header-row">
                    <div>
                        <span class="eyebrow">MySQL Messages</span>
                        <h1>Contact Inbox</h1>
                    </div>

                    <div class="filter-pills">
                        <?php foreach ($allowedFilters as $key): ?>
                            <a
                                href="admin.php?status=<?= escape_html($key) ?>"
                                class="filter-btn <?= $filter === $key ? 'is-active' : '' ?>"
                            >
                                <?= ucfirst($key) ?> (<?= (int) ($counts[$key] ?? 0) ?>)
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($flashSuccess !== ''): ?>
                    <div class="form-alert is-success" role="status"><?= escape_html($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if ($flashError !== ''): ?>
                    <div class="form-alert is-error" role="alert"><?= escape_html($flashError) ?></div>
                <?php endif; ?>
                <?php if ($dbError !== ''): ?>
                    <div class="form-alert is-error" role="alert"><?= escape_html($dbError) ?></div>
                <?php endif; ?>

                <?php if (empty($messages) && $dbError === ''): ?>
                    <div class="pillar-card">
                        <h3>No messages in this view</h3>
                        <p>When visitors submit the contact form on your profile, their inquiries will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-messages-list">
                        <?php foreach ($messages as $msg): ?>
                            <article class="admin-message-card status-<?= escape_html((string) $msg['status']) ?>">
                                <div class="admin-message-top">
                                    <div>
                                        <div class="admin-message-meta">
                                            <span class="status-badge badge-<?= escape_html((string) $msg['status']) ?>">
                                                <?= escape_html(ucfirst((string) $msg['status'])) ?>
                                            </span>
                                            <span class="ref-code">#<?= escape_html((string) $msg['reference_code']) ?></span>
                                            <time datetime="<?= escape_html((string) $msg['created_at']) ?>">
                                                <?= escape_html((string) $msg['created_at']) ?> UTC
                                            </time>
                                        </div>
                                        <h3><?= escape_html((string) $msg['subject']) ?></h3>
                                        <p class="sender-line">
                                            From <strong><?= escape_html((string) $msg['name']) ?></strong>
                                            &lt;<a href="mailto:<?= escape_html((string) $msg['email']) ?>"><?= escape_html((string) $msg['email']) ?></a>&gt;
                                        </p>
                                    </div>

                                    <div class="admin-actions">
                                        <a
                                            class="btn btn-secondary btn-sm"
                                            href="mailto:<?= escape_html((string) $msg['email']) ?>?subject=Re:%20<?= rawurlencode((string) $msg['subject']) ?>"
                                        >
                                            Reply
                                        </a>

                                        <form method="post" action="admin.php?status=<?= escape_html($filter) ?>&amp;page=<?= $page ?>" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                                            <input type="hidden" name="message_id" value="<?= (int) $msg['id'] ?>">
                                            <?php if ($msg['status'] === 'unread'): ?>
                                                <button type="submit" name="action" value="mark_read" class="btn btn-secondary btn-sm">Mark Read</button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="mark_unread" class="btn btn-secondary btn-sm">Mark Unread</button>
                                            <?php endif; ?>
                                            <?php if ($msg['status'] !== 'archived'): ?>
                                                <button type="submit" name="action" value="archive" class="btn btn-secondary btn-sm">Archive</button>
                                            <?php endif; ?>
                                            <button
                                                type="submit"
                                                name="action"
                                                value="delete"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Delete this message permanently?');"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="admin-message-body">
                                    <?= nl2br(escape_html((string) $msg['message'])) ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination" aria-label="Inbox pages">
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a
                                    href="admin.php?status=<?= escape_html($filter) ?>&amp;page=<?= $p ?>"
                                    class="filter-btn <?= $p === $page ? 'is-active' : '' ?>"
                                >
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
