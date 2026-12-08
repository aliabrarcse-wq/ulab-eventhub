<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$event_id = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);

$ev_stmt = mysqli_prepare($conn, "SELECT e.*, COUNT(CASE WHEN r.status = 'registered' THEN 1 END) AS registered_count
                                  FROM events e
                                  LEFT JOIN registrations r ON r.event_id = e.event_id
                                  WHERE e.event_id = ?
                                  GROUP BY e.event_id
                                  LIMIT 1");
mysqli_stmt_bind_param($ev_stmt, 'i', $event_id);
mysqli_stmt_execute($ev_stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($ev_stmt));

if (!$event) {
    set_message('error', 'Event not found.');
    redirect_to('/admin/events.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_message('error', 'Security verification failed. Please try again.');
        redirect_to('/admin/attendees.php?event_id=' . $event_id);
    }

    $action = $_POST['action'] ?? '';
    $reg_id = (int)($_POST['registration_id'] ?? 0);

    if ($action === 'cancel_attendee' && $reg_id > 0) {
        $upd = mysqli_prepare($conn, "UPDATE registrations SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP WHERE registration_id = ? AND event_id = ? AND status = 'registered'");
        mysqli_stmt_bind_param($upd, 'ii', $reg_id, $event_id);
        mysqli_stmt_execute($upd);
        if (mysqli_stmt_affected_rows($upd) > 0) {
            set_message('info', 'Attendee registration cancelled by administrator.');
        } else {
            set_message('error', 'Registration could not be cancelled.');
        }
    }
    redirect_to('/admin/attendees.php?event_id=' . $event_id);
}

$att_stmt = mysqli_prepare($conn, "SELECT r.registration_id, r.status, r.notes, r.registered_at,
                                          u.university_id, u.full_name, u.email, u.department
                                   FROM registrations r
                                   INNER JOIN users u ON u.user_id = r.user_id
                                   WHERE r.event_id = ?
                                   ORDER BY r.status ASC, r.registered_at ASC");
mysqli_stmt_bind_param($att_stmt, 'i', $event_id);
mysqli_stmt_execute($att_stmt);
$att_res = mysqli_stmt_get_result($att_stmt);
$attendees = [];
while ($row = mysqli_fetch_assoc($att_res)) {
    $attendees[] = $row;
}

// Export active registered students as CSV
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="event-' . $event_id . '-attendees.csv"');

    $out = fopen('php://output', 'wb');
    fputcsv($out, ['University ID', 'Full Name', 'Email', 'Department', 'Status', 'Notes', 'Registered At']);
    foreach ($attendees as $row) {
        if ($row['status'] !== 'registered') {
            continue;
        }
        $safe_notes = (string)($row['notes'] ?? '');
        if ($safe_notes !== '' && in_array($safe_notes[0], ['=', '+', '-', '@'], true)) {
            $safe_notes = "'" . $safe_notes;
        }
        fputcsv($out, [
            $row['university_id'],
            $row['full_name'],
            $row['email'],
            $row['department'],
            $row['status'],
            $safe_notes,
            $row['registered_at'],
        ]);
    }
    fclose($out);
    exit;
}

$seats_left = max(0, (int)$event['capacity'] - (int)$event['registered_count']);
$page_title = 'Attendee Roster';
$active_nav = 'admin-events';
require __DIR__ . '/../../includes/header.php';
?>

<div class="breadcrumb">
    <a href="<?= clean(page_url('/admin/dashboard.php')) ?>">Admin Dashboard</a> &rsaquo;
    <a href="<?= clean(page_url('/admin/events.php')) ?>">Manage Events</a> &rsaquo;
    Attendee Roster
</div>

<div class="page-header">
    <div>
        <h1><?= clean($event['title']) ?></h1>
        <p class="muted">
            <?= clean(format_date($event['event_date'])) ?> &bull;
            <?= clean(format_time_range($event['start_time'], $event['end_time'])) ?> &bull;
            <?= clean($event['venue']) ?>
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= clean(page_url('/admin/attendees.php?event_id=' . $event_id . '&export=csv')) ?>" class="btn btn-primary">Export Active CSV</a>
        <a href="<?= clean(page_url('/admin/edit_event.php?id=' . $event_id)) ?>" class="btn btn-outline">Edit Event</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-box" style="border-left-color: var(--success);">
        <div class="small muted">Active Registered</div>
        <div class="stat-number" style="color: var(--success);"><?= clean((string)$event['registered_count']) ?> / <?= clean((string)$event['capacity']) ?></div>
    </div>
    <div class="stat-box">
        <div class="small muted">Seats Remaining</div>
        <div class="stat-number"><?= clean((string)$seats_left) ?></div>
    </div>
    <div class="stat-box" style="border-left-color: var(--amber);">
        <div class="small muted">Total Records</div>
        <div class="stat-number" style="color: var(--amber);"><?= clean((string)count($attendees)) ?></div>
    </div>
</div>

<section class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>University ID</th>
                    <th>Student Name</th>
                    <th>Department</th>
                    <th>Email</th>
                    <th>Notes</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($attendees)): ?>
                    <tr>
                        <td colspan="7" class="text-center muted">No registrations recorded for this event yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($attendees as $row): ?>
                        <tr>
                            <td class="small"><strong><?= clean($row['university_id']) ?></strong></td>
                            <td><strong><?= clean($row['full_name']) ?></strong></td>
                            <td class="small"><?= clean($row['department']) ?></td>
                            <td class="small"><?= clean($row['email']) ?></td>
                            <td class="small muted"><?= clean($row['notes'] ?: '-') ?></td>
                            <td>
                                <span class="badge badge-<?= $row['status'] === 'registered' ? 'success' : 'danger' ?>">
                                    <?= clean(ucfirst($row['status'])) ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <?php if ($row['status'] === 'registered'): ?>
                                    <form method="post" action="<?= clean(page_url('/admin/attendees.php?event_id=' . $event_id)) ?>" class="inline-form">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="cancel_attendee">
                                        <input type="hidden" name="registration_id" value="<?= clean((string)$row['registration_id']) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small muted">Cancelled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
