<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$event_id = (int)($_GET['id'] ?? $_POST['event_id'] ?? 0);

// Fetch event with category, organizer, and active registration count
$sql = "SELECT e.*, c.name AS category_name, c.badge_color, u.full_name AS organizer_name,
               COUNT(CASE WHEN r.status = 'registered' THEN 1 END) AS registered_count
        FROM events e
        INNER JOIN categories c ON c.category_id = e.category_id
        INNER JOIN users u ON u.user_id = e.created_by
        LEFT JOIN registrations r ON r.event_id = e.event_id
        WHERE e.event_id = ?
        GROUP BY e.event_id
        LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $event_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($res);

if (!$event || ($event['status'] === 'draft' && !is_admin())) {
    http_response_code(404);
    $page_title = 'Event Not Found';
    $active_nav = 'events';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="card text-center">';
    echo '<h1>Event Not Found</h1>';
    echo '<p class="muted">This campus event does not exist or is not publicly available.</p>';
    echo '<p><a href="' . clean(page_url('/index.php')) . '" class="btn btn-primary">Back to Upcoming Events</a></p>';
    echo '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$user = current_user();
$existing_reg = null;
if ($user !== null) {
    $uid = (int)$user['user_id'];
    $r_stmt = mysqli_prepare($conn, "SELECT * FROM registrations WHERE event_id = ? AND user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($r_stmt, 'ii', $event_id, $uid);
    mysqli_stmt_execute($r_stmt);
    $existing_reg = mysqli_fetch_assoc(mysqli_stmt_get_result($r_stmt));
}

// Handle POST registration or cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    if (!verify_csrf_token()) {
        set_message('error', 'Security verification failed. Please try again.');
        redirect_to('/event.php?id=' . $event_id);
    }

    $action = $_POST['action'] ?? '';
    $uid = (int)$user['user_id'];

    if ($action === 'register') {
        $notes = trim($_POST['notes'] ?? '');
        if (mb_strlen($notes) > 255) {
            set_message('error', 'Notes must be 255 characters or fewer.');
            redirect_to('/event.php?id=' . $event_id);
        }

        // Use a transaction + row lock so simultaneous clicks cannot exceed capacity
        mysqli_begin_transaction($conn);
        try {
            $lock_stmt = mysqli_prepare($conn, "SELECT event_id, title, status, event_date, start_time, capacity FROM events WHERE event_id = ? FOR UPDATE");
            mysqli_stmt_bind_param($lock_stmt, 'i', $event_id);
            mysqli_stmt_execute($lock_stmt);
            $locked_event = mysqli_fetch_assoc(mysqli_stmt_get_result($lock_stmt));

            if (!$locked_event || !is_event_open($locked_event)) {
                mysqli_rollback($conn);
                set_message('error', 'Registration is closed for this event.');
                redirect_to('/event.php?id=' . $event_id);
            }

            $chk_stmt = mysqli_prepare($conn, "SELECT registration_id, status FROM registrations WHERE event_id = ? AND user_id = ? FOR UPDATE");
            mysqli_stmt_bind_param($chk_stmt, 'ii', $event_id, $uid);
            mysqli_stmt_execute($chk_stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_stmt));

            if ($row && $row['status'] === 'registered') {
                mysqli_rollback($conn);
                set_message('error', 'You are already registered for this event.');
                redirect_to('/event.php?id=' . $event_id);
            }

            $cnt_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM registrations WHERE event_id = ? AND status = 'registered'");
            mysqli_stmt_bind_param($cnt_stmt, 'i', $event_id);
            mysqli_stmt_execute($cnt_stmt);
            $active_count = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cnt_stmt))['cnt'] ?? 0);

            if ($active_count >= (int)$locked_event['capacity']) {
                mysqli_rollback($conn);
                set_message('error', 'Sorry, all seats for this event have been filled.');
                redirect_to('/event.php?id=' . $event_id);
            }

            $notes_val = $notes !== '' ? $notes : null;
            if ($row) {
                $reg_id = (int)$row['registration_id'];
                $upd = mysqli_prepare($conn, "UPDATE registrations SET status = 'registered', notes = ?, registered_at = CURRENT_TIMESTAMP, cancelled_at = NULL WHERE registration_id = ?");
                mysqli_stmt_bind_param($upd, 'si', $notes_val, $reg_id);
                mysqli_stmt_execute($upd);
            } else {
                $ins = mysqli_prepare($conn, "INSERT INTO registrations (event_id, user_id, status, notes) VALUES (?, ?, 'registered', ?)");
                mysqli_stmt_bind_param($ins, 'iis', $event_id, $uid, $notes_val);
                mysqli_stmt_execute($ins);
            }

            mysqli_commit($conn);
            set_message('success', 'Registration confirmed for "' . $locked_event['title'] . '".');
            redirect_to('/my-registrations.php');
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            set_message('error', 'Could not complete registration. Please try again.');
            redirect_to('/event.php?id=' . $event_id);
        }
    } elseif ($action === 'cancel') {
        $reg_id = (int)($_POST['registration_id'] ?? 0);
        $upd = mysqli_prepare($conn, "UPDATE registrations SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP WHERE registration_id = ? AND user_id = ? AND status = 'registered'");
        mysqli_stmt_bind_param($upd, 'ii', $reg_id, $uid);
        mysqli_stmt_execute($upd);
        if (mysqli_stmt_affected_rows($upd) > 0) {
            set_message('info', 'Your registration has been cancelled and your seat has been released.');
        } else {
            set_message('error', 'Unable to cancel registration.');
        }
        redirect_to('/event.php?id=' . $event_id);
    }
}

$capacity = (int)$event['capacity'];
$registered_count = (int)$event['registered_count'];
$seats_remaining = max(0, $capacity - $registered_count);
$fill_pct = $capacity > 0 ? min(100, (int)round(($registered_count / $capacity) * 100)) : 100;
$is_open = is_event_open($event);
$is_registered = $existing_reg && $existing_reg['status'] === 'registered';
$was_cancelled = $existing_reg && $existing_reg['status'] === 'cancelled';
$ask_cancel_confirm = isset($_GET['confirm_cancel']) && $is_registered && $is_open;

$page_title = $event['title'];
$active_nav = 'events';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb">
    <a href="<?= clean(page_url('/index.php')) ?>">Upcoming Events</a> &rsaquo; <?= clean($event['title']) ?>
</div>

<div class="detail-layout">
    <article class="card">
        <div class="btn-row" style="margin-bottom:10px;">
            <span class="badge badge-<?= clean($event['badge_color']) ?>"><?= clean($event['category_name']) ?></span>
            <span class="badge badge-<?= $event['status'] === 'upcoming' ? 'success' : ($event['status'] === 'cancelled' ? 'danger' : 'info') ?>">
                <?= clean(ucfirst($event['status'])) ?>
            </span>
        </div>

        <h1><?= clean($event['title']) ?></h1>

        <div class="info-grid">
            <div>
                <div class="small muted">Date</div>
                <strong><?= clean(format_date($event['event_date'])) ?></strong>
            </div>
            <div>
                <div class="small muted">Time</div>
                <strong><?= clean(format_time_range($event['start_time'], $event['end_time'])) ?></strong>
            </div>
            <div>
                <div class="small muted">Campus Venue</div>
                <strong><?= clean($event['venue']) ?></strong>
            </div>
            <div>
                <div class="small muted">Coordinator</div>
                <strong><?= clean($event['organizer_name']) ?></strong>
            </div>
        </div>

        <h2>About This Event</h2>
        <p style="white-space: pre-line; margin-bottom: 0;"><?= clean($event['description']) ?></p>
    </article>

    <aside class="card">
        <h2>Registration Summary</h2>
        <div class="small" style="display:flex; justify-content:space-between;">
            <span class="muted">Registered</span>
            <strong><?= clean((string)$registered_count) ?> / <?= clean((string)$capacity) ?> seats</strong>
        </div>
        <div class="progress-track">
            <div class="progress-fill <?= $seats_remaining === 0 ? 'full' : '' ?>" style="width: <?= clean((string)$fill_pct) ?>%;"></div>
        </div>
        <p class="small" style="font-weight:700; color: <?= $seats_remaining > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
            <?= $seats_remaining > 0
                ? clean((string)$seats_remaining) . ' seats currently available'
                : 'Event is at full capacity' ?>
        </p>

        <?php if ($user === null): ?>
            <p class="small muted">Sign in with your student account to reserve a seat.</p>
            <div class="btn-row">
                <a href="<?= clean(page_url('/login.php')) ?>" class="btn btn-primary btn-block">Sign In to Register</a>
                <a href="<?= clean(page_url('/register.php')) ?>" class="btn btn-outline btn-block">Create Student Account</a>
            </div>
        <?php elseif ($is_registered): ?>
            <div class="alert alert-success">You hold an active seat reservation for this event.</div>
            <?php if (!empty($existing_reg['notes'])): ?>
                <p class="small muted"><strong>Your note:</strong> <?= clean($existing_reg['notes']) ?></p>
            <?php endif; ?>

            <?php if ($ask_cancel_confirm): ?>
                <div class="confirm-box">
                    <p style="margin-top:0;"><strong>Confirm Cancellation?</strong> Your seat will be released to other students.</p>
                    <form method="post" action="<?= clean(page_url('/event.php?id=' . $event_id)) ?>" class="btn-row">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="registration_id" value="<?= clean((string)$existing_reg['registration_id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Yes, Cancel Seat</button>
                        <a href="<?= clean(page_url('/event.php?id=' . $event_id)) ?>" class="btn btn-outline btn-sm">Keep Seat</a>
                    </form>
                </div>
            <?php elseif ($is_open): ?>
                <a href="<?= clean(page_url('/event.php?id=' . $event_id . '&confirm_cancel=1')) ?>"
                   class="btn btn-outline-danger btn-block">Cancel My Registration</a>
            <?php endif; ?>
        <?php elseif (!$is_open): ?>
            <div class="alert alert-info">Registration is closed because this event is <?= clean($event['status']) ?> or has started.</div>
        <?php elseif ($seats_remaining === 0): ?>
            <div class="alert alert-error">This event is currently full. Check back later in case a seat opens up.</div>
        <?php else: ?>
            <?php if ($was_cancelled): ?>
                <div class="alert alert-info">You previously cancelled this event. You can re-register while seats remain.</div>
            <?php endif; ?>

            <form method="post" action="<?= clean(page_url('/event.php?id=' . $event_id)) ?>">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="register">

                <div class="form-group">
                    <label for="notes">Optional Note for Organizer</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="255"
                              placeholder="Accessibility request, team name, or question..."></textarea>
                    <div class="form-hint">Maximum 255 characters.</div>
                </div>

                <button type="submit" class="btn btn-amber btn-block">
                    <?= $was_cancelled ? 'Re-Register for Event' : 'Register Now' ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if (is_admin()): ?>
            <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
            <div class="btn-row">
                <a href="<?= clean(page_url('/admin/edit_event.php?id=' . $event_id)) ?>" class="btn btn-outline btn-sm">Edit Event</a>
                <a href="<?= clean(page_url('/admin/attendees.php?event_id=' . $event_id)) ?>" class="btn btn-outline btn-sm">View Roster</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
