<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Read filter parameters from URL query string
$search = trim($_GET['q'] ?? '');
$category_slug = trim($_GET['category'] ?? '');
$timeframe = trim($_GET['timeframe'] ?? 'all');
if (!in_array($timeframe, ['all', 'week', 'month'], true)) {
    $timeframe = 'all';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 6;

// Load categories for the filter dropdown
$categories = [];
$cat_result = mysqli_query($conn, "SELECT category_id, name, slug FROM categories ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($cat_result)) {
    $categories[] = $row;
}

// Build SQL WHERE conditions dynamically with prepared parameters
$where = [
    "e.status = 'upcoming'",
    "TIMESTAMP(e.event_date, e.start_time) >= NOW()"
];
$types = '';
$params = [];

if ($search !== '') {
    $where[] = "(e.title LIKE ? OR e.venue LIKE ? OR e.description LIKE ?)";
    $like = '%' . $search . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($category_slug !== '') {
    $where[] = "c.slug = ?";
    $types .= 's';
    $params[] = $category_slug;
}

if ($timeframe === 'week') {
    $where[] = "e.event_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($timeframe === 'month') {
    $where[] = "e.event_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
}

$where_sql = implode(' AND ', $where);

// Count total matching events for pagination
$count_sql = "SELECT COUNT(*) AS total
              FROM events e
              INNER JOIN categories c ON c.category_id = e.category_id
              WHERE $where_sql";
$count_stmt = mysqli_prepare($conn, $count_sql);
if ($types !== '') {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_res = mysqli_stmt_get_result($count_stmt);
$total_events = (int)(mysqli_fetch_assoc($count_res)['total'] ?? 0);

$total_pages = max(1, (int)ceil($total_events / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

// Fetch matching upcoming events and count active registrations per event
$events_sql = "SELECT e.*, c.name AS category_name, c.badge_color,
                      COUNT(CASE WHEN r.status = 'registered' THEN 1 END) AS registered_count
               FROM events e
               INNER JOIN categories c ON c.category_id = e.category_id
               LEFT JOIN registrations r ON r.event_id = e.event_id
               WHERE $where_sql
               GROUP BY e.event_id
               ORDER BY e.event_date ASC, e.start_time ASC
               LIMIT ? OFFSET ?";

$events_stmt = mysqli_prepare($conn, $events_sql);
$list_types = $types . 'ii';
$list_params = array_merge($params, [$per_page, $offset]);
mysqli_stmt_bind_param($events_stmt, $list_types, ...$list_params);
mysqli_stmt_execute($events_stmt);
$events_res = mysqli_stmt_get_result($events_stmt);
$events = [];
while ($row = mysqli_fetch_assoc($events_res)) {
    $events[] = $row;
}

// Check which events the signed-in user is already registered for
$my_event_ids = [];
if (is_logged_in()) {
    $uid = (int)current_user()['user_id'];
    $my_stmt = mysqli_prepare($conn, "SELECT event_id FROM registrations WHERE user_id = ? AND status = 'registered'");
    mysqli_stmt_bind_param($my_stmt, 'i', $uid);
    mysqli_stmt_execute($my_stmt);
    $my_res = mysqli_stmt_get_result($my_stmt);
    while ($r = mysqli_fetch_assoc($my_res)) {
        $my_event_ids[] = (int)$r['event_id'];
    }
}

$page_title = 'Upcoming Campus Events';
$active_nav = 'events';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero-wrapper">
    <img src="<?= clean(page_url('/assets/images/ulab-banner.jpg')) ?>"
         alt="ULAB Permanent Campus brick building, circular skylights, and lake-view walkway with students"
         class="hero-banner-img">
    <div class="hero">
        <div>
            <span class="badge badge-warning">Fall 2026 &bull; ULAB Permanent Campus</span>
            <h1>Discover ULAB Campus Events</h1>
            <p>Explore CSE workshops, MSJ media screenings, School of Business career fairs, seminars, and Fair Play Cup athletics at the University of Liberal Arts Bangladesh.</p>
        </div>
        <div class="btn-row">
            <?php if (!is_logged_in()): ?>
                <a href="<?= clean(page_url('/register.php')) ?>" class="btn btn-amber">Student Sign Up</a>
                <a href="<?= clean(page_url('/login.php')) ?>" class="btn btn-outline-light">Sign In</a>
            <?php elseif (is_admin()): ?>
                <a href="<?= clean(page_url('/admin/add_event.php')) ?>" class="btn btn-amber">+ Create Event</a>
            <?php else: ?>
                <a href="<?= clean(page_url('/my-registrations.php')) ?>" class="btn btn-amber">My Registrations</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="card" aria-label="Search and filter upcoming events">
    <form method="get" action="<?= clean(page_url('/index.php')) ?>" class="filter-form">
        <div class="form-group" style="margin-bottom:0;">
            <label for="q">Search Events</label>
            <input type="search" id="q" name="q" value="<?= clean($search) ?>" placeholder="Title, topic, or venue...">
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= clean($cat['slug']) ?>" <?= $category_slug === $cat['slug'] ? 'selected' : '' ?>>
                        <?= clean($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label for="timeframe">Timeframe</label>
            <select id="timeframe" name="timeframe">
                <option value="all" <?= $timeframe === 'all' ? 'selected' : '' ?>>All Upcoming</option>
                <option value="week" <?= $timeframe === 'week' ? 'selected' : '' ?>>Next 7 Days</option>
                <option value="month" <?= $timeframe === 'month' ? 'selected' : '' ?>>Next 30 Days</option>
            </select>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== '' || $category_slug !== '' || $timeframe !== 'all'): ?>
                <a href="<?= clean(page_url('/index.php')) ?>" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<div class="page-header">
    <h2><?= $total_events === 1 ? '1 Upcoming Event' : clean((string)$total_events) . ' Upcoming Events' ?></h2>
    <?php if ($total_pages > 1): ?>
        <span class="small muted">Page <?= clean((string)$page) ?> of <?= clean((string)$total_pages) ?></span>
    <?php endif; ?>
</div>

<?php if (empty($events)): ?>
    <div class="card text-center">
        <h3>No upcoming events match your search</h3>
        <p class="muted">Try clearing your filters or check back later for newly scheduled events.</p>
        <p><a href="<?= clean(page_url('/index.php')) ?>" class="btn btn-primary">Show All Upcoming Events</a></p>
    </div>
<?php else: ?>
    <div class="events-grid">
        <?php foreach ($events as $ev): ?>
            <?php
            $capacity = (int)$ev['capacity'];
            $registered = (int)$ev['registered_count'];
            $seats_left = max(0, $capacity - $registered);
            $fill_pct = $capacity > 0 ? min(100, (int)round(($registered / $capacity) * 100)) : 100;
            $already_registered = in_array((int)$ev['event_id'], $my_event_ids, true);
            $short_desc = mb_strlen($ev['description']) > 125
                ? mb_substr($ev['description'], 0, 122) . '...'
                : $ev['description'];
            ?>
            <article class="event-card">
                <div class="event-card-top">
                    <span class="badge badge-<?= clean($ev['badge_color']) ?>"><?= clean($ev['category_name']) ?></span>
                    <?php if ($already_registered): ?>
                        <span class="badge badge-success">Registered</span>
                    <?php elseif ($seats_left === 0): ?>
                        <span class="badge badge-danger">Full</span>
                    <?php elseif ($seats_left <= 3): ?>
                        <span class="badge badge-warning"><?= clean((string)$seats_left) ?> left</span>
                    <?php endif; ?>
                </div>

                <h3>
                    <a href="<?= clean(page_url('/event.php?id=' . (int)$ev['event_id'])) ?>">
                        <?= clean($ev['title']) ?>
                    </a>
                </h3>

                <p class="small muted" style="margin:0;"><?= clean($short_desc) ?></p>

                <ul class="event-meta">
                    <li><strong>Date:</strong> <?= clean(format_date($ev['event_date'])) ?></li>
                    <li><strong>Time:</strong> <?= clean(format_time_range($ev['start_time'], $ev['end_time'])) ?></li>
                    <li><strong>Venue:</strong> <?= clean($ev['venue']) ?></li>
                </ul>

                <div class="card-footer-box">
                    <div class="small" style="display:flex; justify-content:space-between;">
                        <span class="muted">Seats Available</span>
                        <strong><?= clean((string)$seats_left) ?> / <?= clean((string)$capacity) ?></strong>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill <?= $seats_left === 0 ? 'full' : '' ?>" style="width: <?= clean((string)$fill_pct) ?>%;"></div>
                    </div>
                    <a href="<?= clean(page_url('/event.php?id=' . (int)$ev['event_id'])) ?>" class="btn btn-primary btn-block">
                        View Details &amp; Register
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination" aria-label="Pagination">
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <?php
                $query = http_build_query([
                    'q'         => $search,
                    'category'  => $category_slug,
                    'timeframe' => $timeframe,
                    'page'      => $p,
                ]);
                ?>
                <?php if ($p === $page): ?>
                    <span class="current"><?= clean((string)$p) ?></span>
                <?php else: ?>
                    <a href="<?= clean(page_url('/index.php?' . $query)) ?>"><?= clean((string)$p) ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
