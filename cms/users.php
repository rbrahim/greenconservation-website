<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
gc_require_admin_role();
$pdo = gc_db();
$notice = (string) ($_SESSION['cms_user_notice'] ?? '');
$error = (string) ($_SESSION['cms_user_error'] ?? '');
unset($_SESSION['cms_user_notice'], $_SESSION['cms_user_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    gc_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $displayName = trim((string) ($_POST['display_name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'reviewer');
            if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
                throw new InvalidArgumentException('Username must be 3–80 characters and use only letters, numbers, dots, hyphens or underscores.');
            }
            if ($displayName === '' || strlen($displayName) > 120) {
                throw new InvalidArgumentException('Enter a display name of no more than 120 characters.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter a valid email address or leave it empty.');
            }
            if (strlen($password) < 12) {
                throw new InvalidArgumentException('Password must be at least 12 characters.');
            }
            if (!in_array($role, ['admin', 'reviewer'], true)) {
                throw new InvalidArgumentException('Select a valid role.');
            }
            $insert = $pdo->prepare('INSERT INTO cms_users (username, display_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$username, $displayName, $email ?: null, password_hash($password, PASSWORD_DEFAULT), $role]);
            $_SESSION['cms_user_notice'] = 'User account created.';
        } elseif ($action === 'toggle') {
            $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
            if (!$userId || $userId === (int) ($_SESSION['admin_user_id'] ?? 0)) {
                throw new InvalidArgumentException('You cannot deactivate your own account.');
            }
            $lookup = $pdo->prepare('SELECT role, is_active FROM cms_users WHERE id = ?');
            $lookup->execute([$userId]);
            $target = $lookup->fetch();
            if (!$target) {
                throw new InvalidArgumentException('User account not found.');
            }
            if ($target['role'] === 'admin' && (int) $target['is_active'] === 1) {
                $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM cms_users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                if ($activeAdmins <= 1) {
                    throw new InvalidArgumentException('At least one active administrator is required.');
                }
            }
            $pdo->prepare('UPDATE cms_users SET is_active = ? WHERE id = ?')->execute([(int) $target['is_active'] === 1 ? 0 : 1, $userId]);
            $_SESSION['cms_user_notice'] = (int) $target['is_active'] === 1 ? 'User account deactivated.' : 'User account activated.';
        }
    } catch (PDOException $exception) {
        $_SESSION['cms_user_error'] = $exception->getCode() === '23000' ? 'That username already exists.' : 'The user account could not be saved.';
    } catch (InvalidArgumentException $exception) {
        $_SESSION['cms_user_error'] = $exception->getMessage();
    }
    header('Location: /cms/users.php');
    exit;
}

$users = $pdo->query('SELECT id, username, display_name, email, role, is_active, last_login_at, created_at FROM cms_users ORDER BY is_active DESC, display_name ASC')->fetchAll();
cms_header('Users', 'users');
?><section class="page-heading"><div><p class="kicker">Administration</p><h1>CMS users</h1><p>Create accounts and control who can access submissions.</p></div></section><?php if ($notice): ?><div class="alert alert-success"><?= gc_escape($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-error"><?= gc_escape($error) ?></div><?php endif; ?><div class="user-layout"><section class="panel user-list"><div class="panel-title"><h2>People with access</h2></div><?php foreach ($users as $user): ?><article><div class="user-avatar"><?= gc_escape(strtoupper(substr($user['display_name'], 0, 1))) ?></div><div class="user-identity"><strong><?= gc_escape($user['display_name']) ?></strong><span>@<?= gc_escape($user['username']) ?><?= $user['email'] ? ' · ' . gc_escape($user['email']) : '' ?></span><small><?= $user['last_login_at'] ? 'Last login ' . gc_escape(date('j M Y, H:i', strtotime($user['last_login_at']))) : 'Has not signed in yet' ?></small></div><div class="user-access"><span class="badge <?= $user['role'] === 'admin' ? 'badge-reviewing' : 'badge-closed' ?>"><?= gc_escape(ucfirst($user['role'])) ?></span><span class="user-state <?= $user['is_active'] ? 'active' : '' ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></div><?php if ((int) $user['id'] !== (int) ($_SESSION['admin_user_id'] ?? 0)): ?><form method="post"><input type="hidden" name="csrf" value="<?= gc_escape(gc_csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"><button class="text-button" type="submit"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php else: ?><span class="current-user">You</span><?php endif; ?></article><?php endforeach; ?></section><aside class="panel create-user"><p class="kicker">New account</p><h2>Add a CMS user</h2><form method="post"><input type="hidden" name="csrf" value="<?= gc_escape(gc_csrf_token()) ?>"><input type="hidden" name="action" value="create"><label>Display name<input name="display_name" maxlength="120" required autocomplete="name"></label><label>Username<input name="username" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" required autocomplete="off"><small>Letters, numbers, dots, hyphens or underscores.</small></label><label>Email address <small>Optional</small><input name="email" type="email" maxlength="254" autocomplete="email"></label><label>Role<select name="role"><option value="reviewer">Reviewer — manage submissions</option><option value="admin">Administrator — full access</option></select></label><label>Temporary password<input name="password" type="password" minlength="12" required autocomplete="new-password"><small>At least 12 characters. Share it securely.</small></label><button class="cms-button" type="submit">Create user</button></form></aside></div><?php cms_footer();
