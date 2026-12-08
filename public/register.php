<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect_to('/index.php');
}

$departments = [
    'Computer Science & Engineering (CSE)',
    'Media Studies & Journalism (MSJ)',
    'ULAB School of Business (BBA)',
    'English & Humanities (DEH)',
    'Electrical & Electronic Engineering (EEE)',
    'General Education Department (GED)',
];

$university_id = '';
$full_name = '';
$email = '';
$department = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Security verification failed. Please try again.';
    } else {
        $university_id = strtoupper(trim($_POST['university_id'] ?? ''));
        $full_name = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $department = trim($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($university_id === '' || strlen($university_id) > 30 || !preg_match('/^[A-Z0-9\-]+$/', $university_id)) {
            $errors[] = 'University ID is required (letters, numbers, and hyphens only).';
        }
        if ($full_name === '' || mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
            $errors[] = 'Full name must be between 2 and 100 characters.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid university email address.';
        }
        if ($department === '') {
            $errors[] = 'Please select your department.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm_password) {
            $errors[] = 'Password and confirmation do not match.';
        }

        if (empty($errors)) {
            $dup = mysqli_prepare($conn, "SELECT university_id, email FROM users WHERE university_id = ? OR email = ? LIMIT 1");
            mysqli_stmt_bind_param($dup, 'ss', $university_id, $email);
            mysqli_stmt_execute($dup);
            $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($dup));

            if ($existing) {
                if (strcasecmp($existing['email'], $email) === 0) {
                    $errors[] = 'An account with this email already exists.';
                }
                if (strcasecmp($existing['university_id'], $university_id) === 0) {
                    $errors[] = 'An account with this University ID already exists.';
                }
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'student'; // Public registration only creates student accounts
                $ins = mysqli_prepare($conn, "INSERT INTO users (university_id, full_name, email, password_hash, department, role) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, 'ssssss', $university_id, $full_name, $email, $hash, $department, $role);
                mysqli_stmt_execute($ins);

                $new_id = (int)mysqli_insert_id($conn);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id'       => $new_id,
                    'university_id' => $university_id,
                    'full_name'     => $full_name,
                    'email'         => $email,
                    'department'    => $department,
                    'role'          => 'student',
                ];
                set_message('success', 'Student account created successfully. You can now register for events.');
                redirect_to('/index.php');
            }
        }
    }
}

$page_title = 'Student Sign Up';
$active_nav = 'register';
require __DIR__ . '/../includes/header.php';
?>

<div class="card form-card-wide">
    <h1>Create Student Account</h1>
    <p class="muted small">Register once to book seats and manage your campus event schedule.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= clean($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= clean(page_url('/register.php')) ?>">
        <?= csrf_input() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="university_id">ULAB Student ID</label>
                <input type="text" id="university_id" name="university_id" value="<?= clean($university_id) ?>"
                       placeholder="e.g. 231014042" maxlength="30" required>
            </div>

            <div class="form-group">
                <label for="department">Department</label>
                <select id="department" name="department" required>
                    <option value="">Choose department...</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= clean($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>>
                            <?= clean($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?= clean($full_name) ?>" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="email">ULAB Email</label>
            <input type="email" id="email" name="email" value="<?= clean($email) ?>" placeholder="student@ulab.edu.bd" maxlength="150" required>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" required>
                <div class="form-hint">Minimum 8 characters.</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
            </div>
        </div>

        <div class="alert alert-info small">
            <strong>Privacy Notice:</strong> Your name, University ID, department, and email are used solely by event coordinators for seat reservations and check-in.
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="small text-center muted" style="margin-top:16px; margin-bottom:0;">
        Already have an account? <a href="<?= clean(page_url('/login.php')) ?>"><strong>Sign in here</strong></a>
    </p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
