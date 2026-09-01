<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
gc_start_admin_session();
if (gc_admin_authenticated()) {
    header('Location: /cms/');
    exit;
}
$error = '';
$setupError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = gc_db()->prepare('SELECT id, username, display_name, password_hash, role FROM cms_users WHERE username = ? AND is_active = 1 LIMIT 1');
        $statement->execute([$username]);
        $admin = $statement->fetch();
        if ($admin && password_verify($password, (string) $admin['password_hash'])) {
            gc_db()->prepare('UPDATE cms_users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$admin['id']]);
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['admin_user_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = (string) $admin['username'];
            $_SESSION['admin_display_name'] = (string) $admin['display_name'];
            $_SESSION['admin_role'] = (string) $admin['role'];
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
            header('Location: /cms/');
            exit;
        }
        usleep(350000);
        $error = 'The username or password is incorrect.';
    } catch (Throwable $exception) {
        $setupError = 'The CMS configuration has not been installed yet.';
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Sign in | GCF CMS</title><link rel="stylesheet" href="/cms/assets/cms.css"></head><body class="login-page"><main class="login-card"><img src="/assets/images/logo-banner-transparent.png" alt="Green Conservation Foundation"><p class="kicker">Submission CMS</p><h1>Welcome back</h1><p class="login-intro">Sign in to review research requests and contact messages.</p><?php if ($error): ?><div class="alert alert-error"><?= gc_escape($error) ?></div><?php endif; ?><?php if ($setupError): ?><div class="alert alert-warning"><?= gc_escape($setupError) ?></div><?php endif; ?><form method="post"><label>Username<input name="username" autocomplete="username" required autofocus></label><label>Password<input name="password" type="password" autocomplete="current-password" required></label><button type="submit">Sign in</button></form><a class="back-link" href="/">← Return to website</a></main></body></html>
