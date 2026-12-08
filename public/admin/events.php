<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

// Handle Delete Event (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_message('error', 'Security verification failed. Please try again.');
        redirect_to('/admin/events.php');
    }

    $action = $_POST['action'] ?? '';
    $event_id = (int)($_POST['event_id'] ?? 0);

    if ($action === 'delete' && $event_id > 0) {
        $del = mysqli_prepare($conn, "DELETE FROM events WHERE event_id = ?");
        mysqli_stmt_bind_param($del, 'i', $event_id);
        mysqli_stmt_execute($del);
        if (mysqli_stmt_affected_rows($del) > 0) {
            set_message('success', 'Event deleted permanently.');
        } else {
            set_message('error', 'Event not found or already deleted.');
        }
    }
    redirect_to('/admin/events.php');
}

$status_filter = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$where = [];
$types = '';
$params = [];

if (in_array($status_filter, ['draft', 'upcoming', 'cancelled', 'completed'], true)) {
    $where[] = 'e.status = ?';
    $types .= 's';
    $params[] = $status_filter;
} else {
    $status_filter = '';
}

if ($search !== '') {
    $where[] = '(e.title LIKE ? OR e.venue LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT e.*, c.name AS category_name, c.badge_color,
               COUNT(CASE WHEN r.status = 'registered' THEN 1 END) AS registered_count
        FROM events e
        INNER JOIN categories c ON c.category_id = e.category_id
        LEFT JOIN registrations r ON r.event_id = e.event_id
        $where_sql
        GROUP BY e.event_id
        ORDER BY e.event_date DESC, e.start_time ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$events = [];
while ($row = mysqli_fetch_assoc($res)) {
    $events[] = $row;
}

// Check if user requested confirmation to delete a specific event
$confirm_delete_id = (int)($_GET['confirm_delete'] ?? 0);
$confirm_event = null;
if ($confirm_delete_id > 0) {
    foreach ($events as $ev) {
        if ((int)$ev['event_id'] === $confirm_delete_id) {
            $confirm_event = $ev;
            break;
        }
    }
}

$page_title = 'Manage Events';
$active_nav = 'admin-events';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Campus Events</h1>
        <p class="muted">Create, edit, cancel, or remove campus events.</p>
    </div>
    <a href="<?= clean(page_url('/admin/add_event.php')) ?>" class="btn btn-amber">+ Create New Event</a>
</div>

<?php if ($confirm_event !== null): ?>
    <div class="confirm-box">
        <strong>Delete "<?= clean($confirm_event['title']) ?>"?</strong>
        <?php if ((int)$confirm_event['registered_count'] > 0): ?>
            Warning: <?= clean((string)$confirm_event['registered_count']) ?> active student registration(s) will also be deleted.
        <?php else: ?>
            This action permanently removes the event from the database.
        <?php endif; ?>
        <form method="post" action="<?= clean(page_url('/admin/events.php')) ?>" class="btn-row" style="margin-top:10px;">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="event_id" value="<?= clean((string)$confirm_delete_id) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Yes, Delete Event</button>
            <a href="<?= clean(page_url('/admin/events.php')) ?>" class="btn btn-outline btn-sm">Cancel</a>
        </form>
    </div>
<?php endif; ?>

<section class="card">
    <form method="get" action="<?= clean(page_url('/admin/events.php')) ?>" class="filter-form" style="grid-template-columns: 2fr 1.2fr auto;">
        <div class="form-group" style="margin-bottom:0;">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= clean($search) ?>" placeholder="Title or venue...">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['upcoming', 'draft', 'completed', 'cancelled'] as $st): ?>
                    <option value="<?= clean($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= clean(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Apply</button>
            <?php if ($status_filter !== '' || $search !== ''): ?>
                <a href="<?= clean(page_url('/admin/events.php')) ?>" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Schedule</th>
                    <th>Venue</th>
                    <th>Seats</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="6" class="text-center muted">No events match your criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?= clean($ev['badge_color']) ?>"><?= clean($ev['category_name']) ?></span><br>
                                <a href="<?= clean(page_url('/event.php?id=' . (int)$ev['event_id'])) ?>">
                                    <strong><?= clean($ev['title']) ?></strong>
                                </a>
                            </td>
                            <td class="small">
                                <div><?= clean(format_date($ev['event_date'])) ?></div>
                                <div class="muted"><?= clean(format_time_range($ev['start_time'], $ev['end_time'])) ?></div>
                            </td>
                            <td class="small"><?= clean($ev['venue']) ?></td>
                            <td class="small"><strong><?= clean((string)$ev['registered_count']) ?> / <?= clean((string)$ev['capacity']) ?></strong></td>
                            <td>
                                <span class="badge badge-<?= $ev['status'] === 'upcoming' ? 'success' : ($ev['status'] === 'cancelled' ? 'danger' : ($ev['status'] === 'draft' ? 'secondary' : 'info')) ?>">
                                    <?= clean(ucfirst($ev['status'])) ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="<?= clean(page_url('/admin/attendees.php?event_id=' . (int)$ev['event_id'])) ?>" class="btn btn-outline btn-sm">Roster</a>
                                <a href="<?= clean(page_url('/admin/edit_event.php?id=' . (int)$ev['event_id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                <a href="<?= clean(page_url('/admin/events.php?confirm_delete=' . (int)$ev['event_id'])) ?>" class="btn btn-outline-danger btn-sm">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
