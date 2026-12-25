<?php
/** Admin report, staff-account and progress functions. Load after init.php. */

require_once __DIR__ . '/tasks.php';

/* ---------- Reading ---------- */

/** Number of reports by status, plus the total. */
function count_admin_reports(): array
{
    global $conn;

    $counts = $conn->query('SELECT status, COUNT(*) FROM reports GROUP BY status')
        ->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(REPORT_STATUSES, 0);
    $counts['Total'] = array_sum($counts);

    return $counts;
}

function count_active_staff(): int
{
    global $conn;

    return (int) $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 'staff' AND user_status = 'Active'")
        ->fetchColumn();
}

/**
 * One page of all reports for the admin list, newest first.
 * Returns [rows, count, page].
 */
function find_admin_reports(string $search = '', string $status = ''): array
{
    global $conn;

    $where = '1 = 1';
    $values = [];

    if (in_array($status, REPORT_STATUSES, true)) {
        $where .= ' AND r.status = ?';
        $values[] = $status;
    }
    if ($search !== '') {
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $where .= " AND (r.title LIKE ? OR c.category_name LIKE ? OR r.location LIKE ?
            OR CONCAT('JC-', r.report_id) LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ?)";
        array_push($values, $like, $like, $like, $like, $like);
    }

    $from = "FROM reports r
        JOIN categories c ON c.category_id = r.category_id
        JOIN users s ON s.user_id = r.student_id
        LEFT JOIN assignments a ON a.report_id = r.report_id AND a.is_active = 1
        LEFT JOIN users st ON st.user_id = a.staff_id
        WHERE $where";

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.location, r.status, r.created_at,
                c.category_name, CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                a.task_status, CONCAT(st.first_name, ' ', st.last_name) AS staff_name
         $from
         ORDER BY r.created_at DESC, r.report_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/** One report with its student, category, reviewer and active assignment. */
function find_admin_report(int $reportId): ?array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.student_id, r.category_id, r.title, r.description, r.location,
                r.image_path, r.status, r.reviewed_by, r.reviewed_at, r.rejection_reason,
                r.created_at, r.updated_at, c.category_name,
                CONCAT(s.first_name, ' ', s.last_name) AS student_name, s.username AS student_username,
                CONCAT(rv.first_name, ' ', rv.last_name) AS reviewer_name,
                a.assignment_id, a.task_status, a.assigned_at, a.accepted_at, a.completed_at,
                a.staff_id, CONCAT(st.first_name, ' ', st.last_name) AS staff_name, st.username AS staff_username
         FROM reports r
         JOIN categories c ON c.category_id = r.category_id
         JOIN users s ON s.user_id = r.student_id
         LEFT JOIN users rv ON rv.user_id = r.reviewed_by
         LEFT JOIN assignments a ON a.report_id = r.report_id AND a.is_active = 1
         LEFT JOIN users st ON st.user_id = a.staff_id
         WHERE r.report_id = ?"
    );
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    return $report ?: null;
}

/** Active staff accounts for the assignment drop-down. */
function list_active_staff(): array
{
    global $conn;

    return $conn->query(
        "SELECT user_id, first_name, last_name, username, email
         FROM users
         WHERE user_type = 'staff' AND user_status = 'Active'
         ORDER BY first_name, last_name"
    )->fetchAll();
}

/** Staff accounts for admin/users.php. */
function find_staff_accounts(): array
{
    global $conn;

    return $conn->query(
        "SELECT u.user_id, u.first_name, u.last_name, u.username, u.email, u.phone,
                u.user_status, u.created_at,
                COUNT(a.assignment_id) AS total_tasks,
                COALESCE(SUM(a.task_status = 'assigned' AND a.is_active = 1), 0) AS pending_tasks,
                COALESCE(SUM(a.task_status = 'in_progress' AND a.is_active = 1), 0) AS progress_tasks,
                COALESCE(SUM(a.task_status = 'completed'), 0) AS completed_tasks
         FROM users u
         LEFT JOIN assignments a ON a.staff_id = u.user_id AND a.is_active = 1
         WHERE u.user_type = 'staff'
         GROUP BY u.user_id
         ORDER BY u.first_name, u.last_name"
    )->fetchAll();
}

/** Task counts for every staff member, for admin/staff-progress.php. */
function get_staff_progress(): array
{
    global $conn;

    return $conn->query(
        "SELECT u.user_id, u.first_name, u.last_name, u.username, u.email, u.user_status,
                COUNT(a.assignment_id) AS total_tasks,
                COALESCE(SUM(a.task_status = 'assigned' AND a.is_active = 1), 0) AS pending_tasks,
                COALESCE(SUM(a.task_status = 'in_progress' AND a.is_active = 1), 0) AS progress_tasks,
                COALESCE(SUM(a.task_status = 'completed'), 0) AS completed_tasks,
                MAX(COALESCE(a.completed_at, a.accepted_at, a.assigned_at)) AS last_activity
         FROM users u
         LEFT JOIN assignments a ON a.staff_id = u.user_id AND a.is_active = 1
         WHERE u.user_type = 'staff'
         GROUP BY u.user_id
         ORDER BY u.first_name, u.last_name"
    )->fetchAll();
}

/** Latest completed staff tasks. */
function get_recent_completed_tasks(int $limit = 8): array
{
    global $conn;

    $stmt = $conn->query(
        "SELECT a.completed_at, r.report_id, r.title, c.category_name,
                CONCAT(st.first_name, ' ', st.last_name) AS staff_name,
                CONCAT(s.first_name, ' ', s.last_name) AS student_name
         FROM assignments a
         JOIN reports r ON r.report_id = a.report_id
         JOIN categories c ON c.category_id = r.category_id
         JOIN users st ON st.user_id = a.staff_id
         JOIN users s ON s.user_id = r.student_id
         WHERE a.task_status = 'completed'
         ORDER BY a.completed_at DESC, a.assignment_id DESC
         LIMIT " . (int) $limit
    );

    return $stmt->fetchAll();
}

/* ---------- Admin changes ---------- */

/**
 * Assign a report to an active staff member. The previous active assignment,
 * if any, is closed. Returns ['ok' => bool, 'message' => string].
 */
function assign_report_to_staff(int $reportId, int $staffId, int $adminId): array
{
    global $conn;

    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare('SELECT title, status, reviewed_by, student_id FROM reports WHERE report_id = ? FOR UPDATE');
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if (!$report) {
            throw new RuntimeException('That report was not found.');
        }
        if (in_array($report['status'], ['Resolved', 'Rejected'], true)) {
            throw new RuntimeException('A resolved or rejected report cannot be assigned.');
        }

        $stmt = $conn->prepare(
            "SELECT user_id, first_name, last_name, username
             FROM users
             WHERE user_id = ? AND user_type = 'staff' AND user_status = 'Active'"
        );
        $stmt->execute([$staffId]);
        $staff = $stmt->fetch();
        if (!$staff) {
            throw new RuntimeException('Choose an active staff account.');
        }
        $staffName = trim($staff['first_name'] . ' ' . $staff['last_name']);

        $stmt = $conn->prepare(
            "SELECT a.staff_id, CONCAT(u.first_name, ' ', u.last_name) AS staff_name
             FROM assignments a
             JOIN users u ON u.user_id = a.staff_id
             WHERE a.report_id = ? AND a.is_active = 1"
        );
        $stmt->execute([$reportId]);
        $previous = $stmt->fetchAll();

        if (count($previous) === 1 && (int) $previous[0]['staff_id'] === $staffId) {
            throw new RuntimeException('This report is already assigned to that staff member.');
        }

        $conn->prepare('UPDATE assignments SET is_active = 0 WHERE report_id = ? AND is_active = 1')
            ->execute([$reportId]);

        $conn->prepare('INSERT INTO assignments (report_id, staff_id, assigned_by, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$reportId, $staffId, $adminId]);

        if ($report['reviewed_by'] === null) {
            $conn->prepare('UPDATE reports SET reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ? AND reviewed_by IS NULL')
                ->execute([$adminId, $reportId]);
        }

        add_report_update($reportId, $adminId, 'Report assigned to ' . $staffName . '.');

        $reportLabel = report_number($reportId) . ' (' . $report['title'] . ')';
        notify_user($staffId, 'A new report has been assigned to you: ' . $reportLabel . '.');
        notify_user((int) $report['student_id'], 'Your report ' . $reportLabel . ' was assigned to ' . $staffName . '.');
        foreach ($previous as $old) {
            if ((int) $old['staff_id'] !== $staffId) {
                notify_user((int) $old['staff_id'], 'Report ' . $reportLabel . ' was reassigned to ' . $staffName . '.');
            }
        }

        $conn->commit();

        return ['ok' => true, 'message' => 'Report assigned to ' . $staffName . '.'];
    } catch (Throwable $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return ['ok' => false, 'message' => $ex->getMessage()];
    }
}
