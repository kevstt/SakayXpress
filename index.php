<?php
// ══════════════════════════════════════════════
//  SakayXpress – Bootstrap / Entry Point
// ══════════════════════════════════════════════

session_start();

define('APP_ROOT', __DIR__);

require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/app/helpers/functions.php';
require_once APP_ROOT . '/app/helpers/db.php';
require_once APP_ROOT . '/app/helpers/router.php';
require_once APP_ROOT . '/app/helpers/lang.php';

// Initialize language
lang_init();

$router = new Router();
require_once APP_ROOT . '/app/routes.php';
$router->dispatch();
