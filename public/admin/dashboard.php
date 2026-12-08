<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

// Summary statistics for admin dashboard
$stats_sql = "SELECT
    (SELECT COUNT(*) FROM events WHERE status = 'upcoming' AND TIMESTAMP(event_date, start_time) >= NOW()) AS upcoming_events,
    (SELECT COUNT(*) FROM registrations WHERE status = 'registered') AS active_registrations,
    (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_students,
    (SELECT COUNT(*) FROM events WHERE status = 'draft') AS draft_events";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_sql));

$list_sql = "SELECT e.event_id, e.title, e.venue, e.event_date, e.start_time, e.capacity,
                    c.name AS category_name, c.badge_color,
                    COUNT(CASE WHEN r.status = 'registered' THEN 1 END) AS registered_count
             FROM events e
             INNER JOIN categories c ON c.category_id = e.category_id
             LEFT JOIN registrations r ON r.event_id = e.event_id
             WHERE e.status = 'upcoming'
             GROUP BY e.event_id
             ORDER BY e.event_date ASC, e.start_time ASC
             LIMIT 8";
$list_res = mysqli_query($conn, $list_sql);
$upcoming_list = [];
while ($row = mysqli_fetch_assoc($list_res)) {
    $upcoming_list[] = $row;
}

$page_title = 'Admin Dashboard';
$active_nav = 'admin-dashboard';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Administrator Dashboard</h1>
        <p class="muted">Monitor campus event capacity, registrations, and schedules.</p>
    </div>
    <div class="btn-row">
        <a href="<?= clean(page_url('/admin/events.php')) ?>" class="btn btn-outline">Manage Events</a>
        <a href="<?= clean(page_url('/admin/add_event.php')) ?>" class="btn btn-amber">+ Create Event</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-box">
        <div class="small muted">Upcoming Events</div>
        <div class="stat-number"><?= clean((string)$stats['upcoming_events']) ?></div>
    </div>
    <div class="stat-box" style="border-left-color: var(--success);">
        <div class="small muted">Active Registrations</div>
        <div class="stat-number" style="color: var(--success);"><?= clean((string)$stats['active_registrations']) ?></div>
    </div>
    <div class="stat-box" style="border-left-color: var(--info);">
        <div class="small muted">Registered Students</div>
        <div class="stat-number" style="color: var(--info);"><?= clean((string)$stats['total_students']) ?></div>
    </div>
    <div class="stat-box" style="border-left-color: var(--amber);">
        <div class="small muted">Draft Events</div>
        <div class="stat-number" style="color: var(--amber);"><?= clean((string)$stats['draft_events']) ?></div>
    </div>
</div>

<section class="card">
    <div class="page-header" style="margin-bottom:12px;">
        <h2 style="margin:0;">Upcoming Event Occupancy</h2>
        <a href="<?= clean(page_url('/admin/categories.php')) ?>" class="btn btn-outline btn-sm">Manage Categories</a>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Date &amp; Venue</th>
                    <th>Registered</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($upcoming_list)): ?>
                    <tr>
                        <td colspan="4" class="text-center muted">No upcoming events scheduled yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($upcoming_list as $ev): ?>
                        <?php
                        $cap = (int)$ev['capacity'];
                        $reg = (int)$ev['registered_count'];
                        $pct = $cap > 0 ? min(100, (int)round(($reg / $cap) * 100)) : 0;
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?= clean($ev['badge_color']) ?>"><?= clean($ev['category_name']) ?></span><br>
                                <strong><?= clean($ev['title']) ?></strong>
                            </td>
                            <td class="small">
                                <div><?= clean(format_date($ev['event_date'])) ?></div>
                                <div class="muted"><?= clean($ev['venue']) ?></div>
                            </td>
                            <td class="small">
                                <strong><?= clean((string)$reg) ?> / <?= clean((string)$cap) ?></strong> (<?= clean((string)$pct) ?>%)
                            </td>
                            <td class="text-right">
                                <a href="<?= clean(page_url('/admin/attendees.php?event_id=' . (int)$ev['event_id'])) ?>" class="btn btn-outline btn-sm">Roster</a>
                                <a href="<?= clean(page_url('/admin/edit_event.php?id=' . (int)$ev['event_id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
