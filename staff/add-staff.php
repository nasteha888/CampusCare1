<?php
/** Create a new Staff account. Only signed-in staff can open this page. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');

$selfPath = 'staff/add-staff.php';
$account = [
    'first_name'       => '',
    'last_name'        => '',
    'sex'              => 'Prefer not to say',
    'username'         => '',
    'email'            => '',
    'phone'            => null,
    'password'         => '',
    'password_confirm' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($selfPath);

    foreach (['first_name', 'last_name', 'username', 'email', 'password', 'password_confirm'] as $field) {
        $account[$field] = trim(post_text($field));
    }
    $account['email'] = strtolower($account['email']);

    if ($account['first_name'] === '') {
        $errors['first_name'] = 'Enter the first name.';
    } elseif (mb_strlen($account['first_name']) > 100) {
        $errors['first_name'] = 'Use at most 100 characters.';
    }
    if ($account['last_name'] === '') {
        $errors['last_name'] = 'Enter the last name.';
    } elseif (mb_strlen($account['last_name']) > 150) {
        $errors['last_name'] = 'Use at most 150 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9._]{3,30}$/D', $account['username'])) {
        $errors['username'] = 'Use 3 to 30 letters, numbers, dots or underscores.';
    }
    if (!filter_var($account['email'], FILTER_VALIDATE_EMAIL) || strlen($account['email']) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    }
    $errors += validate_new_password($account['password'], $account['password_confirm']);

    if (!$errors) {
        // Checked here for friendly field errors; create_account() checks again
        // inside the INSERT so two people cannot take the same name at once.
        $errors = find_taken_fields($account['username'], $account['email']);
    }
    if (!$errors) {
        $errors = create_account($account, 'staff');
    }

    if (!$errors) {
        set_flash('success', 'Staff account created: ' . $account['username'] . '. They can now log in.');
        redirect($selfPath);
    }

    $account['password'] = '';
    $account['password_confirm'] = '';
}

$pageTitle = 'Add New Staff';
$pageSubtitle = 'Create a staff login. The new member can sign in right away.';
$activePage = 'staff/add-staff.php';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card card-form">
            <h2>New staff account</h2>
            <form method="post" action="<?= e(url($selfPath)) ?>" novalidate>
                <?= csrf_field() ?>
                <?php
                render_field('first_name', 'First name', 'text', $errors, $account['first_name'], 'off', '', true, ['maxlength' => 100]);
                render_field('last_name', 'Last name', 'text', $errors, $account['last_name'], 'off', '', true, ['maxlength' => 150]);
                render_field('email', 'Email', 'email', $errors, $account['email'], 'off', '', true, ['maxlength' => 190]);
                render_field('username', 'Username', 'text', $errors, $account['username'], 'off', '', true, ['maxlength' => 30, 'placeholder' => 'letters, numbers, dots or underscores']);
                render_field('password', 'Password', 'password', $errors, '', 'new-password', '', true);
                render_field('password_confirm', 'Confirm password', 'password', $errors, '', 'new-password', '', true);
                ?>
                <div class="form-buttons">
                    <button type="submit" class="button"><?= icon('plus', 17) ?> Create Staff Account</button>
                    <a class="button button-light" href="<?= e(url('staff/dashboard.php')) ?>">Cancel</a>
                </div>
            </form>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
