<?php
/** Notifications of the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');

$staffId = current_user()['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('staff/notifications.php');
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$staffId]);
    redirect('staff/notifications.php');
}

$stmt = $conn->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(is_read = 0), 0) AS unread FROM notifications WHERE user_id = ?');
$stmt->execute([$staffId]);
$totals = $stmt->fetch();
$page = current_page($totals['total']);

$stmt = $conn->prepare(
    'SELECT message, is_read, created_at FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC, notification_id DESC
     LIMIT ' . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
);
$stmt->execute([$staffId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
$pageSubtitle = 'Stay informed when reports are assigned to you.';
if ($totals['unread'] > 0) {
    $pageActions = '<form method="post">' . csrf_field() . '<button type="submit" class="button button-light">Mark All as Read</button></form>';
}
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
<?php if ($notifications): ?>
            <ul class="notification-list">
<?php foreach ($notifications as $notification): ?>
                <li>
                    <span class="icon-tile"><?= icon('bell', 20) ?></span>
                    <p><strong><?= e($notification['message']) ?></strong><?= e(format_date($notification['created_at'])) ?></p>
                    <?php if (!$notification['is_read']): ?><span class="status status-new">New</span><?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php render_pagination('staff/notifications.php', $page, $totals['total']); ?>
<?php else: ?>
            <p class="empty-note">You have no notifications yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
