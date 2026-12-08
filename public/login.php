<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect_to(is_admin() ? '/admin/dashboard.php' : '/index.php');
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid university email address.';
        }
        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = mysqli_prepare($conn, "SELECT user_id, university_id, full_name, email, password_hash, department, role FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $user_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if ($user_row && password_verify($password, $user_row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id'       => (int)$user_row['user_id'],
                    'university_id' => $user_row['university_id'],
                    'full_name'     => $user_row['full_name'],
                    'email'         => $user_row['email'],
                    'department'    => $user_row['department'],
                    'role'          => $user_row['role'],
                ];
                set_message('success', 'Welcome back, ' . $user_row['full_name'] . '.');
                redirect_to($user_row['role'] === 'admin' ? '/admin/dashboard.php' : '/index.php');
            }

            $errors[] = 'Invalid email address or password.';
        }
    }
}

$page_title = 'Sign In';
$active_nav = 'login';
require __DIR__ . '/../includes/header.php';
?>

<div class="card form-card">
    <h1>Sign In to ULAB EventHub</h1>
    <p class="muted small">Access your ULAB campus event registrations or coordinator portal.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= clean($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= clean(page_url('/login.php')) ?>">
        <?= csrf_input() ?>

        <div class="form-group">
            <label for="email">ULAB Email</label>
            <input type="email" id="email" name="email" value="<?= clean($email) ?>"
                   placeholder="name@ulab.edu.bd" required autofocus>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <p class="small text-center muted" style="margin-top:16px; margin-bottom:0;">
        New ULAB student?
        <a href="<?= clean(page_url('/register.php')) ?>"><strong>Create a student account</strong></a>
    </p>
</div>

<div class="card form-card small muted">
    <strong style="color:var(--navy);">Demo Lab Accounts (Seeded):</strong><br>
    Student: <code>ayesha.rahman@ulab.edu.bd</code> / <code>Student@2026</code><br>
    Admin: <code>admin@ulab.edu.bd</code> / <code>Admin@2026</code>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
