<?php
// ══════════════════════════════════════════════
//  SakayXpress – Configuration
// ══════════════════════════════════════════════

define('IS_DEV', true);

// ── Database ──────────────────────────────────
// FIX: XAMPP MySQL typically runs on port 3306
// If you still get "connection refused", open XAMPP Control Panel
// and make sure MySQL is running (green light next to it).
define('DB_DRIVER',   'mysql');
define('DB_HOST',     'localhost');   
define('DB_PORT',     '3306');
define('DB_NAME',     'sakayxpress');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');            
define('DB_CHARSET',  'utf8mb4');
define('DB_PREFIX',   '');
define('DB_PATH',     '');

// ── App ───────────────────────────────────────
define('APP_NAME',    'SakayXpress');
define('APP_URL', 'http://localhost/MidProg'); // change as needed

// ── Google Maps API Key ───────────────────────
// Note: Use only the API key, not the full URL 
define('GOOGLE_MAPS_API_KEY', 'AIzaSyB6p6khmVm0xneRvPYisAFT3OJoUcnGK4M');

// ── Payment Bank Accounts ─────────────────────
define('BANK_ACCOUNTS', [
    'BDO' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '1234-5678-9012',
        'bank_logo'      => 'bdo.png',
        'color'          => '#003087',
    ],
    'BPI' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '9876-5432-1098',
        'bank_logo'      => 'bpi.png',
        'color'          => '#d40000',
    ],
    'UnionBank' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '1122-3344-5566',
        'bank_logo'      => 'unionbank.png',
        'color'          => '#003366',
    ],
    'Metrobank' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '5544-3322-1100',
        'bank_logo'      => 'metrobank.png',
        'color'          => '#FFD700',
    ],
    'Landbank' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '6677-8899-0011',
        'bank_logo'      => 'landbank.png',
        'color'          => '#006400',
    ],
    'GCash' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '0917-XXX-XXXX',
        'bank_logo'      => 'gcash.png',
        'color'          => '#007DFF',
    ],
    'Maya' => [
        'account_name'   => 'SakayXpress Inc.',
        'account_number' => '0918-XXX-XXXX',
        'bank_logo'      => 'maya.png',
        'color'          => '#00B67A',
    ],
]);

// ── Supported Languages ───────────────────────
define('SUPPORTED_LANGUAGES', [
    'en'  => 'English',
    'fil' => 'Filipino',
    'ceb' => 'Cebuano',
    'es'  => 'Español',
    'zh'  => '中文',
    'ja'  => '日本語',
    'ko'  => '한국어',
    'ar'  => 'العربية',
    'fr'  => 'Français',
    'de'  => 'Deutsch',
    'hi'  => 'हिंदी',
    'pt'  => 'Português',
]);