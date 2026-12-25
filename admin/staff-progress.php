<?php
/** Admin view of staff workload and completed task progress. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$staffProgress = get_staff_progress();
$recentCompleted = get_recent_completed_tasks(10);

$pageTitle = 'Staff Progress';
$pageSubtitle = 'See how many tasks each staff member has pending, in progress and completed.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <div class="card-heading">
                <h2>Staff workload</h2>
                <p class="result-count"><?= count($staffProgress) ?> <?= count($staffProgress) === 1 ? 'staff member' : 'staff members' ?></p>
            </div>
<?php if ($staffProgress): ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Staff member</th>
                        <th scope="col">Total</th>
                        <th scope="col">Pending</th>
                        <th scope="col">In progress</th>
                        <th scope="col">Completed</th>
                        <th scope="col">Last activity</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($staffProgress as $staff): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($staff['first_name'] . ' ' . $staff['last_name']) ?></strong><span><?= e($staff['username']) ?> · <?= e($staff['email']) ?></span></td>
                        <td class="cell-status"><?= (int) $staff['total_tasks'] ?></td>
                        <td class="cell-status"><?= (int) $staff['pending_tasks'] ?></td>
                        <td class="cell-status"><?= (int) $staff['progress_tasks'] ?></td>
                        <td class="cell-status"><?= (int) $staff['completed_tasks'] ?></td>
                        <td class="cell-date"><?= $staff['last_activity'] ? e(format_date($staff['last_activity'])) : 'No activity' ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
<?php else: ?>
            <p class="empty-note">No staff accounts yet.</p>
<?php endif; ?>
        </section>

        <section class="card">
            <div class="card-heading">
                <h2>Recently completed tasks</h2>
            </div>
<?php if ($recentCompleted): ?>
            <ul class="notification-list">
<?php foreach ($recentCompleted as $task): ?>
                <li>
                    <span class="icon-tile"><?= icon('check', 20) ?></span>
                    <p><strong><?= e(report_number($task['report_id']) . ' · ' . $task['title']) ?></strong><?= e($task['staff_name'] . ' completed this for ' . $task['student_name'] . ' · ' . $task['category_name']) ?></p>
                    <span class="status status-resolved"><?= e(format_date($task['completed_at'])) ?></span>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty-note">No tasks have been completed yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
