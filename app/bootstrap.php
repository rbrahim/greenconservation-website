<?php
declare(strict_types=1);

final class GcRateLimitException extends RuntimeException {}

function gc_config(): array
{
    static $config;
    if (is_array($config)) {
        return $config;
    }
    $paths = [__DIR__ . '/config.local.json', __DIR__ . '/config.production.json'];
    foreach ($paths as $path) {
        if (!is_file($path)) {
            continue;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Application configuration is invalid.');
        }
        $config = $decoded;
        return $config;
    }
    throw new RuntimeException('Application configuration has not been installed.');
}

function gc_db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $database = gc_config()['database'] ?? [];
    $pdo = new PDO((string) ($database['dsn'] ?? ''), (string) ($database['user'] ?? ''), (string) ($database['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    gc_install_schema($pdo);
    return $pdo;
}

function gc_install_schema(PDO $pdo): void
{
    static $installed = false;
    if ($installed) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS submissions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(32) NOT NULL UNIQUE,
        type VARCHAR(24) NOT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'new',
        name VARCHAR(190) NOT NULL,
        email VARCHAR(254) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        payload LONGTEXT NOT NULL,
        attachment_stored VARCHAR(255) NULL,
        attachment_name VARCHAR(255) NULL,
        attachment_mime VARCHAR(120) NULL,
        attachment_size INT UNSIGNED NULL,
        mail_status VARCHAR(24) NOT NULL DEFAULT 'pending',
        mail_message_id VARCHAR(120) NULL,
        mail_error TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_submissions_created (created_at),
        INDEX idx_submissions_type_status (type, status),
        INDEX idx_submissions_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $deletedColumn = $pdo->query("SHOW COLUMNS FROM submissions LIKE 'deleted_at'")->fetchColumn();
    if (!$deletedColumn) {
        $pdo->exec('ALTER TABLE submissions ADD COLUMN deleted_at DATETIME NULL, ADD COLUMN deleted_by_user_id BIGINT UNSIGNED NULL, ADD INDEX idx_submissions_deleted (deleted_at)');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS cms_users (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(80) NOT NULL UNIQUE,
        display_name VARCHAR(120) NOT NULL,
        email VARCHAR(254) NULL,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(24) NOT NULL DEFAULT 'reviewer',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        last_login_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_cms_users_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $admin = gc_config()['admin'] ?? [];
    if (!empty($admin['username']) && !empty($admin['password_hash'])) {
        $seed = $pdo->prepare("INSERT INTO cms_users (username, display_name, password_hash, role) VALUES (?, ?, ?, 'admin') ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = 'admin', is_active = 1");
        $seed->execute([(string) $admin['username'], (string) $admin['username'], (string) $admin['password_hash']]);
    }
    $installed = true;
}

function gc_json(array $body, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function gc_reference(string $type): string
{
    return strtoupper(substr($type, 0, 3)) . '-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function gc_clean_post(array $source): array
{
    $result = [];
    foreach ($source as $key => $value) {
        if (!is_string($key) || !is_scalar($value)) {
            continue;
        }
        $result[$key] = trim((string) $value);
    }
    unset($result['website']);
    return $result;
}

function gc_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gc_start_admin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('gcf_cms');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/cms', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

function gc_enforce_public_rate_limit(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('gcf_forms');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
    $cutoff = time() - 900;
    $attempts = array_values(array_filter((array) ($_SESSION['submission_attempts'] ?? []), static fn($timestamp): bool => is_int($timestamp) && $timestamp >= $cutoff));
    if (count($attempts) >= 6) {
        throw new GcRateLimitException('Too many recent submissions. Please wait and try again.');
    }
    $attempts[] = time();
    $_SESSION['submission_attempts'] = $attempts;
}

function gc_admin_authenticated(): bool
{
    gc_start_admin_session();
    return ($_SESSION['admin_authenticated'] ?? false) === true && !empty($_SESSION['admin_user_id']);
}

function gc_require_admin(): void
{
    if (!gc_admin_authenticated()) {
        header('Location: /cms/login.php');
        exit;
    }
}

function gc_current_user_is_admin(): bool
{
    gc_start_admin_session();
    return ($_SESSION['admin_role'] ?? 'admin') === 'admin';
}

function gc_require_admin_role(): void
{
    gc_require_admin();
    if (!gc_current_user_is_admin()) {
        http_response_code(403);
        exit('You do not have permission to manage CMS users.');
    }
}

function gc_csrf_token(): string
{
    gc_start_admin_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return (string) $_SESSION['csrf'];
}

function gc_verify_csrf(): void
{
    gc_start_admin_session();
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}
