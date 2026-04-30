<?php
// ══════════════════════════════════════════════
//  SakayXpress – Language / i18n Helper
// ══════════════════════════════════════════════

$GLOBALS['_lang_strings'] = [];

function lang_init() {
    if (isset($_GET['lang'])) {
        $l = preg_replace('/[^a-z]/', '', $_GET['lang']);
        if (array_key_exists($l, SUPPORTED_LANGUAGES)) {
            $_SESSION['lang'] = $l;
        }
    }
    $lang = $_SESSION['lang'] ?? 'en';
    $file = APP_ROOT . '/app/lang/' . $lang . '.php';
    if (file_exists($file)) {
        $GLOBALS['_lang_strings'] = require $file;
    } else {
        $GLOBALS['_lang_strings'] = require APP_ROOT . '/app/lang/en.php';
    }
}

/** Translate a key */
function __($key, $replace = []) {
    $str = $GLOBALS['_lang_strings'][$key] ?? $key;
    foreach ($replace as $k => $v) {
        $str = str_replace(':' . $k, $v, $str);
    }
    return $str;
}

/** Echo translated string */
function _e($key, $replace = []) {
    echo esc(__($key, $replace));
}
