<?php
/** Completed tasks still assigned to the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

[$tasks, $taskCount, $page] = find_staff_tasks(current_user()['user_id'], '', 'completed');

$pageTitle = 'Completed Tasks';
$pageSubtitle = 'Reports you have finished and marked as completed.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <p class="result-count" role="status"><?= $taskCount ?> <?= $taskCount === 1 ? 'completed task' : 'completed tasks' ?></p>
<?php if ($tasks): ?>
<?php render_task_table($tasks); ?>
<?php render_pagination('staff/completed-tasks.php', $page, $taskCount); ?>
<?php else: ?>
            <p class="empty-note">You have not completed any tasks yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
