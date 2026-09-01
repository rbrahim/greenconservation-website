<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    gc_json(['success' => false, 'message' => 'Method not allowed.'], 405);
}

try {
    $config = gc_config();
    $admin = $config['admin'] ?? [];
    $username = (string) ($_SERVER['HTTP_X_CMS_USERNAME'] ?? '');
    $password = (string) ($_SERVER['HTTP_X_CMS_PASSWORD'] ?? '');
    if (!hash_equals((string) ($admin['username'] ?? ''), $username) || !password_verify($password, (string) ($admin['password_hash'] ?? ''))) {
        usleep(350000);
        gc_json(['success' => false, 'message' => 'Unauthorized.'], 401);
    }

    $checks = [
        'php' => version_compare(PHP_VERSION, '8.1.0', '>='),
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'curl' => extension_loaded('curl'),
        'fileinfo' => extension_loaded('fileinfo'),
        'database' => false,
        'submissions_table' => false,
        'upload_storage' => false,
        'postmark' => false,
    ];
    $details = [];

    try {
        $pdo = gc_db();
        $checks['database'] = true;
        $table = $pdo->query("SHOW TABLES LIKE 'submissions'")->fetchColumn();
        $checks['submissions_table'] = $table === 'submissions';
        if ($checks['submissions_table']) {
            $details['submission_count'] = (int) $pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
        }
    } catch (Throwable $error) {
        $details['database_error'] = gc_health_error_code($error);
    }

    $uploadDirectory = dirname(__DIR__) . '/storage/uploads';
    $checks['upload_storage'] = is_dir($uploadDirectory) ? is_writable($uploadDirectory) : is_writable(dirname($uploadDirectory));

    if ($checks['curl'] && !empty($config['postmark']['token'])) {
        $curl = curl_init('https://api.postmarkapp.com/deliverystats');
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Postmark-Server-Token: ' . $config['postmark']['token']],
        ]);
        curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $checks['postmark'] = $status >= 200 && $status < 300;
        $details['postmark_http_status'] = $status;
    }

    $success = !in_array(false, $checks, true);
    gc_json(['success' => $success, 'checks' => $checks, 'details' => $details], $success ? 200 : 503);
} catch (Throwable $error) {
    error_log('Green Conservation health check error: ' . $error->getMessage());
    gc_json(['success' => false, 'message' => 'Health check failed.'], 503);
}

function gc_health_error_code(Throwable $error): string
{
    $message = strtolower($error->getMessage());
    if (str_contains($message, 'access denied')) return 'database_access_denied';
    if (str_contains($message, 'unknown database')) return 'database_not_found';
    if (str_contains($message, 'could not find driver')) return 'pdo_mysql_missing';
    if (str_contains($message, 'connection refused') || str_contains($message, 'getaddrinfo')) return 'database_unreachable';
    if (str_contains($message, 'create command denied')) return 'create_permission_denied';
    return 'database_error';
}
