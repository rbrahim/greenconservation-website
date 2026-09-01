<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
gc_require_admin();
$pdo = gc_db();
$status = in_array($_GET['status'] ?? '', ['new', 'reviewing', 'closed'], true) ? (string) $_GET['status'] : '';
$type = in_array($_GET['type'] ?? '', ['research', 'contact'], true) ? (string) $_GET['type'] : '';
$query = trim((string) ($_GET['q'] ?? ''));
$trash = ($_GET['view'] ?? '') === 'trash';
$where = [$trash ? 'deleted_at IS NOT NULL' : 'deleted_at IS NULL'];
$params = [];
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($type !== '') { $where[] = 'type = ?'; $params[] = $type; }
if ($query !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR reference LIKE ?)';
    $like = '%' . $query . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql = 'SELECT id, reference, type, status, name, email, subject, mail_status, attachment_name, created_at, deleted_at FROM submissions WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 200';
$statement = $pdo->prepare($sql);
$statement->execute($params);
$submissions = $statement->fetchAll();
$stats = $pdo->query("SELECT COUNT(*) total, SUM(status='new') new_count, SUM(type='research') research_count, SUM(type='contact') contact_count FROM submissions WHERE deleted_at IS NULL")->fetch();
$notice = (string) ($_SESSION['cms_notice'] ?? '');
unset($_SESSION['cms_notice']);
cms_header($trash ? 'Trash' : 'Submissions', $trash ? 'trash' : ($status === 'new' ? 'new' : 'all'));
?>
<section class="page-heading"><div><p class="kicker"><?= $trash ? 'Recoverable records' : 'Overview' ?></p><h1><?= $trash ? 'Trash' : 'Submission inbox' ?></h1><p><?= $trash ? 'Deleted submissions remain here until restored.' : 'Research applications and contact messages in one place.' ?></p></div><div class="date-chip"><?= gc_escape(gmdate('j M Y')) ?></div></section>
<?php if ($notice): ?><div class="alert alert-success"><?= gc_escape($notice) ?></div><?php endif; ?>
<?php if (!$trash): ?><section class="stat-grid"><article><span>All submissions</span><strong><?= (int) ($stats['total'] ?? 0) ?></strong></article><article><span>New</span><strong><?= (int) ($stats['new_count'] ?? 0) ?></strong></article><article><span>Research</span><strong><?= (int) ($stats['research_count'] ?? 0) ?></strong></article><article><span>Contact</span><strong><?= (int) ($stats['contact_count'] ?? 0) ?></strong></article></section><?php endif; ?>
<section class="panel"><form class="filters" method="get"><?php if ($trash): ?><input type="hidden" name="view" value="trash"><?php endif; ?><label class="search"><span class="sr-only">Search</span><input type="search" name="q" value="<?= gc_escape($query) ?>" placeholder="Search name, email, subject or reference"></label><label><span class="sr-only">Type</span><select name="type"><option value="">All types</option><option value="research" <?= $type === 'research' ? 'selected' : '' ?>>Research</option><option value="contact" <?= $type === 'contact' ? 'selected' : '' ?>>Contact</option></select></label><label><span class="sr-only">Status</span><select name="status"><option value="">All statuses</option><option value="new" <?= $status === 'new' ? 'selected' : '' ?>>New</option><option value="reviewing" <?= $status === 'reviewing' ? 'selected' : '' ?>>Reviewing</option><option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Closed</option></select></label><button>Filter</button><?php if ($query || $type || $status): ?><a href="<?= $trash ? '/cms/?view=trash' : '/cms/' ?>">Clear</a><?php endif; ?></form>
<?php if (!$submissions): ?><div class="empty-state"><span>✓</span><h2><?= $trash ? 'Trash is empty' : 'No submissions found' ?></h2><p><?= $trash ? 'Soft-deleted submissions will appear here.' : 'New website submissions will appear here.' ?></p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Sender</th><th>Subject</th><th>Type</th><th>Status</th><th><?= $trash ? 'Deleted' : 'Received' ?></th><th></th></tr></thead><tbody><?php foreach ($submissions as $item): ?><tr><td><strong><?= gc_escape($item['name']) ?></strong><small><?= gc_escape($item['email']) ?></small></td><td><a class="subject-link" href="/cms/submission.php?id=<?= (int) $item['id'] ?>"><?= gc_escape($item['subject']) ?></a><small><?= gc_escape($item['reference']) ?><?= $item['attachment_name'] ? ' · Attachment' : '' ?><?= $item['mail_status'] === 'failed' ? ' · Email failed' : '' ?></small></td><td><span class="type-icon type-<?= gc_escape($item['type']) ?>"><?= $item['type'] === 'research' ? 'R' : 'C' ?></span><?= gc_escape(ucfirst($item['type'])) ?></td><td><?= cms_status_badge($item['status']) ?></td><td><time datetime="<?= gc_escape($trash ? $item['deleted_at'] : $item['created_at']) ?>"><?= gc_escape(date('j M Y', strtotime($trash ? $item['deleted_at'] : $item['created_at']))) ?><small><?= gc_escape(date('H:i', strtotime($trash ? $item['deleted_at'] : $item['created_at']))) ?></small></time></td><td><a class="row-arrow" href="/cms/submission.php?id=<?= (int) $item['id'] ?>" aria-label="View submission">→</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php cms_footer();
