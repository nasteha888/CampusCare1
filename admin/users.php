<?php
/** Admin staff accounts: create staff users and activate or deactivate them. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$staffAccounts = find_staff_accounts();
$account = ['first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'phone' => '', 'sex' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('admin/users.php');

    if (post_text('form') === 'status') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
        $stmt = $conn->prepare("SELECT user_status FROM users WHERE user_id = ? AND user_type = 'staff'");
        $stmt->execute([$userId]);
        $currentStatus = $stmt->fetchColumn();

        if ($currentStatus !== false) {
            $newStatus = $currentStatus === 'Active' ? 'Not Active' : 'Active';
            $conn->prepare("UPDATE users SET user_status = ? WHERE user_id = ? AND user_type = 'staff'")
                ->execute([$newStatus, $userId]);
            set_flash('success', 'Staff account ' . strtolower($newStatus) . '.');
        }
        redirect('admin/users.php');
    }

    foreach ($account as $field => $unused) {
        $account[$field] = trim(post_text($field));
    }
    $account['email'] = strtolower($account['email']);
    $picture = $_FILES['profile_picture'] ?? null;

    $errors = validate_account($account + [
        'password'         => post_text('password'),
        'password_confirm' => post_text('password_confirm'),
    ]);
    $errors += find_taken_fields($account['username'], $account['email']);

    $pictureError = check_picture($picture);
    if ($pictureError !== '') {
        $errors['profile_picture'] = $pictureError;
    }

    if (!$errors) {
        $picturePath = save_picture($picture);
        $errors = create_account($account + ['password' => post_text('password')], 'staff', $picturePath);

        if (!$errors) {
            set_flash('success', 'Staff account created.');
            redirect('admin/users.php');
        }
        if ($picturePath !== null) {
            unlink(APP_ROOT . '/' . $picturePath);
        }
    }
}

$pageTitle = 'Staff Accounts';
$pageSubtitle = 'Create staff accounts and control whether they can sign in.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card card-form">
            <h2>Create staff account</h2>
<?php if ($errors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.<?= empty($_FILES['profile_picture']['name']) ? '' : ' You will need to choose your picture and enter your password again.' ?></div>
<?php endif; ?>
            <form class="form full-width" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="create">
                <div class="form-columns">
                    <?php
                    render_field('first_name', 'First name', 'text', $errors, $account['first_name'], 'given-name');
                    render_field('last_name', 'Last name', 'text', $errors, $account['last_name'], 'family-name');
                    render_field('username', 'Username', 'text', $errors, $account['username'], 'username');
                    render_field('email', 'Email', 'email', $errors, $account['email'], 'email');
                    render_field('phone', 'Phone', 'tel', $errors, $account['phone'], 'tel');
                    render_select('sex', 'Sex', SEX_OPTIONS, $errors, $account['sex']);
                    ?>
                </div>
                <?php
                render_field('password', 'Password', 'password', $errors, '', 'new-password', 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.');
                render_field('password_confirm', 'Confirm password', 'password', $errors, '', 'new-password');
                render_field('profile_picture', 'Profile picture (optional)', 'file', $errors, '', '', 'PNG, JPG or WebP · Up to 5 MB', false);
                ?>
                <div class="form-buttons">
                    <button type="submit" class="button">Create Staff Account <?= icon('plus', 17) ?></button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-heading">
                <h2>Staff accounts</h2>
                <p class="result-count"><?= count($staffAccounts) ?> <?= count($staffAccounts) === 1 ? 'account' : 'accounts' ?></p>
            </div>
<?php if ($staffAccounts): ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Staff member</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Tasks</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($staffAccounts as $member): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($member['first_name'] . ' ' . $member['last_name']) ?></strong><span><?= e($member['username']) ?></span></td>
                        <td class="cell-category"><?= e($member['email']) ?><span class="cell-sub"><?= e($member['phone'] ?: 'No phone') ?></span></td>
                        <td class="cell-status"><span class="cell-sub">Pending <?= (int) $member['pending_tasks'] ?></span><span class="cell-sub">In progress <?= (int) $member['progress_tasks'] ?></span><span class="cell-sub">Completed <?= (int) $member['completed_tasks'] ?></span></td>
                        <td class="cell-status"><?= $member['user_status'] === 'Active' ? '<span class="status status-resolved">Active</span>' : '<span class="status status-rejected">Not Active</span>' ?></td>
                        <td class="cell-action">
                            <form method="post" data-confirm="<?= $member['user_status'] === 'Active' ? 'Deactivate this staff account?' : 'Activate this staff account?' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form" value="status">
                                <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                <button type="submit" class="button button-light"><?= $member['user_status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
<?php else: ?>
            <p class="empty-note">No staff accounts yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
