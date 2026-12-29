<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
$wfmColumns = $wfmFields->columns();
$wfmUnknown = $wfmUsage->unknown();
$wfmMissing = $wfmUsage->missing($wfmColumns);
?>
<div class="wfm-card">
<?php if (!count($wfmColumns)) { ?><p class="wfm-empty-text"><?= wfm_h($wfmLang['no_fields']) ?></p><?php } else { ?>
<form method="post" action="<?= wfm_h($wfmUrl) ?>">
<input type="hidden" name="wfm_do" value="confirm" /><input type="hidden" name="wfm_token" value="<?= wfm_h($wfmToken) ?>" />
<div class="wfm-toolbar">
    <span class="wfm-info"><?= wfm_h(wfm_ph($wfmLang['summary'], array('fields' => count($wfmColumns), 'users' => $wfmUsers))) ?> <code><?= wfm_h($wfmFields->table()) ?></code></span>
<?php if ($wfmCanDelete) { ?>
    <button type="button" class="btn btn-secondary" id="wfmUnused" title="<?= wfm_h($wfmLang['select_unused_help']) ?>"><i class="fa fa-check-square-o"></i> <?= wfm_h($wfmLang['select_unused']) ?></button>
    <button type="submit" class="btn btn-danger" id="wfmDelete"><i class="fa fa-trash"></i> <?= wfm_h($wfmLang['delete_selected']) ?><span></span></button>
<?php } ?>
</div>
<div class="table-responsive"><table class="wfm-table wfm-list">
<thead><tr>
<?php if ($wfmCanDelete) { ?>    <th class="wfm-tight"><input type="checkbox" id="wfmAll" aria-label="<?= wfm_h($wfmLang['select_all']) ?>" /></th>
<?php } ?>
    <th><?= wfm_h($wfmLang['c_field']) ?></th><th><?= wfm_h($wfmLang['c_type']) ?></th><th><?= wfm_h($wfmLang['c_users']) ?></th><th><?= wfm_h($wfmLang['c_calls']) ?></th><th></th>
</tr></thead>
<tbody>
<?php foreach ($wfmColumns as $name => $column) {
    $name = (string)$name;
    $key = WlpeFieldsManager::key($name);
    $n = $wfmFilled[$name];
    $calls = $wfmUsage->calls($name);
    $mentions = $wfmUsage->mentions($name); ?>
<tr>
<?php if ($wfmCanDelete) { ?>    <td class="wfm-tight"><input type="checkbox" class="wfm-check" name="wfm_sel[]" value="<?= $key ?>" aria-label="<?= wfm_h($name) ?>"<?= !$n && !count($calls) ? ' data-unused' : '' ?> /></td>
<?php } ?>
    <td><button type="button" class="wfm-more" aria-expanded="false" aria-controls="wfm-<?= $key ?>"><i class="fa fa-angle-right" aria-hidden="true"></i> <?= wfm_h($name) ?></button></td>
    <td><?= wfm_h($column['type']) ?></td>
    <td><?= $n ? '<b>' . $n . '</b>' : '<span class="wfm-zero">0</span>' ?></td>
    <td><?= count($calls) ? '<span class="wfm-badge wfm-ok">' . count($calls) . '</span>' : '<span class="wfm-badge">' . wfm_h($wfmLang['in_no_call']) . '</span>' ?></td>
    <td class="wfm-actions wfm-tight">
        <a class="btn btn-sm btn-secondary" href="<?= wfm_h($wfmUrl . '&wfm_rename=' . $key) ?>"><i class="fa fa-pencil"></i> <?= wfm_h($wfmLang['b_rename']) ?></a>
<?php if ($wfmCanDelete) { ?>        <button type="submit" class="btn btn-sm btn-secondary" name="wfm_one" value="<?= $key ?>"><i class="fa fa-trash"></i> <?= wfm_h($wfmLang['b_delete']) ?></button>
<?php } ?>
    </td>
</tr>
<tr class="wfm-details" id="wfm-<?= $key ?>" hidden>
<?php if ($wfmCanDelete) { ?>    <td></td>
<?php } ?>
    <td colspan="5"><div class="wfm-cols">
        <div><b><?= wfm_h($wfmLang['common_values']) ?></b>
            <?php if ($n) { ?><ul class="wfm-places"><?php foreach ($wfmFields->commonValues($name) as $v) { ?><li><?= wfm_h(wfm_value($v[0])) ?> <small>(<?= $v[1] ?>)</small></li><?php } ?></ul><?php } else { ?><div class="wfm-zero"><?= wfm_h($wfmLang['no_values']) ?></div><?php } ?></div>
        <div><b><?= wfm_h($wfmLang['calls_title']) ?></b><?= count($calls) ? wfm_places($wfmLang, $calls) : '<div class="wfm-zero">' . wfm_h($wfmLang['nowhere']) . '</div>' ?></div>
        <div><b><?= wfm_h($wfmLang['mentions_title']) ?></b><?= count($mentions) ? wfm_places($wfmLang, $mentions) : '<div class="wfm-zero">' . wfm_h($wfmLang['nowhere']) . '</div>' ?></div>
    </div></td>
</tr>
<?php } ?>
</tbody></table></div>
</form>
<?php } ?>
<?php if (count($wfmMissing)) { ?>
<div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['missing']) ?>
<?php foreach ($wfmMissing as $name) { ?><div><b><?= wfm_h($name) ?></b><?= wfm_places($wfmLang, $wfmUsage->calls($name)) ?></div><?php } ?></div>
<?php } ?>
<?php if (count($wfmUnknown)) { ?>
<div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['unknown_calls']) ?><?= wfm_places($wfmLang, $wfmUnknown) ?></div>
<?php } ?>
</div>
<div class="wfm-card">
<h3><?= wfm_h($wfmLang['add_title']) ?></h3>
<form method="post" action="<?= wfm_h($wfmUrl) ?>" class="wfm-form">
    <input type="hidden" name="wfm_do" value="add" /><input type="hidden" name="wfm_token" value="<?= wfm_h($wfmToken) ?>" />
    <div class="wfm-field"><label for="wfmName"><?= wfm_h($wfmLang['f_name']) ?></label><input type="text" class="form-control" id="wfmName" name="wfm_name" maxlength="64" pattern="[A-Za-z_][A-Za-z0-9_]*" title="<?= wfm_h($wfmLang['name_rule']) ?>" autocomplete="off" required /></div>
    <div class="wfm-field"><label for="wfmType"><?= wfm_h($wfmLang['c_type']) ?></label><select class="form-control" id="wfmType" name="wfm_type"><option value="varchar"><?= wfm_h($wfmLang['type_short']) ?></option><option value="text"><?= wfm_h($wfmLang['type_long']) ?></option></select></div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> <?= wfm_h($wfmLang['b_add']) ?></button>
</form>
<p class="wfm-note"><?= wfm_h($wfmLang['add_note']) ?></p>
</div>
