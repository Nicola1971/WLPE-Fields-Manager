<?php
/**
 * WLPE Fields Manager - backup files (.json)
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}
class WlpeFieldsBackups
{
    const FORMAT = 'wlpefields-1';

    private $dir;
    private $base;

    public function __construct($dir, $base)
    {
        $this->dir = $dir;
        $this->base = $base;
    }

    /**
     * Creates and protects the folder. Returns the language key of the error.
     */
    public function prepare()
    {
        $created = false;
        if (!is_dir($this->dir)) {
            if (!@mkdir($this->dir, 0755, true)) {
                return 'folder_create_error';
            }
            $created = true;
        }
        $real = rtrim(str_replace('\\', '/', (string)realpath($this->dir)), '/') . '/';
        $base = rtrim(str_replace('\\', '/', (string)realpath($this->base)), '/') . '/';
        if (strpos($base, $real) === 0) {
            return 'folder_invalid';
        }
        if (!is_writable($this->dir)) {
            return 'folder_not_writable';
        }
        // a shared folder (e.g. assets/images/) is never closed by mistake
        if (($created || $this->isOurs()) && !is_file($this->dir . '.htaccess')) {
            @file_put_contents($this->dir . '.htaccess', "# WLPE Fields Manager: no direct access\n"
                . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
            @file_put_contents($this->dir . 'index.html', '');
        }
        return '';
    }

    private function isOurs()
    {
        foreach (scandir($this->dir) as $f) {
            if (!in_array($f, array('.', '..', '.htaccess', 'index.html'), true) && $this->file($f) === false) {
                return false;
            }
        }
        return true;
    }

    /**
     * Full path of a backup, or false.
     */
    public function file($name)
    {
        $ok = is_string($name) && preg_match('/^fields-[0-9]{8}-[0-9]{6}-[0-9a-f]{12}\.json$/', $name);
        return $ok && is_file($this->dir . $name) ? $this->dir . $name : false;
    }

    /**
     * Writes a backup and reads it again. Returns its name, or false.
     */
    public function save(array $data)
    {
        // the random part keeps the address secret where .htaccess is not used (nginx)
        $name = 'fields-' . date('Ymd-His') . '-' . wfm_random(6) . '.json';
        $json = json_encode(self::encode($data));
        if ($json === false || @file_put_contents($this->dir . $name, $json) !== strlen($json)) {
            @unlink($this->dir . $name);
            return false;
        }
        if ($this->load($name) !== $data) {
            @unlink($this->dir . $name);
            return false;
        }
        return $name;
    }

    public function load($name)
    {
        $path = $this->file($name);
        $data = $path ? json_decode((string)file_get_contents($path), true) : null;
        $data = is_array($data) ? self::decode($data) : null;
        if (!isset($data['format'], $data['date'], $data['user'], $data['fields']) || $data['format'] !== self::FORMAT || !is_array($data['fields'])) {
            return false;
        }
        return $data;
    }

    /**
     * Backups, newest first.
     */
    public function all()
    {
        $list = array();
        foreach (is_dir($this->dir) ? scandir($this->dir, 1) : array() as $f) {
            if ($this->file($f) === false) {
                continue;
            }
            $data = $this->load($f);
            $list[] = array('name' => $f, 'size' => filesize($this->dir . $f), 'data' => $data);
        }
        return $list;
    }

    /** JSON holds only UTF-8: any other value is kept in base64. */
    private static function encode($v)
    {
        if (is_array($v)) {
            return array_map(array(__CLASS__, 'encode'), $v);
        }
        return is_string($v) && !preg_match('//u', $v) ? array('__base64' => base64_encode($v)) : $v;
    }

    private static function decode($v)
    {
        if (!is_array($v)) {
            return $v;
        }
        if (count($v) === 1 && isset($v['__base64'])) {
            return base64_decode($v['__base64']);
        }
        return array_map(array(__CLASS__, 'decode'), $v);
    }
}
