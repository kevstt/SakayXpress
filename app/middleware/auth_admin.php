<?php
function auth_admin() {
    if (!isset($_SESSION['admin'])) {
        $_SESSION['flash_error'] = 'Admin access required.';
        header('Location: ' . url('/login')); exit;
    }
}
