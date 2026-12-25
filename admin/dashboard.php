<?php
/** Admin dashboard: report totals, staff workload and recent activity. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$counts = count_admin_reports();
[$reports] = find_admin_reports();
$recentReports = array_slice($reports, 0, 5);
$staffProgress = get_staff_progress();
$recentCompleted = get_recent_completed_tasks(6);

$cards = [
    ['Total Reports', $counts['Total'], 'document', ''],
    ['Pending', $counts['Pending'], 'clock', ' icon-tile-warm'],
    ['In Progress', $counts['In Progress'], 'edit', ''],
    ['Resolved', $counts['Resolved'], 'check', ''],
];

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . current_user()['first_name'];
$pageSubtitle = 'Oversee campus reports, staff assignments and task progress.';
$pageActions = '<a class="button" href="' . e(url('admin/reports.php')) . '">' . icon('document', 18) . 'Manage Reports</a>';
require APP_ROOT . '/includes/header.php';
?>
        <div class="stat-cards">
<?php foreach ($cards as [$cardLabel, $cardCount, $cardIcon, $cardClass]): ?>
            <div class="card stat-card">
                <span class="icon-tile<?= $cardClass ?>"><?= icon($cardIcon, 20) ?></span>
                <div>
                    <p><?= e($cardLabel) ?></p>
                    <strong><?= $cardCount ?></strong>
                </div>
            </div>
<?php endforeach; ?>
        </div>

        <div class="report-columns">
            <section class="card">
                <div class="card-heading">
                    <h2>Recent Reports</h2>
                    <a class="text-link" href="<?= e(url('admin/reports.php')) ?>">View all <?= icon('arrow', 16) ?></a>
                </div>
<?php if ($recentReports): ?>
<?php render_report_table($recentReports, true, 'admin/report-details.php'); ?>
<?php else: ?>
                <p class="empty-note">No reports have been submitted yet.</p>
<?php endif; ?>
            </section>

            <section class="card">
                <div class="card-heading">
                    <h2>Staff Progress</h2>
                    <a class="text-link" href="<?= e(url('admin/staff-progress.php')) ?>">View all <?= icon('arrow', 16) ?></a>
                </div>
<?php if ($staffProgress): ?>
                <table class="report-table">
                    <thead>
                        <tr><th scope="col">Staff member</th><th scope="col">Pending</th><th scope="col">In progress</th><th scope="col">Completed</th></tr>
                    </thead>
                    <tbody>
<?php foreach (array_slice($staffProgress, 0, 5) as $staff): ?>
                        <tr>
                            <td class="cell-title"><strong><?= e($staff['first_name'] . ' ' . $staff['last_name']) ?></strong><span><?= e($staff['username']) ?></span></td>
                            <td class="cell-status"><?= (int) $staff['pending_tasks'] ?></td>
                            <td class="cell-status"><?= (int) $staff['progress_tasks'] ?></td>
                            <td class="cell-status"><?= (int) $staff['completed_tasks'] ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
<?php else: ?>
                <p class="empty-note">No staff accounts yet.</p>
<?php endif; ?>
            </section>
        </div>

        <section class="card">
            <div class="card-heading">
                <h2>Recently Completed Tasks</h2>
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
