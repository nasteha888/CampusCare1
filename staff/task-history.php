<?php
/** Every report ever assigned to the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

[$history, $historyCount, $page] = find_staff_task_history(current_user()['user_id']);

$pageTitle = 'Task History';
$pageSubtitle = 'All reports assigned to you, including tasks that were later reassigned.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <p class="result-count" role="status"><?= $historyCount ?> <?= $historyCount === 1 ? 'task' : 'tasks' ?></p>
<?php if ($history): ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Report title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Task status</th>
                        <th scope="col">Assigned</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($history as $task): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($task['title']) ?></strong><span><?= e(report_number($task['report_id'])) ?><?= $task['is_active'] ? '' : ' · Reassigned' ?></span></td>
                        <td class="cell-category"><?= e($task['category_name']) ?></td>
                        <td class="cell-status"><?= task_status_label($task['task_status']) ?><span class="cell-sub">Report: <?= status_label($task['report_status']) ?></span><?php if ($task['completed_at']): ?><span class="cell-sub">Completed <?= e(format_date($task['completed_at'])) ?></span><?php endif; ?></td>
                        <td class="cell-date"><?= e(format_date($task['assigned_at'])) ?></td>
                        <td class="cell-action"><?php if ($task['is_active']): ?><a class="text-link" href="<?= e(url('staff/report-details.php?id=' . $task['report_id'])) ?>">View Details <?= icon('next', 15) ?></a><?php else: ?><span class="cell-sub">No longer assigned</span><?php endif; ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
<?php render_pagination('staff/task-history.php', $page, $historyCount); ?>
<?php else: ?>
            <p class="empty-note">You have no task history yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
