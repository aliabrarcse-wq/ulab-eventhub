<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user = current_user();
$uid = (int)$user['user_id'];
$errors = [];

$departments = [
    'Computer Science & Engineering (CSE)',
    'Media Studies & Journalism (MSJ)',
    'ULAB School of Business (BBA)',
    'English & Humanities (DEH)',
    'Electrical & Electronic Engineering (EEE)',
    'General Education Department (GED)',
    'Office of Student Affairs (OSA)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Security verification failed. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $full_name = trim($_POST['full_name'] ?? '');
            $department = trim($_POST['department'] ?? '');

            if ($full_name === '' || mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
                $errors[] = 'Full name must be between 2 and 100 characters.';
            }
            if ($department === '') {
                $errors[] = 'Department is required.';
            }

            if (empty($errors)) {
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, department = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt, 'ssi', $full_name, $department, $uid);
                mysqli_stmt_execute($stmt);

                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['department'] = $department;
                set_message('success', 'Profile details updated.');
                redirect_to('/profile.php');
            }
        } elseif ($action === 'change_password') {
            $current_pw = $_POST['current_password'] ?? '';
            $new_pw = $_POST['new_password'] ?? '';
            $confirm_pw = $_POST['confirm_password'] ?? '';

            $stmt = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE user_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'i', $uid);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$row || !password_verify($current_pw, $row['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            }
            if (strlen($new_pw) < 8) {
                $errors[] = 'New password must be at least 8 characters long.';
            }
            if ($new_pw !== $confirm_pw) {
                $errors[] = 'New password and confirmation do not match.';
            }

            if (empty($errors)) {
                $new_hash = password_hash($new_pw, PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($upd, 'si', $new_hash, $uid);
                mysqli_stmt_execute($upd);

                set_message('success', 'Password changed successfully.');
                redirect_to('/profile.php');
            }
        }
    }
}

$user = current_user();
$page_title = 'Profile & Password';
$active_nav = 'profile';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Account Settings</h1>
        <p class="muted">Manage your campus profile information and password.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= clean($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="two-col">
    <section class="card">
        <h2>Profile Information</h2>
        <form method="post" action="<?= clean(page_url('/profile.php')) ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label>University ID</label>
                <input type="text" value="<?= clean($user['university_id']) ?>" disabled>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" value="<?= clean($user['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= clean($user['full_name']) ?>" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="department">Department</label>
                <select id="department" name="department" required>
                    <?php if (!in_array($user['department'], $departments, true)): ?>
                        <option value="<?= clean($user['department']) ?>" selected><?= clean($user['department']) ?></option>
                    <?php endif; ?>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= clean($dept) ?>" <?= $user['department'] === $dept ? 'selected' : '' ?>>
                            <?= clean($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
    </section>

    <section class="card">
        <h2>Change Password</h2>
        <form method="post" action="<?= clean(page_url('/profile.php')) ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" minlength="8" required>
                <div class="form-hint">Minimum 8 characters.</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-outline">Update Password</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
