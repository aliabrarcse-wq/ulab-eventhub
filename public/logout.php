<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    redirect_to('/index.php');
}

$_SESSION = [];
session_destroy();
session_start();
set_message('info', 'You have been signed out.');
redirect_to('/index.php');
