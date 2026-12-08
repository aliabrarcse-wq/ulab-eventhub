<?php
// Database configuration and session setup (XAMPP / MariaDB / MySQL)
date_default_timezone_set('Asia/Dhaka');

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'campus_events_db';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die('Database connection failed. Please make sure MySQL is running in XAMPP.');
}
mysqli_set_charset($conn, 'utf8mb4');

// Automatically detect base URL (e.g. "/campus-events" under Apache Alias or "" under php -S)
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
if (substr($script_dir, -6) === '/admin') {
    $script_dir = substr($script_dir, 0, -6);
}
$base_url = rtrim($script_dir, '/');

// Start PHP session safely
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
