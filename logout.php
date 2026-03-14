<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    csrf_verify();
    auth_logout();
}

redirect('login.php');
