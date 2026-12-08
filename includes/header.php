<?php
$user = current_user();
$flash = get_message();
$title_text = !empty($page_title) ? $page_title . ' | ULAB EventHub' : 'ULAB EventHub – University of Liberal Arts Bangladesh';
$active_nav = $active_nav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($title_text) ?></title>
    <link rel="stylesheet" href="<?= clean(page_url('/assets/css/style.css')) ?>">
</head>
<body>

<header class="site-header">
    <div class="container nav-row">
        <a class="brand" href="<?= clean(page_url('/index.php')) ?>">
            <span class="ulab-logo-pill">
                <img src="<?= clean(page_url('/assets/images/ulab-logo.svg')) ?>" alt="ULAB" class="ulab-logo-img">
            </span>
            <span>EventHub</span>
        </a>

        <nav class="main-nav" aria-label="Primary navigation">
            <a href="<?= clean(page_url('/index.php')) ?>"
               class="<?= $active_nav === 'events' ? 'active' : '' ?>">Upcoming Events</a>

            <?php if (is_logged_in()): ?>
                <a href="<?= clean(page_url('/my-registrations.php')) ?>"
                   class="<?= $active_nav === 'registrations' ? 'active' : '' ?>">My Registrations</a>
                <a href="<?= clean(page_url('/profile.php')) ?>"
                   class="<?= $active_nav === 'profile' ? 'active' : '' ?>">Profile</a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
                <a href="<?= clean(page_url('/admin/dashboard.php')) ?>"
                   class="<?= $active_nav === 'admin-dashboard' ? 'active' : '' ?>">Admin Dashboard</a>
                <a href="<?= clean(page_url('/admin/events.php')) ?>"
                   class="<?= $active_nav === 'admin-events' ? 'active' : '' ?>">Manage Events</a>
                <a href="<?= clean(page_url('/admin/categories.php')) ?>"
                   class="<?= $active_nav === 'admin-categories' ? 'active' : '' ?>">Categories</a>
            <?php endif; ?>
        </nav>

        <div class="nav-auth">
            <?php if ($user !== null): ?>
                <span class="user-pill">
                    <?= clean(ucfirst($user['role'])) ?>: <?= clean($user['full_name']) ?>
                </span>
                <form method="post" action="<?= clean(page_url('/logout.php')) ?>" class="inline-form">
                    <?= csrf_input() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light">Sign Out</button>
                </form>
            <?php else: ?>
                <a href="<?= clean(page_url('/login.php')) ?>"
                   class="nav-link-plain <?= $active_nav === 'login' ? 'active' : '' ?>">Sign In</a>
                <a href="<?= clean(page_url('/register.php')) ?>" class="btn btn-sm btn-amber">Student Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="site-main">
    <div class="container">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= clean($flash['type']) ?>" role="alert">
                <?= clean($flash['text']) ?>
            </div>
        <?php endif; ?>
