<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/app/mailer.php';
gc_require_admin();
$pdo = gc_db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Submission not found.'); }
$statement = $pdo->prepare('SELECT * FROM submissions WHERE id = ?');
$statement->execute([$id]);
$submission = $statement->fetch();
if (!$submission) { http_response_code(404); exit('Submission not found.'); }
$notice = (string) ($_SESSION['cms_notice'] ?? '');
unset($_SESSION['cms_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    gc_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'status' && in_array($_POST['status'] ?? '', ['new', 'reviewing', 'closed'], true)) {
        $update = $pdo->prepare('UPDATE submissions SET status = ? WHERE id = ?');
        $update->execute([$_POST['status'], $id]);
        $submission['status'] = $_POST['status'];
        $_SESSION['cms_notice'] = 'Status updated.';
    } elseif ($action === 'resend') {
        $mail = gc_send_submission_email($submission);
        $update = $pdo->prepare('UPDATE submissions SET mail_status = ?, mail_message_id = ?, mail_error = ? WHERE id = ?');
        $update->execute([$mail['ok'] ? 'sent' : 'failed', $mail['message_id'] ?? null, $mail['error'] ?? null, $id]);
        $submission['mail_status'] = $mail['ok'] ? 'sent' : 'failed';
        $submission['mail_error'] = $mail['error'] ?? null;
        $_SESSION['cms_notice'] = $mail['ok'] ? 'Email sent through Postmark.' : 'Postmark could not send the email.';
    }
    header('Location: /cms/submission.php?id=' . $id);
    exit;
}
$payload = json_decode($submission['payload'], true) ?: [];
$labels = gc_field_labels();
cms_header('Submission ' . $submission['reference']);
?><a class="back" href="/cms/">← Back to submissions</a><?php if ($notice): ?><div class="alert alert-success"><?= gc_escape($notice) ?></div><?php endif; ?><section class="detail-heading"><div><div class="detail-meta"><span class="type-icon type-<?= gc_escape($submission['type']) ?>"><?= $submission['type'] === 'research' ? 'R' : 'C' ?></span><span><?= gc_escape(ucfirst($submission['type'])) ?></span><span>·</span><span><?= gc_escape($submission['reference']) ?></span></div><h1><?= gc_escape($submission['subject']) ?></h1><p>Submitted by <strong><?= gc_escape($submission['name']) ?></strong> on <?= gc_escape(date('j F Y \a\t H:i', strtotime($submission['created_at']))) ?></p></div><?= cms_status_badge($submission['status']) ?></section>
<div class="detail-grid"><section class="panel detail-card"><div class="panel-title"><h2>Submitted information</h2></div><dl class="data-list"><?php foreach ($payload as $key => $value): if ($key === 'formType' || !is_scalar($value)) continue; ?><div><dt><?= gc_escape($labels[$key] ?? ucwords((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $key))) ?></dt><dd><?= nl2br(gc_escape((string) $value)) ?></dd></div><?php endforeach; ?></dl></section><aside class="detail-side"><section class="panel side-card"><h2>Contact</h2><a href="mailto:<?= gc_escape($submission['email']) ?>"><?= gc_escape($submission['email']) ?></a><?php if (!empty($payload['telephone'])): ?><a href="tel:<?= gc_escape($payload['telephone']) ?>"><?= gc_escape($payload['telephone']) ?></a><?php endif; ?></section><?php if ($submission['attachment_name']): ?><section class="panel side-card"><h2>Attachment</h2><div class="file-card"><span>↓</span><div><strong><?= gc_escape($submission['attachment_name']) ?></strong><small><?= number_format(((int) $submission['attachment_size']) / 1048576, 2) ?> MB</small></div></div><a class="cms-button secondary" href="/cms/download.php?id=<?= (int) $submission['id'] ?>">Download securely</a></section><?php endif; ?><section class="panel side-card"><h2>Workflow</h2><form method="post"><input type="hidden" name="csrf" value="<?= gc_escape(gc_csrf_token()) ?>"><input type="hidden" name="action" value="status"><label>Status<select name="status"><option value="new" <?= $submission['status'] === 'new' ? 'selected' : '' ?>>New</option><option value="reviewing" <?= $submission['status'] === 'reviewing' ? 'selected' : '' ?>>Reviewing</option><option value="closed" <?= $submission['status'] === 'closed' ? 'selected' : '' ?>>Closed</option></select></label><button class="cms-button">Update status</button></form></section><section class="panel side-card"><h2>Email delivery</h2><p><?= $submission['mail_status'] === 'sent' ? '<span class="delivery-ok">● Sent through Postmark</span>' : '<span class="delivery-failed">● Delivery failed</span>' ?></p><?php if ($submission['mail_error']): ?><small><?= gc_escape($submission['mail_error']) ?></small><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= gc_escape(gc_csrf_token()) ?>"><input type="hidden" name="action" value="resend"><button class="cms-button secondary">Send again</button></form></section></aside></div>
<?php cms_footer();
