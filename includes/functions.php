<?php
// Shared helper functions used across the application

// Escape text for safe HTML output (prevents XSS)
function clean($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Build a full application URL using $base_url from config/db.php
function page_url($path = '/')
{
    global $base_url;
    if ($path === '' || $path === '/') {
        return $base_url !== '' ? $base_url . '/' : '/';
    }
    return $base_url . '/' . ltrim($path, '/');
}

// Redirect to another page inside the app
function redirect_to($path)
{
    header('Location: ' . page_url($path));
    exit;
}

// Store a one-time notification message in the session
function set_message($type, $text)
{
    $_SESSION['flash_type'] = $type; // 'success', 'error', or 'info'
    $_SESSION['flash_text'] = $text;
}

// Return and clear the current flash message
function get_message()
{
    if (!empty($_SESSION['flash_text'])) {
        $msg = [
            'type' => $_SESSION['flash_type'] ?? 'info',
            'text' => $_SESSION['flash_text'],
        ];
        unset($_SESSION['flash_type'], $_SESSION['flash_text']);
        return $msg;
    }
    return null;
}

// Generate or return the session CSRF token
function get_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Output hidden CSRF input inside HTML forms
function csrf_input()
{
    return '<input type="hidden" name="csrf_token" value="' . clean(get_csrf_token()) . '">';
}

// Verify submitted CSRF token matches session token
function verify_csrf_token()
{
    $posted = $_POST['csrf_token'] ?? '';
    $saved  = $_SESSION['csrf_token'] ?? '';
    return $saved !== '' && hash_equals($saved, (string)$posted);
}

// Authentication and Role helpers
function is_logged_in()
{
    return !empty($_SESSION['user']);
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function is_admin()
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function require_login()
{
    if (!is_logged_in()) {
        set_message('error', 'Please sign in to continue.');
        redirect_to('/login.php');
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        $page_title = '403 Forbidden';
        $active_nav = '';
        require __DIR__ . '/header.php';
        echo '<section class="card form-card text-center">';
        echo '<span class="badge badge-danger">403 Forbidden</span>';
        echo '<h1>Administrator Access Required</h1>';
        echo '<p class="muted">You do not have permission to view administrator pages.</p>';
        echo '<p><a class="btn btn-primary" href="' . clean(page_url('/index.php')) . '">Back to Upcoming Events</a></p>';
        echo '</section>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

// Format SQL date (YYYY-MM-DD) for display
function format_date($date_str)
{
    $ts = strtotime($date_str);
    return $ts ? date('D, M j, Y', $ts) : $date_str;
}

// Format SQL time range (HH:MM:SS) for display
function format_time_range($start_str, $end_str)
{
    $s = strtotime($start_str);
    $e = strtotime($end_str);
    if ($s && $e) {
        return date('g:i A', $s) . ' - ' . date('g:i A', $e);
    }
    return $start_str . ' - ' . $end_str;
}

// Check if an event is upcoming and has not started yet
function is_event_open($event)
{
    if (($event['status'] ?? '') !== 'upcoming') {
        return false;
    }
    $start_ts = strtotime($event['event_date'] . ' ' . $event['start_time']);
    return $start_ts !== false && $start_ts > time();
}

// Create URL-friendly slug for categories
function make_slug($text)
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim((string)$slug, '-');
    return $slug !== '' ? $slug : 'category';
}

// Validate event form fields for both Add Event and Edit Event pages
function validate_event_fields($conn, $form, $min_capacity = 0)
{
    $errors = [];

    if ($form['title'] === '' || mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 150) {
        $errors[] = 'Event title must be between 3 and 150 characters.';
    }

    $cat_id = (int)$form['category_id'];
    $cat_chk = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE category_id = ? LIMIT 1");
    mysqli_stmt_bind_param($cat_chk, 'i', $cat_id);
    mysqli_stmt_execute($cat_chk);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($cat_chk))) {
        $errors[] = 'Please select a valid category.';
    }

    if ($form['venue'] === '' || mb_strlen($form['venue']) > 120) {
        $errors[] = 'Venue is required (max 120 characters).';
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['event_date'])) {
        $errors[] = 'Please enter a valid event date.';
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $form['start_time']) || !preg_match('/^\d{2}:\d{2}$/', $form['end_time'])) {
        $errors[] = 'Please enter valid start and end times.';
    } elseif ($form['end_time'] <= $form['start_time']) {
        $errors[] = 'End time must be later than start time.';
    }

    $cap = (int)$form['capacity'];
    if ($cap < 1 || $cap > 10000) {
        $errors[] = 'Capacity must be between 1 and 10,000.';
    } elseif ($min_capacity > 0 && $cap < $min_capacity) {
        $errors[] = 'Capacity cannot be lower than current active registrations (' . $min_capacity . ').';
    }

    if (!in_array($form['status'], ['draft', 'upcoming', 'cancelled', 'completed'], true)) {
        $errors[] = 'Invalid event status selected.';
    }

    if ($form['description'] === '' || mb_strlen($form['description']) < 15) {
        $errors[] = 'Description must be at least 15 characters.';
    }

    return $errors;
}
