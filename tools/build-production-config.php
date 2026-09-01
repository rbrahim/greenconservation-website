<?php
declare(strict_types=1);

$required = ['DB_DSN', 'DB_USER', 'DB_PASSWORD', 'POSTMARK_SERVER_TOKEN', 'POSTMARK_FROM_EMAIL', 'FORM_NOTIFICATION_EMAIL', 'CMS_USERNAME', 'CMS_PASSWORD'];
$missing = array_values(array_filter($required, static fn(string $name): bool => trim((string) getenv($name)) === ''));
if ($missing) {
    fwrite(STDERR, 'Missing production configuration: ' . implode(', ', $missing) . PHP_EOL);
    exit(1);
}
$config = [
    'database' => ['dsn' => getenv('DB_DSN'), 'user' => getenv('DB_USER'), 'password' => getenv('DB_PASSWORD')],
    'postmark' => ['token' => getenv('POSTMARK_SERVER_TOKEN'), 'from' => getenv('POSTMARK_FROM_EMAIL'), 'to' => getenv('FORM_NOTIFICATION_EMAIL')],
    'admin' => ['username' => getenv('CMS_USERNAME'), 'password_hash' => password_hash((string) getenv('CMS_PASSWORD'), PASSWORD_DEFAULT)],
    'app' => ['base_url' => 'https://greenconservation.net'],
];
$json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
if (file_put_contents(dirname(__DIR__) . '/app/config.production.json', $json . PHP_EOL) === false) {
    fwrite(STDERR, 'Could not create production configuration.' . PHP_EOL);
    exit(1);
}
