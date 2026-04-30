<?php
function auth_driver() {
    if (!isset($_SESSION['driver'])) {
        $_SESSION['flash_error'] = 'Driver access required. Please login with your driver account.';
        header('Location: ' . url('/login')); exit;
    }
}
