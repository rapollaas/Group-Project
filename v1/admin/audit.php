<?php
require_once '../includes/functions.php';
require_role(['admin']);
$page_title = 'Audit history';
$before = max(0, (int)($_GET['before'] ?? 0));
$stmt = db()->prepare('SELECT * FROM admin_audit_log WHERE (? = 0 OR id < ?) ORDER BY id DESC LIMIT 51');
$stmt->execute([$before, $before]);
$events = $stmt->fetchAll();
$more = count($events) > 50;
if ($more) {
    array_pop($events);
}
include '../includes/header.php';
?>
<section class="dashboard-shell"><h1>Audit history</h1>
<a href="../dashboard.php">Back to dashboard</a>
<?php if (!$events): ?><p>No audit entries.</p><?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>Time</th><th>Administrator</th><th>Action</th><th>Record ID</th><th>Previous value</th><th>New value</th></tr></thead>
<tbody><?php foreach ($events as $event): ?>
<tr><td><?= e($event['occurred_at']) ?></td><td><?= e($event['actor_name']) ?> (#<?= (int)$event['actor_id'] ?>)</td>
<td><?= e($event['action']) ?></td><td><?= (int)$event['target_id'] ?></td>
<td><?= e($event['old_value']) ?></td><td><?= e($event['new_value'] ?? '—') ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if ($more): ?><a href="?before=<?= (int)$event['id'] ?>">Older entries</a><?php endif; ?>
<?php endif; ?></section>
<?php include '../includes/footer.php'; ?>
