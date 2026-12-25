<?php
/** All campus reports for admin review and assignment. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
$status = in_array($_GET['status'] ?? '', REPORT_STATUSES, true) ? $_GET['status'] : '';
[$reports, $reportCount, $page] = find_admin_reports($search, $status);

$pageTitle = 'Manage Reports';
$pageSubtitle = 'Review reports and open them to assign them to staff.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="report-results">
                <div class="field">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category, location or student"></span>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
<?php foreach (REPORT_STATUSES as $option): ?>
                        <option<?= $option === $status ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="report-results">
                <p class="result-count" role="status"><?= $reportCount ?> <?= $reportCount === 1 ? 'report' : 'reports' ?></p>
<?php if ($reports): ?>
<?php render_report_table($reports, true, 'admin/report-details.php'); ?>
<?php render_pagination('admin/reports.php', $page, $reportCount, array_filter(['search' => $search, 'status' => $status], 'strlen')); ?>
<?php else: ?>
                <p class="empty-note"><?= ($search . $status) === '' ? 'No reports have been submitted yet.' : 'No reports match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
