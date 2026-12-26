<?php
/**
 * Staff task functions. Load this after init.php on staff task pages.
 *
 * A task is one active row in `assignments`. The report keeps its own public
 * status (Pending, In Progress, Resolved, Rejected); the assignment keeps the
 * staff workflow status (assigned, in_progress, completed).
 */

require_once __DIR__ . '/reports.php';

const TASK_STATUSES = ['assigned', 'in_progress', 'completed'];

const TASK_STATUS_LABELS = [
    'assigned'    => 'Assigned',
    'in_progress' => 'In Progress',
    'completed'   => 'Completed',
];

const TASK_STATUS_CLASSES = [
    'assigned'    => 'status-pending',
    'in_progress' => 'status-in-progress',
    'completed'   => 'status-resolved',
];

function task_status_label(string $status): string
{
    $key = isset(TASK_STATUS_LABELS[$status]) ? $status : 'assigned';

    return '<span class="status ' . e(TASK_STATUS_CLASSES[$key]) . '">'
        . e(TASK_STATUS_LABELS[$key]) . '</span>';
}

function task_status_name(string $status): string
{
    return TASK_STATUS_LABELS[$status] ?? 'Assigned';
}

/* ---------- Staff reading ---------- */

/** Active task counts for the staff dashboard. */
function count_staff_tasks(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(a.task_status = 'assigned'), 0) AS pending,
                COALESCE(SUM(a.task_status = 'in_progress'), 0) AS in_progress,
                COALESCE(SUM(a.task_status = 'completed'), 0) AS completed
         FROM assignments a
         WHERE a.staff_id = ? AND a.is_active = 1"
    );
    $stmt->execute([$staffId]);
    $row = $stmt->fetch();

    return [
        'total'       => (int) ($row['total'] ?? 0),
        'pending'     => (int) ($row['pending'] ?? 0),
        'in_progress' => (int) ($row['in_progress'] ?? 0),
        'completed'   => (int) ($row['completed'] ?? 0),
    ];
}

/** Active assigned reports grouped by their public report status. */
function count_staff_report_statuses(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT r.status, COUNT(*) AS total
         FROM assignments a
         JOIN reports r ON r.report_id = a.report_id
         WHERE a.staff_id = ? AND a.is_active = 1
         GROUP BY r.status"
    );
    $stmt->execute([$staffId]);
    $counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(REPORT_STATUSES, 0);
    $counts['Total'] = array_sum($counts);

    return $counts;
}

/**
 * One page of the staff member's active tasks, newest assignment first.
 * $search looks in the title, category, location, report number and student.
 * Returns [rows, count, page].
 */
function find_staff_tasks(int $staffId, string $search = '', string $taskStatus = ''): array
{
    global $conn;

    $where = 'a.staff_id = ? AND a.is_active = 1';
    $values = [$staffId];

    if (in_array($taskStatus, TASK_STATUSES, true)) {
        $where .= ' AND a.task_status = ?';
        $values[] = $taskStatus;
    }
    if ($search !== '') {
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $where .= " AND (r.title LIKE ? OR c.category_name LIKE ? OR r.location LIKE ?
            OR CONCAT('JC-', r.report_id) LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ?)";
        array_push($values, $like, $like, $like, $like, $like);
    }

    $from = "FROM assignments a
        JOIN reports r ON r.report_id = a.report_id
        JOIN categories c ON c.category_id = r.category_id
        JOIN users s ON s.user_id = r.student_id
        WHERE $where";

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT a.assignment_id, a.task_status, a.assigned_at, a.accepted_at, a.completed_at,
                r.report_id, r.title, r.location, r.status AS report_status,
                c.category_name, CONCAT(s.first_name, ' ', s.last_name) AS student_name
         $from
         ORDER BY a.assigned_at DESC, a.assignment_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/**
 * Every assignment ever made to the staff member, including reassigned ones.
 * Returns [rows, count, page].
 */
function find_staff_task_history(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare('SELECT COUNT(*) FROM assignments WHERE staff_id = ?');
    $stmt->execute([$staffId]);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT a.assignment_id, a.task_status, a.is_active, a.assigned_at, a.accepted_at, a.completed_at,
                r.report_id, r.title, r.location, r.status AS report_status, c.category_name
         FROM assignments a
         JOIN reports r ON r.report_id = a.report_id
         JOIN categories c ON c.category_id = r.category_id
         WHERE a.staff_id = ?
         ORDER BY COALESCE(a.completed_at, a.accepted_at, a.assigned_at) DESC, a.assignment_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute([$staffId]);

    return [$stmt->fetchAll(), $count, $page];
}

/**
 * One page of reports nobody is working on yet: still open and without an
 * active assignment. Oldest first, so the longest-waiting complaint is taken
 * first. $search looks in the title, category, location, report number and
 * student. Returns [rows, count, page].
 */
function find_available_reports(string $search = ''): array
{
    global $conn;

    $where = "r.status NOT IN ('Resolved', 'Rejected')
        AND NOT EXISTS (SELECT 1 FROM assignments a
            WHERE a.report_id = r.report_id AND a.is_active = 1)";
    $values = [];

    if ($search !== '') {
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $where .= " AND (r.title LIKE ? OR c.category_name LIKE ? OR r.location LIKE ?
            OR CONCAT('JC-', r.report_id) LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ?)";
        array_push($values, $like, $like, $like, $like, $like);
    }

    $from = "FROM reports r
        JOIN categories c ON c.category_id = r.category_id
        JOIN users s ON s.user_id = r.student_id
        WHERE $where";

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.location, r.status, r.created_at,
                c.category_name, CONCAT(s.first_name, ' ', s.last_name) AS student_name $from
         ORDER BY r.created_at ASC, r.report_id ASC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/** Number of open reports with no active assignment. */
function count_available_reports(): int
{
    global $conn;

    return (int) $conn->query(
        "SELECT COUNT(*) FROM reports r
         WHERE r.status NOT IN ('Resolved', 'Rejected')
           AND NOT EXISTS (SELECT 1 FROM assignments a
               WHERE a.report_id = r.report_id AND a.is_active = 1)"
    )->fetchColumn();
}

/**
 * The active task whose report id is in the address. Other staff members get
 * the same "not found" answer.
 */
function require_staff_task(int $staffId): array
{
    global $conn;

    $reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $stmt = $conn->prepare(
        "SELECT a.assignment_id, a.task_status, a.assigned_at, a.accepted_at, a.completed_at, a.assigned_by,
                r.report_id, r.student_id, r.category_id, r.title, r.description, r.location,
                r.image_path, r.status AS report_status, r.reviewed_at, r.rejection_reason,
                r.created_at AS report_created_at, c.category_name,
                CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                CONCAT(b.first_name, ' ', b.last_name) AS assigned_by_name
         FROM assignments a
         JOIN reports r ON r.report_id = a.report_id
         JOIN categories c ON c.category_id = r.category_id
         JOIN users s ON s.user_id = r.student_id
         LEFT JOIN users b ON b.user_id = a.assigned_by
         WHERE a.report_id = ? AND a.staff_id = ? AND a.is_active = 1"
    );
    $stmt->execute([$reportId, $staffId]);
    $task = $stmt->fetch();

    if (!$task) {
        set_flash('error', 'That task was not found.');
        redirect('staff/assigned-reports.php');
    }

    return $task;
}

/** Report image access for the staff member assigned to the report. */
function require_staff_report_image(int $staffId): string
{
    global $conn;

    $reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $stmt = $conn->prepare(
        'SELECT r.image_path
         FROM assignments a
         JOIN reports r ON r.report_id = a.report_id
         WHERE a.report_id = ? AND a.staff_id = ? AND a.is_active = 1'
    );
    $stmt->execute([$reportId, $staffId]);
    $imagePath = (string) $stmt->fetchColumn();

    if ($imagePath === '') {
        http_response_code(404);
        exit('Image not found.');
    }

    return $imagePath;
}

/** Update image access for a task the staff member is assigned to. */
function require_staff_update_image(int $staffId): string
{
    global $conn;

    $updateId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $stmt = $conn->prepare(
        'SELECT u.image_path
         FROM updates u
         JOIN assignments a ON a.report_id = u.report_id
         WHERE u.update_id = ? AND a.staff_id = ? AND a.is_active = 1'
    );
    $stmt->execute([$updateId, $staffId]);
    $imagePath = (string) $stmt->fetchColumn();

    if ($imagePath === '') {
        http_response_code(404);
        exit('Image not found.');
    }

    return $imagePath;
}

/* ---------- Staff changes ---------- */

/** Insert one row in the shared report update timeline. */
function add_report_update(
    int $reportId,
    int $userId,
    string $comment,
    ?string $imagePath = null,
    ?string $oldStatus = null,
    ?string $newStatus = null
): int {
    global $conn;

    $stmt = $conn->prepare(
        'INSERT INTO updates (report_id, user_id, old_status, new_status, comment, image_path)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $reportId,
        $userId,
        $oldStatus,
        $newStatus,
        $comment !== '' ? $comment : null,
        $imagePath,
    ]);

    return (int) $conn->lastInsertId();
}

/**
 * Let the staff member take an unassigned report for themselves.
 * The report row is locked first, so two staff members cannot claim the same
 * complaint at the same time: the second one waits, then sees the new active
 * assignment and is refused. Returns ['ok' => bool, 'message' => string].
 */
function claim_report_for_staff(int $staffId, int $reportId): array
{
    global $conn;

    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare('SELECT status, title, student_id FROM reports WHERE report_id = ? FOR UPDATE');
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if (!$report) {
            throw new RuntimeException('That report was not found.');
        }
        if (in_array($report['status'], ['Resolved', 'Rejected'], true)) {
            throw new RuntimeException('That report is closed and cannot be accepted.');
        }

        $stmt = $conn->prepare('SELECT assignment_id FROM assignments WHERE report_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$reportId]);
        if ($stmt->fetchColumn()) {
            throw new RuntimeException('That report has already been accepted by a staff member.');
        }

        $stmt = $conn->prepare('SELECT CONCAT(first_name, \' \', last_name) FROM users WHERE user_id = ?');
        $stmt->execute([$staffId]);
        $staffName = (string) $stmt->fetchColumn();
        if ($staffName === '') {
            throw new RuntimeException('Your staff account was not found.');
        }

        $oldStatus = $report['status'];
        $newStatus = $oldStatus === 'Pending' ? 'In Progress' : $oldStatus;

        $conn->prepare(
            "INSERT INTO assignments (report_id, staff_id, assigned_by, task_status, accepted_at, is_active)
             VALUES (?, ?, ?, 'in_progress', NOW(), 1)"
        )->execute([$reportId, $staffId, $staffId]);

        $conn->prepare(
            'UPDATE reports SET status = ?, reviewed_by = ?, reviewed_at = COALESCE(reviewed_at, NOW())
             WHERE report_id = ?'
        )->execute([$newStatus, $staffId, $reportId]);

        add_report_update(
            $reportId,
            $staffId,
            'Task accepted and work started.',
            null,
            $newStatus !== $oldStatus ? $oldStatus : null,
            $newStatus !== $oldStatus ? $newStatus : null
        );
        notify_user((int) $report['student_id'], 'Your report ' . report_number($reportId) . ' (' . $report['title'] . ') was accepted by ' . $staffName . '.');

        $conn->commit();

        return ['ok' => true, 'message' => 'Report ' . report_number($reportId) . ' accepted.'];
    } catch (Throwable $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return ['ok' => false, 'message' => $ex->getMessage()];
    }
}

/**
 * Apply one staff action to an active task.
 * $action is accept, comment or complete. Returns ['ok' => bool, 'message' => string].
 */
function apply_staff_task_action(int $staffId, int $reportId, string $action, string $comment, ?string $imagePath): array
{
    global $conn;

    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare(
            "SELECT a.assignment_id, a.task_status, a.assigned_by,
                    r.status AS report_status, r.student_id, r.title
             FROM assignments a
             JOIN reports r ON r.report_id = a.report_id
             WHERE a.report_id = ? AND a.staff_id = ? AND a.is_active = 1
             FOR UPDATE"
        );
        $stmt->execute([$reportId, $staffId]);
        $task = $stmt->fetch();

        if (!$task) {
            throw new RuntimeException('That task was not found or is no longer assigned to you.');
        }

        $oldTaskStatus = $task['task_status'];
        $oldReportStatus = $task['report_status'];
        $newReportStatus = $oldReportStatus;
        $note = $comment;

        if ($action === 'accept') {
            if ($oldTaskStatus !== 'assigned') {
                throw new RuntimeException('This task has already been started.');
            }
            if ($oldReportStatus === 'Rejected' || $oldReportStatus === 'Resolved') {
                throw new RuntimeException('This report is closed and cannot be accepted.');
            }

            $newTaskStatus = 'in_progress';
            if ($oldReportStatus === 'Pending') {
                $newReportStatus = 'In Progress';
            }
            $note = $comment !== '' ? $comment : 'Task accepted and work started.';

            $conn->prepare(
                "UPDATE assignments
                 SET task_status = 'in_progress', accepted_at = COALESCE(accepted_at, NOW())
                 WHERE assignment_id = ?"
            )->execute([$task['assignment_id']]);
        } elseif ($action === 'comment') {
            if ($oldTaskStatus === 'completed') {
                throw new RuntimeException('This task is completed, so it cannot be updated.');
            }
            if (in_array($oldReportStatus, ['Resolved', 'Rejected'], true)) {
                throw new RuntimeException('This report is closed and cannot be updated.');
            }
            if ($comment === '' && $imagePath === null) {
                throw new RuntimeException('Add a comment or an image.');
            }

            $newTaskStatus = $oldTaskStatus;
        } elseif ($action === 'complete') {
            if ($oldTaskStatus === 'completed') {
                throw new RuntimeException('This task is already completed.');
            }
            if ($oldTaskStatus === 'assigned') {
                throw new RuntimeException('Accept the task before marking it completed.');
            }
            if ($oldReportStatus === 'Rejected') {
                throw new RuntimeException('A rejected report cannot be completed.');
            }
            if ($imagePath === null) {
                throw new RuntimeException('Choose a proof image before completing the task.');
            }

            $newTaskStatus = 'completed';
            $newReportStatus = 'Resolved';
            $note = $comment !== '' ? $comment : 'Task marked as completed.';

            $conn->prepare(
                "UPDATE assignments
                 SET task_status = 'completed',
                     accepted_at = COALESCE(accepted_at, NOW()),
                     completed_at = NOW()
                 WHERE assignment_id = ?"
            )->execute([$task['assignment_id']]);
        } else {
            throw new RuntimeException('Unknown task action.');
        }

        $statusChanged = $newReportStatus !== $oldReportStatus;
        if ($statusChanged) {
            $conn->prepare('UPDATE reports SET status = ? WHERE report_id = ? AND status = ?')
                ->execute([$newReportStatus, $reportId, $oldReportStatus]);
        }

        add_report_update(
            $reportId,
            $staffId,
            $note,
            $imagePath,
            $statusChanged ? $oldReportStatus : null,
            $statusChanged ? $newReportStatus : null
        );

        if ($action === 'complete') {
            $reportLabel = report_number($reportId) . ' (' . $task['title'] . ')';
            notify_user((int) $task['student_id'], 'Your report ' . $reportLabel . ' was marked as completed.');
            if (!empty($task['assigned_by'])) {
                notify_user((int) $task['assigned_by'], 'Staff completed report ' . $reportLabel . '.');
            }
        }

        $conn->commit();

        return ['ok' => true, 'message' => 'Task updated.'];
    } catch (Throwable $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return ['ok' => false, 'message' => $ex->getMessage()];
    }
}

/* ---------- Showing ---------- */

/** Print the staff task table. On phones each row becomes a small block. */
function render_task_table(array $tasks, string $detailsPath = 'staff/report-details.php'): void
{
    ?>
            <table class="report-table with-location">
                <thead>
                    <tr>
                        <th scope="col">Report title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Location</th>
                        <th scope="col">Assigned</th>
                        <th scope="col">Task status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($tasks as $task): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($task['title']) ?></strong><span><?= e(report_number($task['report_id'])) ?> · <?= e($task['student_name'] ?? '') ?></span></td>
                        <td class="cell-category"><?= e($task['category_name']) ?></td>
                        <td class="cell-location"><?= e($task['location']) ?></td>
                        <td class="cell-date"><?= e(format_date($task['assigned_at'])) ?></td>
                        <td class="cell-status"><?= task_status_label($task['task_status']) ?><?php if (!empty($task['report_status'])): ?><span class="cell-sub">Report: <?= status_label($task['report_status']) ?></span><?php endif; ?></td>
                        <td class="cell-action"><a class="text-link" href="<?= e(url($detailsPath . '?id=' . $task['report_id'])) ?>" aria-label="View task <?= e($task['title']) ?>">View Details <?= icon('next', 15) ?></a></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
    <?php
}
