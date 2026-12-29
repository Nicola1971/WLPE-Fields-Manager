<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
?>
<div class="wfm-card">
<ul class="wfm-help">
<?php foreach (array('help_users', 'help_calls', 'help_rename', 'help_delete', 'help_migrate', 'help_limits') as $k) { ?><li><?= wfm_h($wfmLang[$k]) ?></li><?php } ?>
</ul>
</div>
