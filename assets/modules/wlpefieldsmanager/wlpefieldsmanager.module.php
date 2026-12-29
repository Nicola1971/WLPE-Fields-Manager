<?php
/**
 * WLPE Fields Manager 1.1.0 for Evolution CMS 1.4.x, part of WebLoginPEFields
 *
 * Included by the module code (install/assets/modules/WLPEFieldsManager.tpl)
 * inside evalModule(): the module properties are local variables.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}
$wfmBase = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/';
$wfmPath = $wfmBase . 'assets/modules/wlpefieldsmanager/';
require_once $wfmPath . 'includes/functions.php';
require_once $wfmPath . 'classes/WlpeFieldsManager.php';
require_once $wfmPath . 'classes/WlpeFieldsUsage.php';
require_once $wfmPath . 'classes/WlpeFieldsBackups.php';

$wfmVersion = '1.1.0';
$wfmModuleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$wfmLang = wfm_load_lang($wfmPath . 'lang/', wfm_cfg($modx, 'manager_language', 'english'));
$wfmTab = isset($_GET['wfm_tab']) && in_array($_GET['wfm_tab'], array('fields', 'backups', 'help'), true) ? $_GET['wfm_tab'] : 'fields';
$wfmUrl = 'index.php?a=112&id=' . $wfmModuleId;
// the old languages of the manager are not in UTF-8, the page of the module always is
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
if (!$modx->hasPermission('edit_web_user') || !$modx->hasPermission('save_web_user')) {
    return wfm_page($modx, $wfmLang, '', array(array('alert', wfm_h($wfmLang['no_permission']))), $wfmVersion, $wfmUrl, $wfmTab);
}
$wfmCanDelete = (bool)$modx->hasPermission('delete_web_user');

$wfmFields = new WlpeFieldsManager($modx, isset($custom_table) ? (string)$custom_table : '');
$wfmDir = wfm_resolve_dir(isset($backup_dir) ? $backup_dir : '', $wfmBase, 'assets/backup/wlpefieldsmanager/');
$wfmBackups = new WlpeFieldsBackups($wfmDir, $wfmBase);

// messages saved before the redirect (POST -> redirect -> GET)
$wfmMessages = isset($_SESSION['wfm_messages']) ? (array)$_SESSION['wfm_messages'] : array();
unset($_SESSION['wfm_messages']);
if (empty($_SESSION['wfm_token'])) {
    $_SESSION['wfm_token'] = wfm_random(16);
}
$wfmToken = $_SESSION['wfm_token'];
// the 1.4 installer does not read @icon: the module sets its own icon while it has none
if ($wfmModuleId > 0) {
    $wfmIcon = $wfmFields->rows('SELECT icon FROM ' . $modx->getFullTableName('site_modules') . ' WHERE id = ' . $wfmModuleId);
    if (isset($wfmIcon[0]) && trim((string)$wfmIcon[0]['icon']) === '') {
        $modx->db->update(array('icon' => 'fa fa-id-card-o'), $modx->getFullTableName('site_modules'), 'id=' . $wfmModuleId);
    }
}

// ------------------------------------------------------------------ actions (POST)
$wfmDo = isset($_POST['wfm_do']) && is_string($_POST['wfm_do']) ? $_POST['wfm_do'] : '';
$wfmView = $wfmTab;
$wfmSelected = array();
if ($wfmDo !== '') {
    $wfmBack = $wfmUrl;
    $msg = array();
    $file = isset($_POST['wfm_file']) && is_string($_POST['wfm_file']) ? $_POST['wfm_file'] : '';
    $name = isset($_POST['wfm_name']) && is_string($_POST['wfm_name']) ? trim($_POST['wfm_name']) : '';
    // fields chosen: the button of one row, or the ticked ones
    $keys = isset($_POST['wfm_one']) ? array($_POST['wfm_one']) : (isset($_POST['wfm_sel']) && is_array($_POST['wfm_sel']) ? $_POST['wfm_sel'] : array());
    foreach ($keys as $key) {
        $field = is_string($key) ? $wfmFields->byKey($key) : null;
        if ($field !== null && !in_array($field, $wfmSelected, true)) {
            $wfmSelected[] = $field;
        }
    }
    @set_time_limit(0);

    if (!isset($_POST['wfm_token']) || !is_string($_POST['wfm_token']) || !hash_equals($wfmToken, $_POST['wfm_token'])) {
        $msg[] = array('alert', wfm_h($wfmLang['invalid_request']));
    } elseif (in_array($wfmDo, array('confirm', 'delete', 'remove'), true) && !$wfmCanDelete) {
        $msg[] = array('alert', wfm_h($wfmLang['no_permission']));
    } elseif ($wfmFields->table() === '' && $wfmDo !== 'download' && $wfmDo !== 'remove') {
        $msg[] = array('alert', wfm_h($wfmLang['no_table']));
    } elseif ($wfmDo === 'add') {
        $error = $wfmFields->checkName($name);
        if ($error !== '') {
            $msg[] = array('alert', wfm_h(wfm_ph($wfmLang[$error], array('name' => $name))));
        } elseif (!$wfmFields->add($name, isset($_POST['wfm_type']) && $_POST['wfm_type'] === 'text')) {
            $msg[] = array('alert', wfm_h($wfmLang['db_error']) . ' ' . wfm_h($modx->db->getLastError()));
        } else {
            $modx->logEvent(0, 1, wfm_h(wfm_ph($wfmLang['added'], array('name' => $name))), 'WLPE Fields Manager');
            $msg[] = array('success', '<b>' . wfm_h(wfm_ph($wfmLang['added'], array('name' => $name))) . '</b> ' . wfm_h($wfmLang['added_note']));
        }
    } elseif ($wfmDo === 'rename') {
        $old = count($wfmSelected) ? $wfmSelected[0] : null;
        $error = $old === null ? 'nothing_selected' : $wfmFields->checkName($name, $old);
        if ($old !== null) {
            $wfmBack .= '&wfm_rename=' . WlpeFieldsManager::key($old);
        }
        if ($error !== '') {
            $msg[] = array('alert', wfm_h(wfm_ph($wfmLang[$error], array('name' => $name))));
        } elseif (!$wfmFields->rename($old, $name)) {
            $msg[] = array('alert', wfm_h($wfmLang['db_error']) . ' ' . wfm_h($modx->db->getLastError()));
        } else {
            $wfmBack = $wfmUrl;
            $done = wfm_h(wfm_ph($wfmLang['renamed'], array('old' => $old, 'name' => $name)));
            $modx->logEvent(0, 1, $done, 'WLPE Fields Manager');
            $msg[] = array('success', '<b>' . $done . '</b>');
            // what still has the old name.
            $usage = new WlpeFieldsUsage($modx, $wfmFields);
            $usage->run($wfmBase);
            if (count($usage->calls($old))) {
                $msg[] = array('warning', wfm_h(wfm_ph($wfmLang['fix_calls'], array('name' => $old))) . wfm_places($wfmLang, $usage->calls($old)));
            }
            if (count($usage->mentions($old))) {
                $msg[] = array('warning', wfm_h(wfm_ph($wfmLang['fix_mentions'], array('name' => $old))) . wfm_places($wfmLang, $usage->mentions($old)));
            }
        }
    } elseif ($wfmDo === 'confirm' || $wfmDo === 'delete') {
        if (!count($wfmSelected)) {
            $msg[] = array('alert', wfm_h($wfmLang['nothing_selected']));
        } elseif ($wfmDo === 'confirm') {
            $wfmView = 'confirm';
        } else {
            // no backup, no deletion
            $error = $wfmBackups->prepare();
            $data = $error === '' ? $wfmFields->backupData($wfmSelected) : array();
            $backup = $data ? $wfmBackups->save($data) : false;
            if (!$backup) {
                $msg[] = array('alert', wfm_h($wfmLang['backup_failed']) . ($error !== '' ? ' ' . wfm_h($wfmLang[$error]) . ': <b>' . wfm_h($wfmDir) . '</b>' : ''));
            } elseif (!$wfmFields->delete($wfmSelected)) {
                $msg[] = array('alert', wfm_h($wfmLang['db_error']) . ' ' . wfm_h($modx->db->getLastError()));
                @unlink($wfmBackups->file($backup));
            } else {
                $done = wfm_h($wfmLang['deleted'] . ' ' . implode(', ', $wfmSelected));
                $modx->logEvent(0, 1, $done . '<br />Backup: ' . wfm_h($backup), 'WLPE Fields Manager');
                $msg[] = array('success', '<b>' . $done . '</b><br />' . wfm_h($wfmLang['backup_saved'])
                    . ' <a href="' . wfm_h($wfmUrl . '&wfm_tab=backups') . '">' . wfm_h($wfmLang['tab_backups']) . '</a>');
            }
        }
    } elseif ($wfmDo === 'restore') {
        $wfmBack .= '&wfm_tab=backups';
        $data = $wfmBackups->load($file);
        if (!$data) {
            $msg[] = array('alert', wfm_h($wfmLang['invalid_file']));
        } else {
            $result = $wfmFields->restore($data);
            if (count($result['restored'])) {
                $done = wfm_h(wfm_ph($wfmLang['restored'], array('names' => implode(', ', $result['restored']), 'n' => $result['values'])));
                $modx->logEvent(0, 1, $done, 'WLPE Fields Manager');
                $msg[] = array('success', $done);
            }
            if (count($result['failed'])) {
                $msg[] = array('alert', wfm_h($wfmLang['restore_failed'] . ' ' . implode(', ', $result['failed'])));
            }
        }
    } elseif ($wfmDo === 'download') {
        $path = $wfmBackups->file($file);
        if ($path) {
            wfm_end_buffers();
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $file . '"');
            header('Content-Length: ' . filesize($path));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            readfile($path);
            exit;
        }
        $wfmBack .= '&wfm_tab=backups';
        $msg[] = array('alert', wfm_h($wfmLang['invalid_file']));
    } elseif ($wfmDo === 'remove') {
        $wfmBack .= '&wfm_tab=backups';
        $path = $wfmBackups->file($file);
        $msg[] = $path && @unlink($path) ? array('success', wfm_h($wfmLang['backup_removed'])) : array('alert', wfm_h($wfmLang['invalid_file']));
    }
    if ($wfmView !== 'confirm') {
        $_SESSION['wfm_messages'] = $msg;
        wfm_redirect($wfmBack);
    }
} elseif (isset($_GET['wfm_rename']) && is_string($_GET['wfm_rename'])) {
    $field = $wfmFields->byKey($_GET['wfm_rename']);
    if ($field !== null) {
        $wfmSelected = array($field);
        $wfmView = 'rename';
    }
}

// ------------------------------------------------------------------ page
ob_start();
if ($wfmFields->table() === '' && $wfmView === 'fields') {
    echo '<div class="wfm-card"><p class="wfm-empty-text">' . wfm_h($wfmLang['no_table']) . ' <code>' . wfm_h($wfmFields->wantedTable()) . '</code></p></div>';
} else {
    if (in_array($wfmView, array('fields', 'rename', 'confirm'), true)) {
        $wfmFilled = $wfmFields->filled();
        $wfmUsers = $wfmFields->countUsers();
        $wfmUsage = new WlpeFieldsUsage($modx, $wfmFields);
        $wfmUsage->run($wfmBase);
    }
    include $wfmPath . 'includes/' . $wfmView . '.view.php';
}
$wfmBody = ob_get_clean();

return wfm_page($modx, $wfmLang, $wfmBody, $wfmMessages, $wfmVersion, $wfmUrl, $wfmTab);
