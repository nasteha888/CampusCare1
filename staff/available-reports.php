<?php
/** Open reports that no staff member has accepted yet. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

$selfPath = 'staff/available-reports.php';
$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($selfPath);

    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT) ?: 0;
    $result = claim_report_for_staff(current_user()['user_id'], $reportId);

    set_flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect($selfPath);
}

[$reports, $reportCount, $page] = find_available_reports($search);

$pageTitle = 'Available Reports';
$pageSubtitle = 'Accept a complaint to add it to your assigned reports.';
$activePage = 'staff/available-reports.php';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="available-results">
                <div class="field">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category, location or student"></span>
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="available-results">
                <p class="result-count" role="status"><?= $reportCount ?> <?= $reportCount === 1 ? 'report' : 'reports' ?></p>
<?php if ($reports): ?>
                <table class="report-table with-location">
                    <thead>
                        <tr>
                            <th scope="col">Report title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Location</th>
                            <th scope="col">Student</th>
                            <th scope="col">Submitted</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($reports as $report): ?>
                        <tr>
                            <td class="cell-title"><strong><?= e($report['title']) ?></strong><span><?= e(report_number($report['report_id'])) ?></span></td>
                            <td class="cell-category"><?= e($report['category_name']) ?></td>
                            <td class="cell-location"><?= e($report['location']) ?></td>
                            <td class="cell-date"><?= e($report['student_name']) ?></td>
                            <td class="cell-date"><?= e(format_date($report['created_at'])) ?></td>
                            <td class="cell-status"><?= status_label($report['status']) ?></td>
                            <td class="cell-action">
                                <form method="post" action="<?= e(url($selfPath)) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="report_id" value="<?= (int) $report['report_id'] ?>">
                                    <button type="submit" class="button button-light">Accept Task <?= icon('check', 15) ?></button>
                                </form>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
<?php render_pagination($selfPath, $page, $reportCount, array_filter(['search' => $search], 'strlen')); ?>
<?php else: ?>
                <p class="empty-note"><?= $search === '' ? 'There are no available reports right now.' : 'No reports match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
