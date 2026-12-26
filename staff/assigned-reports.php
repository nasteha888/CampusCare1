<?php
/** Active reports assigned to the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
$taskStatus = in_array($_GET['task_status'] ?? '', TASK_STATUSES, true) ? $_GET['task_status'] : '';
[$tasks, $taskCount, $page] = find_staff_tasks(current_user()['user_id'], $search, $taskStatus);

$pageTitle = 'Assigned Reports';
$pageSubtitle = 'Open a task to review the report, update progress and add proof images.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="task-results">
                <div class="field">
                    <label for="search">Search tasks</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category, location or student"></span>
                </div>
                <div class="field">
                    <label for="task_status">Task status</label>
                    <select id="task_status" name="task_status">
                        <option value="">All task statuses</option>
<?php foreach (TASK_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>"<?= $status === $taskStatus ? ' selected' : '' ?>><?= e(task_status_name($status)) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="task-results">
                <p class="result-count" role="status"><?= $taskCount ?> <?= $taskCount === 1 ? 'task' : 'tasks' ?></p>
<?php if ($tasks): ?>
<?php render_task_table($tasks); ?>
<?php render_pagination('staff/assigned-reports.php', $page, $taskCount, array_filter(['search' => $search, 'task_status' => $taskStatus], 'strlen')); ?>
<?php else: ?>
                <p class="empty-note"><?= ($search . $taskStatus) === '' ? 'You have no assigned reports yet. Check Available Reports for new complaints.' : 'No tasks match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
