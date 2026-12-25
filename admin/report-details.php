<?php
/** One report for admin review, assignment and progress monitoring. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$detailsPath = 'admin/report-details.php?id=' . $reportId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($detailsPath);

    if (post_text('action') === 'assign') {
        $staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT) ?: 0;
        $result = assign_report_to_staff($reportId, $staffId, current_user()['user_id']);
        set_flash($result['ok'] ? 'success' : 'error', $result['message']);
    } else {
        set_flash('error', 'Unknown action.');
    }
    redirect($detailsPath);
}

$report = find_admin_report($reportId);
if (!$report) {
    set_flash('error', 'That report was not found.');
    redirect('admin/reports.php');
}

$updates = get_report_updates($reportId);
$staffOptions = list_active_staff();
$staffChoices = [];
foreach ($staffOptions as $member) {
    $staffChoices[$member['user_id']] = $member['first_name'] . ' ' . $member['last_name'] . ' (@' . $member['username'] . ')';
}
$canAssign = !in_array($report['status'], ['Resolved', 'Rejected'], true);

$details = [
    'Category'    => $report['category_name'],
    'Location'    => $report['location'],
    'Student'     => $report['student_name'] . ' (@' . $report['student_username'] . ')',
    'Submitted'   => format_date($report['created_at']),
    'Reviewed by' => $report['reviewer_name'] ?? 'Not reviewed yet',
    'Reviewed at' => $report['reviewed_at'] ? format_date($report['reviewed_at']) : 'Not reviewed yet',
    'Assigned to' => $report['staff_name'] ?? 'Not yet assigned',
];
if ($report['assignment_id']) {
    $details['Task status'] = task_status_name($report['task_status']);
    $details['Accepted'] = $report['accepted_at'] ? format_date($report['accepted_at']) : 'Not yet';
    $details['Completed'] = $report['completed_at'] ? format_date($report['completed_at']) : 'Not yet';
}

$pageTitle = 'Manage Reports';
$pageHeading = $report['title'];
$pageSubtitle = report_number($reportId) . ' · Submitted ' . format_date($report['created_at']);
$pageActions = status_label($report['status']) . ($report['assignment_id'] ? ' ' . task_status_label($report['task_status']) : '');
$backLink = ['Back to reports', 'admin/reports.php'];
$activePage = 'admin/reports.php';
require APP_ROOT . '/includes/header.php';
?>
        <div class="report-columns">
            <section class="card card-section">
                <h2>Report information</h2>
                <p class="long-text"><?= e($report['description']) ?></p>
                <dl class="detail-list">
<?php foreach ($details as $term => $detail): ?>
                    <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php if ($report['image_path']): ?>
                <a class="report-image" href="<?= e(url('admin/report-image.php?id=' . $reportId)) ?>" target="_blank"><img src="<?= e(url('admin/report-image.php?id=' . $reportId)) ?>" alt="Image attached to this report"></a>
<?php endif; ?>
<?php if ($report['status'] === 'Rejected' && $report['rejection_reason']): ?>
                <p class="rejected-note">Rejection reason</p>
                <p class="long-text"><?= e($report['rejection_reason']) ?></p>
<?php endif; ?>
            </section>

            <section class="card card-section">
                <h2>Assignment</h2>
<?php if ($canAssign): ?>
<?php if ($staffOptions): ?>
                <form class="form" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign">
                    <?php render_select('staff_id', 'Assign to staff member', $staffChoices, [], (string) ($report['staff_id'] ?? ''), 'Select a staff member', true); ?>
                    <div class="form-buttons">
                        <button type="submit" class="button"><?= $report['assignment_id'] ? 'Reassign Report' : 'Assign Report' ?> <?= icon('arrow', 17) ?></button>
                    </div>
                </form>
<?php else: ?>
                <p class="long-text">No active staff accounts are available. Create one in Staff Accounts first.</p>
<?php endif; ?>
<?php else: ?>
                <p class="long-text">This report is <?= e(strtolower($report['status'])) ?> and can no longer be assigned.</p>
<?php endif; ?>
            </section>
        </div>

        <section class="card card-section updates">
            <h2>Updates &amp; feedback</h2>
<?php if ($updates): ?>
            <ul>
<?php foreach ($updates as $update): ?>
                <li>
                    <p><strong><?= e($update['author']) ?></strong> · <?= e(format_date($update['created_at'])) ?></p>
<?php $changed = $update['new_status'] !== null && $update['new_status'] !== $update['old_status']; ?>
                    <p class="long-text"><?= e(trim(($changed ? "Status changed to {$update['new_status']}. " : '') . $update['comment'])) ?></p>
<?php if (!empty($update['image_path'])): ?>
                    <a class="report-image" href="<?= e(url('admin/update-image.php?id=' . $update['update_id'])) ?>" target="_blank"><img src="<?= e(url('admin/update-image.php?id=' . $update['update_id'])) ?>" alt="Image attached to this update"></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="long-text">No updates yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
