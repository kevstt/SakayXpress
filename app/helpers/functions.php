<?php
// ══════════════════════════════════════════════
//  SakayXpress – Global Helper Functions
// ══════════════════════════════════════════════

function esc($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function url($path = '/') {
    return APP_URL . '/' . ltrim($path, '/');
}

function segment($n) {
    $uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $base = parse_url(APP_URL, PHP_URL_PATH) ?? '';
    $uri  = substr($uri, strlen($base));
    $parts = array_values(array_filter(explode('/', $uri)));
    return $parts[$n - 1] ?? null;
}


function name_initials(string $full_name): string {
    $parts = preg_split('/\s+/', trim($full_name));
    $parts = array_filter($parts); // remove empty
    if (count($parts) === 0) return '?';
    if (count($parts) === 1) return strtoupper(substr($parts[0], 0, 1));
    // First letter of first word + first letter of last word
    $first = strtoupper(substr($parts[0], 0, 1));
    $last  = strtoupper(substr(end($parts), 0, 1));
    return $first . $last;
}

function badge($s, $map = []) {
    $defaults = [
        'active'    => ['#22c55e', 'Active'],
        'inactive'  => ['#ef4444', 'Inactive'],
        'paid'      => ['#22c55e', 'Paid'],
        'unpaid'    => ['#f59e0b', 'Unpaid'],
        'cancelled' => ['#ef4444', 'Cancelled'],
        'pending'   => ['#f59e0b', 'Pending'],
        'pending_confirmation' => ['#f59e0b', 'Pending Confirmation'],
        'failed'    => ['#ef4444', 'Failed'],
        'completed' => ['#3b82f6', 'Completed'],
        'ontrip'    => ['#8b5cf6', 'On Trip'],
    ];
    $map = array_merge($defaults, $map);
    [$c, $l] = isset($map[$s]) ? $map[$s] : ['#94a3b8', ucfirst($s)];
    return "<span class='badge' style='--badge-color:{$c};'>{$l}</span>";
}

function money($v) { return '₱' . number_format((float)$v, 2); }

function pad_id($v, $len = 4) { return str_pad($v, $len, '0', STR_PAD_LEFT); }

function get_theme() {
    return $_COOKIE['theme'] ?? 'light';
}

function get_lang() {
    return $_SESSION['lang'] ?? 'en';
}

function auto_update_trip_status() {
    $now   = date('Y-m-d H:i:s');
    $trips = db()->table('trip')->where('status', 'active')->get_all() ?: [];
    foreach ($trips as $t) {
        $depart = $t['departure_date'] . ' ' . $t['departure_time'];
        if (strtotime($depart) <= strtotime($now)) {
            db()->table('trip')->where('trip_id', $t['trip_id'])->update(['status' => 'ontrip']);
        }
    }
}

function ticket_ref($booking_id) {
    return 'SX-' . date('Y') . '-' . pad_id($booking_id, 6);
}

function requires_proof($method) {
    return in_array($method, ['GCash', 'Maya', 'BDO', 'BPI', 'UnionBank', 'Metrobank', 'Landbank', 'Bank Transfer']);
}

function flash($type, $msg) {
    $_SESSION['flash_' . $type] = $msg;
}

function get_flash($type) {
    $msg = $_SESSION['flash_' . $type] ?? null;
    unset($_SESSION['flash_' . $type]);
    return $msg;
}