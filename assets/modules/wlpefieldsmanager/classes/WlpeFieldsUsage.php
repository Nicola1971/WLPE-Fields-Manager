<?php
/**
 * WLPE Fields Manager - finds where the site uses the custom fields
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

/**
 * Two kinds of places: the calls that list a field in &customFields, which create it again when it is
 * missing, and the forms and templates that show or send it.
 */
class WlpeFieldsUsage
{
    const MAX_FILES = 3000;
    const MAX_FILE_SIZE = 1048576;

    private $modx;
    private $manager;
    private $table;
    private $chunks = array();
    /** lowercase names of the snippets that run WebLoginPE: copies and wrappers too */
    private $snippets = array('webloginpe' => true);
    /** source key => array(type, id, name) */
    private $sources = array();
    /** lowercase name of the field => source keys */
    private $calls = array();
    private $mentions = array();
    /** names in the calls, as they are written: lowercase => name */
    private $names = array();
    /** calls with a list that cannot be read here */
    private $unknown = array();

    public function __construct($modx, WlpeFieldsManager $manager)
    {
        $this->modx = $modx;
        $this->manager = $manager;
        $this->table = strtolower($manager->wantedTable());
        // someone writes the prefix too
        $prefix = strtolower($modx->db->config['table_prefix']);
        if ($prefix !== '' && strpos($this->table, $prefix) === 0) {
            $this->table = substr($this->table, strlen($prefix));
        }
    }

    public function run($base)
    {
        foreach ($this->manager->rows('SELECT name, snippet FROM ' . $this->modx->getFullTableName('site_htmlsnippets')) as $row) {
            $this->chunks[$row['name']] = (string)$row['snippet'];
        }
        foreach ($this->manager->rows('SELECT name FROM ' . $this->modx->getFullTableName('site_snippets')
            . " WHERE snippet LIKE '%webloginpe%'") as $row) {
            $this->snippets[strtolower($row['name'])] = true;
        }
        $content = $this->modx->getFullTableName('site_content');
        $any = function ($column) {
            $or = array();
            foreach (array('customFields', '[+', 'name=') as $text) {
                $or[] = $column . " LIKE '%" . $text . "%'";
            }
            return '(' . implode(' OR ', $or) . ')';
        };
        $this->each('site_content', 't.id, t.pagetitle AS name, CONCAT_WS(\'\\n\', t.content, t.introtext) AS code', '',
            't.deleted = 0 AND (' . $any('t.content') . ' OR ' . $any('t.introtext') . ')', 'documents');
        $this->each('site_tmplvar_contentvalues', 't.id, c.id AS source, c.pagetitle AS name, t.value AS code',
            'JOIN ' . $content . ' c ON c.id = t.contentid AND c.deleted = 0', $any('t.value'), 'documents');
        $this->each('site_templates', 't.id, t.templatename AS name, t.content AS code', '', $any('t.content'), 'templates');
        $this->each('site_htmlsnippets', 't.id, t.name, t.snippet AS code', '', $any('t.snippet'), 'chunks');
        $this->each('site_tmplvars', 't.id, t.name, t.default_text AS code', '', $any('t.default_text'), 'tvs');
        $this->each('site_snippets', 't.id, t.name, t.snippet AS code, t.properties', '', '1 = 1', 'snippets');
        $this->each('site_plugins', 't.id, t.name, t.plugincode AS code, t.properties', '', 't.disabled = 0', 'plugins');
        $this->each('site_modules', 't.id, t.name, t.modulecode AS code, t.properties', '', 't.disabled = 0', 'modules');
        $this->files($base);
        return $this;
    }

    /** @return array of array(type, id, name): the calls that list the field */
    public function calls($field)
    {
        return $this->found($this->calls, $field);
    }

    /** @return array of array(type, id, name): forms, templates and settings with the field, without the calls */
    public function mentions($field)
    {
        return $this->found($this->mentions, $field);
    }

    public function unknown()
    {
        return array_values(array_intersect_key($this->sources, $this->unknown));
    }

    /** names that the calls list and the table does not have */
    public function missing(array $columns)
    {
        $have = array_flip(array_map('strtolower', array_keys($columns)));
        return array_values(array_diff_key($this->names, $have));
    }

    private function found(array $list, $field)
    {
        $key = strtolower($field);
        return isset($list[$key]) ? array_values(array_intersect_key($this->sources, $list[$key])) : array();
    }

    /** rows in small groups: the content of a big site does not fit in memory */
    private function each($table, $fields, $join, $where, $type)
    {
        $last = 0;
        do {
            $rows = $this->manager->rows('SELECT ' . $fields . ' FROM ' . $this->modx->getFullTableName($table) . ' t ' . $join
                . ' WHERE t.id > ' . $last . ' AND ' . $where . ' ORDER BY t.id LIMIT 200');
            foreach ($rows as $row) {
                $last = (int)$row['id'];
                $this->scan($type, isset($row['source']) ? (int)$row['source'] : $last, $row['name'], (string)$row['code']);
                if (isset($row['properties'])) {
                    $this->properties($type, $last, $row['name'], (string)$row['properties']);
                }
            }
        } while (count($rows) === 200);
    }

    private function scan($type, $id, $name, $code)
    {
        $key = $type . ':' . $id;
        $this->sources[$key] = array($type, $id, (string)$name);

        // &customFields=`a,b` in a call, 'customFields' => 'a,b' in PHP
        if (preg_match_all('/customFields[\'"]?\]?\s*=>?\s*([`\'"])(.*?)\1/is', $code, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($m as $match) {
                if ($this->isOurs($code, $match[0][1])) {
                    $this->fieldList($key, $match[2][0]);
                }
            }
        }
        if (preg_match('/(?<!\$)\bcustomFields[\'"]?\]?\s*=>?\s*(?:\$|\w+\s*\()/i', $code, $m, PREG_OFFSET_CAPTURE)
            && $this->isOurs($code, $m[0][1])) {
            $this->unknown[$key] = true;
        }
        if (preg_match_all('/\[\+(?:user|view|form|post)\.([^+:\[\]\r\n]+)/i', $code, $m)) {
            $this->mention($key, $m[1]);
        }
        if (preg_match_all('/(?:inputHandler|regRequired|usersList)\s*=\s*`([^`]*)`/i', $code, $m)) {
            foreach ($m[1] as $value) {
                $this->mention($key, preg_split('/[:|,()\s]+/', $value));
            }
        }
        // in the code of snippets and plugins these belong to other forms
        if (!in_array($type, array('snippets', 'plugins', 'modules'), true)
            && preg_match_all('/<(?:input|select|textarea)\b[^>]*?\sname\s*=\s*(["\'])(.*?)(?:\[[^\]]*\])?\1/is', $code, $m)) {
            $this->mention($key, $m[2]);
        }
    }

    /** settings: defaults of the snippet, options of the WebLoginPEFields plugin */
    private function properties($type, $id, $name, $properties)
    {
        if (!preg_match('/customFields|readOnlyFields/i', $properties)) {
            return;
        }
        $key = $type . ':' . $id;
        $values = $this->modx->parseProperties($properties);
        if ($type === 'plugins' && $name === 'WebLoginPEFields') {
            foreach (array('fields', 'hideFields', 'readOnlyFields') as $option) {
                foreach (explode(',', isset($values[$option]) ? $values[$option] : '') as $item) {
                    $item = explode(':', $item, 2);
                    $this->mention($key, array($item[0]));
                }
            }
        } elseif ($type === 'snippets' && isset($this->snippets[strtolower($name)])
            && !empty($values['customFields']) && is_string($values['customFields'])) {
            if (empty($values['customTable']) || strtolower(trim($values['customTable'])) === $this->table) {
                $this->fieldList($key, $values['customFields']);
            }
        }
    }

    private function fieldList($key, $list)
    {
        $chunks = $this->chunks;
        $list = preg_replace_callback('/\{\{\s*([^{}?&]+?)\s*\}\}/', function ($m) use ($chunks) {
            return isset($chunks[$m[1]]) ? $chunks[$m[1]] : $m[0];
        }, $list);
        if (preg_match('/[\[\]{}$]/', $list)) {
            $this->unknown[$key] = true;
        }
        foreach (explode(',', $list) as $name) {
            $name = trim($name);
            if ($name !== '' && !preg_match('/[\[\]{}$]/', $name)) {
                $this->calls[strtolower($name)][$key] = true;
                $this->names[strtolower($name)] = $name;
            }
        }
    }

    private function mention($key, array $names)
    {
        foreach ($names as $name) {
            $name = strtolower(trim($name));
            if ($name !== '') {
                $this->mentions[$name][$key] = true;
            }
        }
    }

    /** is this a call of WebLoginPE, and on our table? Other snippets, such as Jot, have a &customFields too */
    private function isOurs($code, $position)
    {
        $before = substr($code, 0, $position);
        $start = max((int)strrpos($before, '[['), (int)strrpos($before, '[!'));
        $end = strlen($code);
        foreach (array(']]', '!]') as $tag) {
            $found = strpos($code, $tag, $position);
            $end = $found !== false ? min($end, $found) : $end;
        }
        $call = substr($code, $start, $end - $start);
        if (preg_match('/^\[[\[!]\s*([^?&\[\]!:`]+)/', $call, $m)) {
            if (!isset($this->snippets[strtolower(trim($m[1]))])) {
                return false;
            }
        } elseif (stripos($code, 'webloginpe') === false) {
            return false;
        }
        // without &customTable WebLoginPE uses its default table
        $table = preg_match('/customTable[\'"]?\s*=>?\s*([`\'"])\s*(\w+)\s*\1/i', $call, $m) ? strtolower($m[2]) : $this->defaultTable();
        return $table === $this->table;
    }

    /** the table of the calls that do not name one: the settings of the snippet can change it */
    private function defaultTable()
    {
        static $table = null;
        if ($table === null) {
            $table = WlpeFieldsManager::DEFAULT_TABLE;
            foreach ($this->manager->rows('SELECT properties FROM ' . $this->modx->getFullTableName('site_snippets')
                . " WHERE name = 'WebLoginPE' LIMIT 1") as $row) {
                $values = $this->modx->parseProperties((string)$row['properties']);
                if (!empty($values['customTable']) && is_string($values['customTable'])) {
                    $table = strtolower(trim($values['customTable']));
                }
            }
        }
        return $table;
    }

    /** templates and chunks kept in files */
    private function files($base)
    {
        $n = 0;
        foreach (array('assets/templates', 'assets/chunks') as $dir) {
            if (!is_dir($base . $dir)) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . $dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
            foreach ($files as $file) {
                if (!preg_match('/\.(php|html?|tpl|txt)$/i', $file->getFilename()) || !$file->isReadable() || $file->getSize() > self::MAX_FILE_SIZE) {
                    continue;
                }
                if (++$n > self::MAX_FILES) {
                    return;
                }
                $path = substr(str_replace('\\', '/', $file->getPathname()), strlen($base));
                $this->scan('files', $path, $path, (string)file_get_contents($file->getPathname()));
            }
        }
    }
}
