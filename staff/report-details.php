<?php
/** One task assigned to the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

$staff = current_user();
$staffId = $staff['user_id'];
$task = require_staff_task($staffId);
$reportId = (int) $task['report_id'];
$detailsPath = 'staff/report-details.php?id=' . $reportId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($detailsPath);

    $action = post_text('action');
    $comment = trim(str_replace("\r\n", "\n", post_text('comment')));
    $proof = $_FILES['proof_image'] ?? null;
    $errors = [];

    if (!in_array($action, ['accept', 'comment', 'complete'], true)) {
        $errors[] = 'Unknown task action.';
    }
    if (mb_strlen($comment) > 2000) {
        $errors[] = 'Use at most 2000 characters for the comment.';
    }

    $canUpload = in_array($action, ['comment', 'complete'], true);
    $hasProof = $canUpload && ($proof['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($action === 'complete' && !$hasProof) {
        $errors[] = 'Choose a proof image before completing the task.';
    } elseif ($hasProof) {
        $imageError = check_picture($proof);
        if ($imageError !== '') {
            $errors[] = $imageError;
        }
    }

    if ($errors) {
        set_flash('error', implode(' ', $errors));
        redirect($detailsPath);
    }

    $imagePath = $hasProof ? save_picture($proof, REPORT_IMAGE_FOLDER) : null;
    $result = apply_staff_task_action($staffId, $reportId, $action, $comment, $imagePath);

    if (!$result['ok']) {
        delete_picture($imagePath);
        set_flash('error', $result['message']);
        redirect($detailsPath);
    }

    set_flash('success', [
        'accept'   => 'Task accepted. Work has started.',
        'comment'  => 'Progress update added.',
        'complete' => 'Task marked as completed.',
    ][$action]);
    redirect($detailsPath);
}

$updates = get_report_updates($reportId);
$isCompleted = $task['task_status'] === 'completed';
$isRejected = $task['report_status'] === 'Rejected';
$timelineStep = ['assigned' => 1, 'in_progress' => 2, 'completed' => 3][$task['task_status']];

$details = [
    'Category'      => $task['category_name'],
    'Location'      => $task['location'],
    'Student'       => $task['student_name'],
    'Submitted'     => format_date($task['report_created_at']),
    'Assigned'      => format_date($task['assigned_at']),
    'Accepted'      => $task['accepted_at'] ? format_date($task['accepted_at']) : 'Not yet',
    'Completed'     => $task['completed_at'] ? format_date($task['completed_at']) : 'Not yet',
    'Assigned by'   => $task['assigned_by_name'] ?? 'System',
];

$pageTitle = 'Assigned Reports';
$pageHeading = $task['title'];
$pageSubtitle = report_number($reportId) . ' · ' . task_status_name($task['task_status']) . ' · Report ' . $task['report_status'];
$pageActions = task_status_label($task['task_status']) . ' ' . status_label($task['report_status']);
$backLink = ['Back to assigned reports', 'staff/assigned-reports.php'];
$activePage = 'staff/assigned-reports.php';
require APP_ROOT . '/includes/header.php';
?>
        <div class="report-columns">
            <section class="card card-section">
                <h2>Report information</h2>
                <p class="long-text"><?= e($task['description']) ?></p>
                <dl class="detail-list">
<?php foreach ($details as $term => $detail): ?>
                    <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php if ($task['image_path']): ?>
                <a class="report-image" href="<?= e(url('staff/report-image.php?id=' . $reportId)) ?>" target="_blank"><img src="<?= e(url('staff/report-image.php?id=' . $reportId)) ?>" alt="Image attached to this report"></a>
<?php endif; ?>
            </section>

            <section class="card card-section">
                <h2>Task progress</h2>
                <ol class="timeline">
                    <li<?= $timelineStep >= 1 ? ' class="is-reached"' : '' ?><?= $timelineStep === 1 ? ' aria-current="step"' : '' ?>><span>1</span>Assigned</li>
                    <li<?= $timelineStep >= 2 ? ' class="is-reached"' : '' ?><?= $timelineStep === 2 ? ' aria-current="step"' : '' ?>><span>2</span>In Progress</li>
                    <li<?= $timelineStep >= 3 ? ' class="is-reached"' : '' ?><?= $timelineStep === 3 ? ' aria-current="step"' : '' ?>><span>3</span>Completed</li>
                </ol>
<?php if ($isRejected): ?>
                <p class="rejected-note">This report was rejected.</p>
                <?php if ($task['rejection_reason']): ?><p class="long-text"><?= e($task['rejection_reason']) ?></p><?php endif; ?>
<?php endif; ?>

<?php if (!$isCompleted && !$isRejected): ?>
<?php if ($task['task_status'] === 'assigned'): ?>
                <form class="form-buttons" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="accept">
                    <button type="submit" class="button">Accept Task <?= icon('check', 17) ?></button>
                </form>
<?php endif; ?>

                <form class="card-form card-form-narrow" method="post" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <h2 class="full-width">Add progress update</h2>
                    <div class="full-width"><?php render_field('comment', 'Comment', 'textarea', [], '', 'off', 'Share progress with the student and campus team.', false, ['maxlength' => 2000, 'placeholder' => 'What work has been done?']); ?></div>
                    <div class="full-width"><?php render_field('proof_image', 'Progress image (optional)', 'file', [], '', '', 'PNG, JPG or WebP · Up to 5 MB', false); ?></div>
                    <div class="form-buttons full-width">
                        <button type="submit" class="button button-light">Add Update</button>
                    </div>
                </form>

<?php if ($task['task_status'] === 'in_progress'): ?>
                <form class="card-form card-form-narrow" method="post" enctype="multipart/form-data" novalidate data-confirm="Mark this task as completed?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="complete">
                    <h2 class="full-width">Complete task</h2>
                    <div class="full-width"><?php render_field('comment', 'Completion note (optional)', 'textarea', [], '', 'off', '', false, ['maxlength' => 2000, 'placeholder' => 'Summarize the completed work.']); ?></div>
                    <div class="full-width"><?php render_field('proof_image', 'Proof image *', 'file', [], '', '', 'Required · PNG, JPG or WebP · Up to 5 MB', true); ?></div>
                    <div class="form-buttons full-width">
                        <button type="submit" class="button">Mark Completed <?= icon('check', 17) ?></button>
                    </div>
                </form>
<?php endif; ?>
<?php endif; ?>
<?php if ($isCompleted): ?>
                <p class="long-text">This task was completed<?= $task['completed_at'] ? ' on ' . e(format_date($task['completed_at'])) : '' ?>.</p>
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
                    <a class="report-image" href="<?= e(url('staff/update-image.php?id=' . $update['update_id'])) ?>" target="_blank"><img src="<?= e(url('staff/update-image.php?id=' . $update['update_id'])) ?>" alt="Image attached to this update"></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="long-text">No updates yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
