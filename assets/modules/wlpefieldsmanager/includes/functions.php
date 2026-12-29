<?php
/**
 * WLPE Fields Manager - helper functions
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

function wfm_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wfm_cfg($modx, $key, $default = '')
{
    if (method_exists($modx, 'getConfig')) {
        $v = $modx->getConfig($key);
        if ($v !== null && $v !== false) {
            return $v;
        }
    }
    return isset($modx->config[$key]) ? $modx->config[$key] : $default;
}

/**
 * Language strings: english as base, the manager language over it.
 * Evo 1.4 uses names (italian, francais-utf8), Evo 3 uses codes (it, fr).
 */
function wfm_load_lang($dir, $language)
{
    $names = array(
        'english' => 'en', 'italian' => 'it', 'german' => 'de', 'spanish' => 'es', 'francais' => 'fr',
        'nederlands' => 'nl', 'russian' => 'ru', 'ukrainian' => 'uk',
    );
    $code = preg_replace('/-utf-?8$/', '', strtolower(trim((string)$language)));
    if (isset($names[$code])) {
        $code = $names[$code];
    }
    $lang = include $dir . 'en.php';
    if ($code !== 'en' && preg_match('/^[a-z]{2}$/', $code) && is_file($dir . $code . '.php')) {
        $lang = array_merge($lang, include $dir . $code . '.php');
    }
    return $lang;
}

/**
 * Replaces {key} placeholders.
 */
function wfm_ph($str, array $ph)
{
    foreach ($ph as $k => $v) {
        $str = str_replace('{' . $k . '}', (string)$v, $str);
    }
    return $str;
}

function wfm_random($bytes)
{
    return bin2hex(function_exists('random_bytes') ? random_bytes($bytes) : openssl_random_pseudo_bytes($bytes));
}

/**
 * Folder from the module configuration: relative to the site root or absolute.
 */
function wfm_resolve_dir($dir, $base, $default)
{
    $dir = trim(str_replace('\\', '/', (string)$dir));
    if ($dir === '') {
        $dir = $default;
    }
    if (!preg_match('#^(/|[A-Za-z]:/)#', $dir)) {
        $dir = $base . ltrim($dir, '/');
    }
    return rtrim($dir, '/') . '/';
}

function wfm_size($bytes)
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }
    return $bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : (int)$bytes . ' B';
}

function wfm_end_buffers()
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function wfm_redirect($url)
{
    wfm_end_buffers();
    header('Location: ' . $url);
    exit;
}

/**
 * Places of the site, with a link that opens them in a tab of the manager.
 */
function wfm_places(array $lang, array $places)
{
    $actions = array('documents' => 27, 'templates' => 16, 'tvs' => 301, 'chunks' => 78, 'snippets' => 22, 'plugins' => 102, 'modules' => 108);
    $out = array();
    foreach ($places as $place) {
        list($type, $id, $name) = $place;
        $text = wfm_h($name) . (is_int($id) ? ' <small>(' . $id . ')</small>' : '');
        $out[] = '<li>' . wfm_h($lang['one_' . $type]) . ': ' . (isset($actions[$type])
            ? '<a href="index.php?a=' . $actions[$type] . '&amp;id=' . (int)$id . '" target="main">' . $text . '</a>' : $text) . '</li>';
    }
    return '<ul class="wfm-places">' . implode('', $out) . '</ul>';
}

/** WebLoginPE stores some values with HTML entities and others without */
function wfm_value($value, $length = 90)
{
    $value = trim(preg_replace('/\s+/', ' ', html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8')));
    if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > $length) {
        $value = mb_substr($value, 0, $length, 'UTF-8') . '...';
    }
    return $value;
}

/**
 * Message box: array(type, html) with type alert|warning|success.
 */
function wfm_message(array $m)
{
    return '<div class="wfm-msg wfm-msg-' . wfm_h($m[0]) . '"><button type="button" class="wfm-close" onclick="this.parentElement.style.display=\'none\';" aria-label="&times;">&times;</button>' . $m[1] . '</div>';
}

/**
 * Full page of the module.
 */
function wfm_page($modx, array $lang, $body, array $messages, $version, $url, $tab)
{
    $theme = preg_replace('/[^A-Za-z0-9_-]/', '', (string)wfm_cfg($modx, 'manager_theme', 'default'));
    $assets = (defined('MODX_SITE_URL') ? MODX_SITE_URL : '../') . 'assets/modules/wlpefieldsmanager/';
    $dir = dirname(__DIR__) . '/';
    // the date of the files in the URL: an updated module is never served from the browser cache
    $cssV = $version . '-' . @filemtime($dir . 'css/style.css');
    $jsV = $version . '-' . @filemtime($dir . 'js/wlpefieldsmanager.js');
    // light / dark mode chosen in the manager: EVO_themeMode on Evo 3.x, MODX_themeMode on 1.4
    $modes = array('', 'lightness', 'light', 'dark', 'darkness');
    $mode = 0;
    foreach (array('EVO_themeMode', 'MODX_themeMode') as $cookie) {
        if (isset($_COOKIE[$cookie]) && (int)$_COOKIE[$cookie] > 0 && (int)$_COOKIE[$cookie] < count($modes)) {
            $mode = (int)$_COOKIE[$cookie];
            break;
        }
    }
    if (!$mode) {
        $mode = (int)wfm_cfg($modx, 'manager_theme_mode', 3);
    }
    $class = isset($modes[$mode]) ? $modes[$mode] : '';

    $out = '<!DOCTYPE html>
<html class="' . wfm_h($class) . '">
<head>
    <meta charset="UTF-8" />
    <title>WLPE Fields Manager</title>
    <link rel="stylesheet" type="text/css" href="media/style/' . wfm_h($theme) . '/style.css" />
    <link rel="stylesheet" type="text/css" href="' . wfm_h($assets . 'css/style.css?v=' . $cssV) . '" />
    <script src="' . wfm_h($assets . 'js/wlpefieldsmanager.js?v=' . $jsV) . '" defer></script>
</head>
<body class="' . wfm_h($class) . '">
<h1><i class="fa fa-id-card-o"></i> WLPE Fields Manager <small>' . wfm_h($version) . '</small></h1>
<div id="actions"><div class="btn-group">
    <a class="btn btn-secondary" href="index.php?a=106"><i class="fa fa-times-circle"></i><span>' . wfm_h($lang['close']) . '</span></a>
</div></div>';
    foreach ($messages as $m) {
        $out .= wfm_message($m);
    }
    // not the .tab-pane of the manager: its script would rebuild the tabs
    $out .= '<div class="sectionBody wfm"><nav class="wfm-tabs">';
    foreach (array('fields' => 'fa-list', 'backups' => 'fa-database', 'help' => 'fa-question-circle') as $t => $icon) {
        $out .= '<a' . ($t === $tab ? ' class="wfm-tab-on" aria-current="page"' : '') . ' href="' . wfm_h($url . '&wfm_tab=' . $t) . '"><i class="fa ' . $icon . '"></i> ' . wfm_h($lang['tab_' . $t]) . '</a>';
    }
    $out .= '</nav>';
    return $out . $body . '</div></body></html>';
}
