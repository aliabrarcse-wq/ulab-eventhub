<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$user = current_user();
$categories = [];
$cat_res = mysqli_query($conn, "SELECT category_id, name FROM categories ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($cat_res)) {
    $categories[] = $row;
}

$form = [
    'title'       => '',
    'category_id' => '',
    'venue'       => '',
    'event_date'  => date('Y-m-d', strtotime('+3 days')),
    'start_time'  => '14:00',
    'end_time'    => '16:00',
    'capacity'    => '50',
    'status'      => 'upcoming',
    'description' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Security verification failed. Please try again.';
    } else {
        foreach (array_keys($form) as $field) {
            $form[$field] = trim($_POST[$field] ?? '');
        }
        $errors = validate_event_fields($conn, $form);

        if (empty($errors)) {
            $cat_id = (int)$form['category_id'];
            $uid = (int)$user['user_id'];
            $cap = (int)$form['capacity'];
            $start_sql = $form['start_time'] . ':00';
            $end_sql = $form['end_time'] . ':00';

            $ins = mysqli_prepare(
                $conn,
                "INSERT INTO events (category_id, created_by, title, description, venue, event_date, start_time, end_time, capacity, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $ins,
                'iissssssis',
                $cat_id,
                $uid,
                $form['title'],
                $form['description'],
                $form['venue'],
                $form['event_date'],
                $start_sql,
                $end_sql,
                $cap,
                $form['status']
            );
            mysqli_stmt_execute($ins);

            set_message('success', 'Event "' . $form['title'] . '" created successfully.');
            redirect_to('/admin/events.php');
        }
    }
}

$page_title = 'Create Event';
$active_nav = 'admin-events';
require __DIR__ . '/../../includes/header.php';
?>

<div class="breadcrumb">
    <a href="<?= clean(page_url('/admin/dashboard.php')) ?>">Admin Dashboard</a> &rsaquo;
    <a href="<?= clean(page_url('/admin/events.php')) ?>">Manage Events</a> &rsaquo;
    Create Event
</div>

<div class="card form-card-wide">
    <h1>Create New Event</h1>
    <p class="muted small">Publish a new campus event or save it as a draft.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= clean($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= clean(page_url('/admin/add_event.php')) ?>">
        <?= csrf_input() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="title">Event Title</label>
                <input type="text" id="title" name="title" value="<?= clean($form['title']) ?>" maxlength="150" required>
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= clean((string)$cat['category_id']) ?>"
                                <?= (string)$cat['category_id'] === $form['category_id'] ? 'selected' : '' ?>>
                            <?= clean($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="venue">Campus Venue</label>
                <input type="text" id="venue" name="venue" value="<?= clean($form['venue']) ?>" maxlength="120" required>
            </div>

            <div class="form-group">
                <label for="capacity">Capacity (Seats)</label>
                <input type="number" id="capacity" name="capacity" value="<?= clean($form['capacity']) ?>" min="1" max="10000" required>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="event_date">Event Date</label>
                <input type="date" id="event_date" name="event_date" value="<?= clean($form['event_date']) ?>" required>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <?php foreach (['upcoming', 'draft', 'completed', 'cancelled'] as $st): ?>
                        <option value="<?= clean($st) ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= clean(ucfirst($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="start_time">Start Time</label>
                <input type="time" id="start_time" name="start_time" value="<?= clean($form['start_time']) ?>" required>
            </div>

            <div class="form-group">
                <label for="end_time">End Time</label>
                <input type="time" id="end_time" name="end_time" value="<?= clean($form['end_time']) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Event Description</label>
            <textarea id="description" name="description" rows="5" minlength="15" required><?= clean($form['description']) ?></textarea>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Create Event</button>
            <a href="<?= clean(page_url('/admin/events.php')) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
