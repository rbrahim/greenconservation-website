<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
gc_require_admin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = gc_db()->prepare('SELECT attachment_stored, attachment_name, attachment_mime, attachment_size FROM submissions WHERE id = ?');
$statement->execute([$id]);
$file = $statement->fetch();
if (!$file || !$file['attachment_stored']) { http_response_code(404); exit('Attachment not found.'); }
$path = dirname(__DIR__) . '/storage/uploads/' . basename($file['attachment_stored']);
if (!is_file($path)) { http_response_code(404); exit('Attachment not found.'); }
header('Content-Type: ' . $file['attachment_mime']);
header('Content-Length: ' . filesize($path));
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['attachment_name']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;
