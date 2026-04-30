<?php
function auth_passenger() {
    if (!isset($_SESSION['passenger'])) {
        $_SESSION['flash_error'] = 'Please log in to continue.';
        header('Location: ' . url('/login')); exit;
    }
}
