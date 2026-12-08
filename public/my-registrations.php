<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user = current_user();
$uid = (int)$user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_message('error', 'Security verification failed. Please try again.');
        redirect_to('/my-registrations.php');
    }

    $action = $_POST['action'] ?? '';
    $reg_id = (int)($_POST['registration_id'] ?? 0);

    if ($action === 'cancel' && $reg_id > 0) {
        $upd = mysqli_prepare($conn, "UPDATE registrations SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP WHERE registration_id = ? AND user_id = ? AND status = 'registered'");
        mysqli_stmt_bind_param($upd, 'ii', $reg_id, $uid);
        mysqli_stmt_execute($upd);
        if (mysqli_stmt_affected_rows($upd) > 0) {
            set_message('info', 'Registration cancelled. Your seat is now available to other students.');
        } else {
            set_message('error', 'Unable to cancel that registration.');
        }
    } elseif ($action === 'delete_cancelled' && $reg_id > 0) {
        $del = mysqli_prepare($conn, "DELETE FROM registrations WHERE registration_id = ? AND user_id = ? AND status = 'cancelled'");
        mysqli_stmt_bind_param($del, 'ii', $reg_id, $uid);
        mysqli_stmt_execute($del);
        if (mysqli_stmt_affected_rows($del) > 0) {
            set_message('success', 'Cancelled registration record removed from your history.');
        } else {
            set_message('error', 'Only cancelled registrations belonging to your account can be removed.');
        }
    }

    redirect_to('/my-registrations.php');
}

$sql = "SELECT r.registration_id, r.status AS registration_status, r.notes,
               e.event_id, e.title, e.venue, e.event_date, e.start_time, e.end_time, e.status AS event_status,
               c.name AS category_name, c.badge_color
        FROM registrations r
        INNER JOIN events e ON e.event_id = r.event_id
        INNER JOIN categories c ON c.category_id = e.category_id
        WHERE r.user_id = ?
        ORDER BY e.event_date DESC, e.start_time DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$active_upcoming = [];
$past_closed = [];
$cancelled = [];

while ($row = mysqli_fetch_assoc($res)) {
    if ($row['registration_status'] === 'cancelled') {
        $cancelled[] = $row;
    } elseif (is_event_open([
        'status'     => $row['event_status'],
        'event_date' => $row['event_date'],
        'start_time' => $row['start_time'],
    ])) {
        $active_upcoming[] = $row;
    } else {
        $past_closed[] = $row;
    }
}

$confirm_cancel_id = (int)($_GET['confirm_cancel'] ?? 0);
$confirm_delete_id = (int)($_GET['confirm_delete'] ?? 0);

$page_title = 'My Registrations';
$active_nav = 'registrations';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Event Registrations</h1>
        <p class="muted">View your reserved seats, cancel upcoming plans, or clean up cancelled records.</p>
    </div>
    <a href="<?= clean(page_url('/index.php')) ?>" class="btn btn-primary">Browse Upcoming Events</a>
</div>

<?php if ($confirm_cancel_id > 0): ?>
    <div class="confirm-box">
        <strong>Cancel Registration?</strong> Confirm releasing your seat for this upcoming event.
        <form method="post" action="<?= clean(page_url('/my-registrations.php')) ?>" class="btn-row" style="margin-top:10px;">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="registration_id" value="<?= clean((string)$confirm_cancel_id) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Yes, Cancel Registration</button>
            <a href="<?= clean(page_url('/my-registrations.php')) ?>" class="btn btn-outline btn-sm">Keep Seat</a>
        </form>
    </div>
<?php endif; ?>

<?php if ($confirm_delete_id > 0): ?>
    <div class="confirm-box">
        <strong>Remove Cancelled Record?</strong> This permanently deletes the cancelled history entry from the database.
        <form method="post" action="<?= clean(page_url('/my-registrations.php')) ?>" class="btn-row" style="margin-top:10px;">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="delete_cancelled">
            <input type="hidden" name="registration_id" value="<?= clean((string)$confirm_delete_id) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Yes, Delete Record</button>
            <a href="<?= clean(page_url('/my-registrations.php')) ?>" class="btn btn-outline btn-sm">Go Back</a>
        </form>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Active Upcoming Registrations (<?= clean((string)count($active_upcoming)) ?>)</h2>
    <?php if (empty($active_upcoming)): ?>
        <p class="muted" style="margin-bottom:0;">
            You have no active upcoming event registrations.
            <a href="<?= clean(page_url('/index.php')) ?>">Explore upcoming campus events</a>.
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date &amp; Time</th>
                        <th>Venue</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($active_upcoming as $reg): ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?= clean($reg['badge_color']) ?>"><?= clean($reg['category_name']) ?></span><br>
                                <a href="<?= clean(page_url('/event.php?id=' . (int)$reg['event_id'])) ?>">
                                    <strong><?= clean($reg['title']) ?></strong>
                                </a>
                                <?php if (!empty($reg['notes'])): ?>
                                    <div class="small muted">Note: <?= clean($reg['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= clean(format_date($reg['event_date'])) ?></div>
                                <div class="muted"><?= clean(format_time_range($reg['start_time'], $reg['end_time'])) ?></div>
                            </td>
                            <td class="small"><?= clean($reg['venue']) ?></td>
                            <td><span class="badge badge-success">Registered</span></td>
                            <td class="text-right">
                                <a href="<?= clean(page_url('/my-registrations.php?confirm_cancel=' . (int)$reg['registration_id'])) ?>"
                                   class="btn btn-outline-danger btn-sm">Cancel</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($past_closed)): ?>
    <section class="card">
        <h2>Past &amp; Completed Events (<?= clean((string)count($past_closed)) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Venue</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($past_closed as $reg): ?>
                        <tr>
                            <td>
                                <a href="<?= clean(page_url('/event.php?id=' . (int)$reg['event_id'])) ?>">
                                    <strong><?= clean($reg['title']) ?></strong>
                                </a>
                            </td>
                            <td class="small"><?= clean(format_date($reg['event_date'])) ?></td>
                            <td class="small"><?= clean($reg['venue']) ?></td>
                            <td><span class="badge badge-info"><?= clean(ucfirst($reg['event_status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($cancelled)): ?>
    <section class="card">
        <h2>Cancelled Registrations (<?= clean((string)count($cancelled)) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Scheduled Date</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cancelled as $reg): ?>
                        <tr>
                            <td>
                                <a href="<?= clean(page_url('/event.php?id=' . (int)$reg['event_id'])) ?>">
                                    <strong><?= clean($reg['title']) ?></strong>
                                </a>
                            </td>
                            <td class="small"><?= clean(format_date($reg['event_date'])) ?></td>
                            <td><span class="badge badge-danger">Cancelled</span></td>
                            <td class="text-right">
                                <a href="<?= clean(page_url('/event.php?id=' . (int)$reg['event_id'])) ?>" class="btn btn-outline btn-sm">View</a>
                                <a href="<?= clean(page_url('/my-registrations.php?confirm_delete=' . (int)$reg['registration_id'])) ?>"
                                   class="btn btn-outline-danger btn-sm">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
