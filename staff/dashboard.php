<?php
/** Staff dashboard: assigned task totals and the latest assigned reports. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

$staff = current_user();
$reportCounts = count_staff_report_statuses($staff['user_id']);
$availableCount = count_available_reports();
[$tasks] = find_staff_tasks($staff['user_id']);
$recentTasks = array_slice($tasks, 0, 5);

$cards = [
    ['Total Reports', $reportCounts['Total'], 'document', ''],
    ['Pending', $reportCounts['Pending'], 'clock', ' icon-tile-warm'],
    ['In Progress', $reportCounts['In Progress'], 'edit', ''],
    ['Resolved', $reportCounts['Resolved'], 'check', ''],
];

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . $staff['first_name'];
$pageSubtitle = 'Here’s the work assigned to you and what needs attention.';
$pageActions = '<a class="button button-light" href="' . e(url('staff/available-reports.php')) . '">' . icon('search', 18) . 'Available Reports (' . $availableCount . ')</a> <a class="button" href="' . e(url('staff/assigned-reports.php')) . '">' . icon('document', 18) . 'My Assigned Reports</a>';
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

        <section class="card">
            <div class="card-heading">
                <h2>Recent Assigned Reports</h2>
                <a class="text-link" href="<?= e(url('staff/assigned-reports.php')) ?>">View all <?= icon('arrow', 16) ?></a>
            </div>
<?php if ($recentTasks): ?>
<?php render_task_table($recentTasks); ?>
<?php else: ?>
            <p class="empty-note">You have no assigned reports yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
