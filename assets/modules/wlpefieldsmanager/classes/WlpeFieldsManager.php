<?php
/**
 * WLPE Fields Manager - the columns of the custom table of WebLoginPE
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

class WlpeFieldsManager
{
    const DEFAULT_TABLE = 'web_user_attributes_extended';

    private $modx;
    /** name of the custom table as it is in the database, '' if there is none */
    private $table = '';
    /** custom table as it was asked for */
    private $wanted;
    /** column => type, null, numeric, date */
    private $columns = array();

    public function __construct($modx, $table)
    {
        $this->modx = $modx;
        $this->wanted = trim($table) !== '' ? trim($table) : $this->pluginTable();
        $this->read();
    }

    public function table()
    {
        return $this->table;
    }

    /** name without prefix, as in &customTable */
    public function wantedTable()
    {
        return $this->wanted;
    }

    public function columns()
    {
        return $this->columns;
    }

    /** the page never sends the names: old tables have some with spaces or accents */
    public static function key($name)
    {
        return md5($name);
    }

    public function byKey($key)
    {
        foreach (array_keys($this->columns) as $name) {
            if (self::key($name) === $key) {
                return (string)$name;
            }
        }
        return null;
    }

    public function countUsers()
    {
        return (int)$this->value('SELECT COUNT(*) FROM ' . $this->modx->getFullTableName('web_users'));
    }

    /** column => users with a value. Rows left by deleted users do not count. */
    public function filled()
    {
        if (!$this->columns) {
            return array();
        }
        $select = array();
        $names = array_keys($this->columns);
        foreach ($names as $i => $name) {
            $select[] = 'COUNT(DISTINCT CASE WHEN ' . $this->hasValue($name, 'x.') . ' THEN x.`internalKey` END) AS c' . $i;
        }
        $row = $this->rows('SELECT ' . implode(', ', $select) . ' FROM ' . self::quote($this->table) . ' x JOIN '
            . $this->modx->getFullTableName('web_users') . ' u ON u.id = x.`internalKey`');
        $filled = array();
        foreach ($names as $i => $name) {
            $filled[$name] = isset($row[0]) ? (int)$row[0]['c' . $i] : 0;
        }
        return $filled;
    }

    /** the most frequent values: value => rows */
    public function commonValues($name, $limit = 5)
    {
        $column = self::quote($name);
        $values = array();
        foreach ($this->rows('SELECT x.' . $column . ' AS v, COUNT(*) AS n FROM ' . self::quote($this->table) . ' x JOIN '
            . $this->modx->getFullTableName('web_users') . ' u ON u.id = x.`internalKey` WHERE ' . $this->hasValue($name, 'x.')
            . ' GROUP BY x.' . $column . ' ORDER BY COUNT(*) DESC, x.' . $column . ' LIMIT ' . (int)$limit) as $row) {
            $values[] = array((string)$row['v'], (int)$row['n']);
        }
        return $values;
    }

    /**
     * Checks a new name.
     *
     * @param string $current name of the field to rename, '' for a new one
     * @return string language key of the error, or ''
     */
    public function checkName($name, $current = '')
    {
        // WebLoginPE gets the values from the form: PHP changes spaces and dots in the names of the fields
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name)) {
            return 'bad_name';
        }
        if ($name === $current) {
            return 'same_name';
        }
        $standard = array('id' => 1, 'internalkey' => 1);
        foreach (array('web_users', 'web_user_attributes') as $table) {
            foreach ($this->rows('SHOW COLUMNS FROM ' . $this->modx->getFullTableName($table)) as $column) {
                $standard[strtolower($column['Field'])] = 1;
            }
        }
        // WebLoginPE reads its table together with these: a second "password" or "email" would hide the real one
        if (isset($standard[strtolower($name)])) {
            return 'standard_name';
        }
        $other = $this->find($name);
        if ($other !== null && $other !== $current && ($current === '' || $this->countValues($other) > 0)) {
            return $current === '' ? 'name_exists' : 'name_has_values';
        }
        return '';
    }

    /** @return bool */
    public function add($name, $long)
    {
        // short: the same column that WebLoginPE creates. Long: no default, so NULL or the registrations would stop
        return $this->alter('ADD ' . self::quote($name) . ($long ? ' TEXT NULL' : " VARCHAR(255) NOT NULL DEFAULT ''"));
    }

    /** @return bool */
    public function rename($old, $new)
    {
        $definition = $this->definition($old);
        if ($definition === '') {
            return false;
        }
        // a call already corrected has created the new field, still empty: the old one takes its place
        $other = $this->find($new);
        if ($other !== null && $other !== $old && !$this->alter('DROP ' . self::quote($other))) {
            return false;
        }
        // CHANGE and not RENAME COLUMN, that MySQL 5 does not have
        return $this->alter('CHANGE ' . self::quote($old) . ' ' . self::quote($new) . ' ' . $definition);
    }

    /** @return bool */
    public function delete(array $names)
    {
        $drop = array();
        foreach ($names as $name) {
            $drop[] = 'DROP ' . self::quote($name);
        }
        return $drop && $this->alter(implode(', ', $drop));
    }

    /** definition and values of the fields, for the backup */
    public function backupData(array $names)
    {
        $user = method_exists($this->modx, 'getLoginUserName') ? (string)$this->modx->getLoginUserName('mgr') : '';
        $data = array('format' => WlpeFieldsBackups::FORMAT, 'date' => time(), 'user' => $user, 'table' => $this->table, 'fields' => array());
        foreach ($names as $name) {
            $definition = $this->definition($name);
            if ($definition === '') {
                return array();
            }
            $values = array();
            foreach ($this->rows('SELECT `internalKey` AS k, ' . self::quote($name) . ' AS v FROM ' . self::quote($this->table)
                . ' WHERE ' . $this->hasValue($name)) as $row) {
                $values[] = array((int)$row['k'], (string)$row['v']);
            }
            $data['fields'][] = array('name' => (string)$name, 'definition' => $definition, 'values' => $values);
        }
        return $data;
    }

    /**
     * Puts the fields of a backup back. Values written after the deletion are never replaced.
     *
     * @return array restored (names), values (number), failed (names)
     */
    public function restore(array $data)
    {
        $db = $this->modx->db;
        $table = self::quote($this->table);
        $result = array('restored' => array(), 'values' => 0, 'failed' => array());
        $users = array();
        foreach ($this->rows('SELECT id FROM ' . $this->modx->getFullTableName('web_users')) as $row) {
            $users[(int)$row['id']] = true;
        }
        foreach ($data['fields'] as $field) {
            $name = $this->find($field['name']);
            // WebLoginPE has created it again, still empty: it goes back to its own type
            if ($name !== null && $this->countValues($name) === 0 && $this->alter('DROP ' . self::quote($name))) {
                $name = null;
            }
            if ($name === null) {
                if (!$this->alter('ADD ' . self::quote($field['name']) . ' ' . $field['definition'])) {
                    $result['failed'][] = $field['name'];
                    continue;
                }
                $name = $field['name'];
            }
            $have = array();
            foreach ($this->rows('SELECT `internalKey` AS k FROM ' . $table) as $row) {
                $have[(int)$row['k']] = true;
            }
            $ok = true;
            $done = 0;
            $db->query('START TRANSACTION', false);
            foreach ($field['values'] as $value) {
                list($id, $text) = $value;
                if (!isset($users[$id])) {
                    continue;
                }
                $sql = "'" . $db->escape($text) . "'";
                if (isset($have[$id])) {
                    $ok = $db->query('UPDATE ' . $table . ' SET ' . self::quote($name) . ' = ' . $sql
                        . ' WHERE `internalKey` = ' . $id . ' AND NOT (' . $this->hasValue($name) . ')', false);
                    $done += $ok ? (int)$db->getAffectedRows() : 0;
                } else {
                    $ok = $db->query('INSERT INTO ' . $table . ' SET `internalKey` = ' . $id . ', ' . self::quote($name) . ' = ' . $sql
                        . $this->mandatory($name), false);
                    $have[$id] = true;
                    $done += $ok ? 1 : 0;
                }
                if (!$ok) {
                    break;
                }
            }
            $db->query($ok ? 'COMMIT' : 'ROLLBACK', false);
            if ($ok) {
                $result['restored'][] = $field['name'];
                $result['values'] += $done;
            } else {
                $result['failed'][] = $field['name'];
            }
        }
        return $result;
    }

    // ------------------------------------------------------------------ database

    /** columns without a default value stop an INSERT in MySQL strict mode */
    private function mandatory($except)
    {
        $set = '';
        foreach ($this->columns as $name => $column) {
            if ((string)$name !== (string)$except && $column['mandatory']) {
                $set .= ', ' . self::quote($name) . ' = ' . ($column['numeric'] ? '0' : "''");
            }
        }
        return $set;
    }

    /** the table set in the WebLoginPEFields plugin, or the default one of WebLoginPE */
    private function pluginTable()
    {
        foreach ($this->rows('SELECT properties FROM ' . $this->modx->getFullTableName('site_plugins')
            . " WHERE name = 'WebLoginPEFields' ORDER BY disabled, id DESC LIMIT 1") as $row) {
            $properties = $this->modx->parseProperties((string)$row['properties']);
            if (isset($properties['customTable']) && trim($properties['customTable']) !== '') {
                return trim($properties['customTable']);
            }
        }
        return self::DEFAULT_TABLE;
    }

    /** finds the table: WebLoginPE can create it with or without the prefix of the site (&prefixTable) */
    private function read()
    {
        $this->table = '';
        $this->columns = array();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $this->wanted)) {
            return;
        }
        $prefix = $this->modx->db->config['table_prefix'];
        foreach (array_unique(array($prefix . $this->wanted, $this->wanted)) as $table) {
            // never the tables of Evolution, which have an internalKey too
            if (in_array($table, array($prefix . 'web_users', $prefix . 'web_user_attributes', $prefix . 'user_attributes'), true)
                || !$this->rows("SHOW TABLES LIKE '" . str_replace('_', '\\_', $table) . "'")) {
                continue;
            }
            $columns = array();
            $hasKey = false;
            foreach ($this->rows('SHOW COLUMNS FROM ' . self::quote($table)) as $column) {
                $lower = strtolower($column['Field']);
                if ($lower === 'internalkey') {
                    $hasKey = true;
                } elseif ($lower !== 'id') {
                    $columns[$column['Field']] = array(
                        'type'      => $column['Type'],
                        'null'      => $column['Null'] === 'YES',
                        'numeric'   => (bool)preg_match('/^(\w*int|decimal|float|double|bit|year)/i', $column['Type']),
                        'date'      => (bool)preg_match('/^(date|timestamp)/i', $column['Type']),
                        'mandatory' => $column['Null'] !== 'YES' && $column['Default'] === null,
                    );
                }
            }
            if ($hasKey) {
                $this->table = $table;
                $this->columns = $columns;
                return;
            }
        }
    }

    /** MySQL does not tell upper from lower case in the names of the columns */
    private function find($name)
    {
        foreach (array_keys($this->columns) as $column) {
            if (strtolower($column) === strtolower($name)) {
                return (string)$column;
            }
        }
        return null;
    }

    private function countValues($name)
    {
        return (int)$this->value('SELECT COUNT(*) FROM ' . self::quote($this->table) . ' WHERE ' . $this->hasValue($name));
    }

    /** SQL condition: the field has been filled in */
    private function hasValue($name, $alias = '')
    {
        $column = $alias . self::quote($name);
        if ($this->columns[$name]['date']) {
            return '(' . $column . ' IS NOT NULL AND CAST(' . $column . " AS CHAR) NOT LIKE '0000-00-00%')";
        }
        if ($this->columns[$name]['numeric']) {
            // where NULL is not allowed, 0 is the empty value
            return '(' . $column . ' IS NOT NULL' . ($this->columns[$name]['null'] ? '' : ' AND ' . $column . ' <> 0') . ')';
        }
        return '(' . $column . ' IS NOT NULL AND ' . $column . " <> '')";
    }

    /**
     * Type, charset and default value of a column, as they are. Only the old mandatory fields without a
     * default value get one: outside &customFields they would stop the registrations in MySQL strict mode.
     */
    private function definition($name)
    {
        $rows = $this->rows('SHOW CREATE TABLE ' . self::quote($this->table));
        $create = isset($rows[0]['Create Table']) ? $rows[0]['Create Table'] : '';
        $definition = preg_match('/^\s*' . preg_quote(self::quote($name), '/') . '\s+(.+?),?\s*$/m', $create, $m) ? $m[1] : '';
        if ($definition !== '' && $this->columns[$name]['mandatory']) {
            $default = $this->columns[$name]['numeric'] ? 'NOT NULL DEFAULT 0'
                : (preg_match('/^(var)?(char|binary)/i', $definition) ? "NOT NULL DEFAULT ''" : 'NULL');
            $definition = preg_replace('/\bNOT NULL\b/', $default, $definition, 1);
        }
        return $definition;
    }

    private function alter($what)
    {
        $ok = (bool)$this->modx->db->query('ALTER TABLE ' . self::quote($this->table) . ' ' . $what, false);
        if ($ok) {
            $this->read();
        }
        return $ok;
    }

    public function rows($sql)
    {
        $db = $this->modx->db;
        $rows = array();
        $rs = $db->query($sql);
        while ($rs && ($row = $db->getRow($rs))) {
            $rows[] = $row;
        }
        return $rows;
    }

    private function value($sql)
    {
        $rows = $this->rows($sql);
        return $rows ? reset($rows[0]) : null;
    }

    private static function quote($name)
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
