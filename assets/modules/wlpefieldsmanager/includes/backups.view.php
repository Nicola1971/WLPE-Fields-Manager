<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
$wfmList = $wfmBackups->all(); ?>
<div class="wfm-card">
<p><?= wfm_h($wfmLang['backups_intro']) ?> <?= wfm_h($wfmLang['folder']) ?>: <b><?= wfm_h(strpos($wfmDir, $wfmBase) === 0 ? substr($wfmDir, strlen($wfmBase)) : $wfmDir) ?></b></p>
<?php if (!count($wfmList)) { ?><p class="wfm-empty-text"><?= wfm_h($wfmLang['no_backups']) ?></p><?php } else { ?>
<div class="table-responsive"><table class="wfm-table wfm-backups">
<?php foreach ($wfmList as $b) {
    $data = $b['data'];
    $names = array();
    foreach ($data ? $data['fields'] : array() as $field) {
        $names[] = $field['name'] . ' (' . count($field['values']) . ')';
    } ?>
<tr>
    <td><b><?= $data ? date('d/m/Y H:i', $data['date']) : wfm_h($b['name']) ?></b> <small><?= $data ? wfm_h($data['user']) : '' ?></small></td>
    <td><?= wfm_h($data ? implode(', ', $names) : $wfmLang['invalid_file']) ?></td>
    <td><?= wfm_size($b['size']) ?></td>
    <td class="wfm-actions"><?php foreach (array('restore' => 'fa-undo', 'download' => 'fa-download', 'remove' => 'fa-trash') as $do => $icon) { if (($do === 'restore' && !$data) || ($do === 'remove' && !$wfmCanDelete)) { continue; } ?>
        <form method="post" action="<?= wfm_h($wfmUrl) ?>"<?= $do === 'remove' ? ' data-ask="' . wfm_h($wfmLang['ask_remove']) . '"' : '' ?>>
            <input type="hidden" name="wfm_do" value="<?= $do ?>" /><input type="hidden" name="wfm_token" value="<?= wfm_h($wfmToken) ?>" /><input type="hidden" name="wfm_file" value="<?= wfm_h($b['name']) ?>" />
            <button type="submit" class="btn btn-sm btn-secondary"><i class="fa <?= $icon ?>"></i> <?= wfm_h($wfmLang[$do === 'remove' ? 'b_delete' : 'b_' . $do]) ?></button>
        </form><?php } ?></td>
</tr>
<?php } ?>
</table></div>
<?php } ?>
</div>
