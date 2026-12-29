<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
?>
<div class="wfm-card">
<h2><?= wfm_h(wfm_ph($wfmLang['confirm_title'], array('n' => count($wfmSelected)))) ?></h2>
<p><?= wfm_h($wfmLang['confirm_backup']) ?></p>
<form method="post" action="<?= wfm_h($wfmUrl) ?>">
<input type="hidden" name="wfm_do" value="delete" /><input type="hidden" name="wfm_token" value="<?= wfm_h($wfmToken) ?>" />
<div class="table-responsive"><table class="wfm-table">
<thead><tr><th><?= wfm_h($wfmLang['c_field']) ?></th><th><?= wfm_h($wfmLang['c_users']) ?></th><th><?= wfm_h($wfmLang['c_calls']) ?></th><th><?= wfm_h($wfmLang['mentions_title']) ?></th></tr></thead>
<tbody>
<?php $wfmInCalls = false;
foreach ($wfmSelected as $name) {
    $calls = $wfmUsage->calls($name);
    $mentions = $wfmUsage->mentions($name);
    $wfmInCalls = $wfmInCalls || count($calls); ?>
<tr>
    <td><input type="hidden" name="wfm_sel[]" value="<?= WlpeFieldsManager::key($name) ?>" /><b><?= wfm_h($name) ?></b></td>
    <td><?= $wfmFilled[$name] ? '<b>' . $wfmFilled[$name] . '</b>' : '<span class="wfm-zero">0</span>' ?></td>
    <td><?= count($calls) ? wfm_places($wfmLang, $calls) : '<span class="wfm-zero">' . wfm_h($wfmLang['nowhere']) . '</span>' ?></td>
    <td><?= count($mentions) ? wfm_places($wfmLang, $mentions) : '<span class="wfm-zero">' . wfm_h($wfmLang['nowhere']) . '</span>' ?></td>
</tr>
<?php } ?>
</tbody></table></div>
<?php if ($wfmInCalls) { ?><div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['delete_calls']) ?></div><?php } ?>
<?php if (count($wfmUsage->unknown())) { ?><div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['unknown_calls']) ?><?= wfm_places($wfmLang, $wfmUsage->unknown()) ?></div><?php } ?>
<div class="wfm-buttons"><button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> <?= wfm_h($wfmLang['delete_now']) ?></button> <a class="btn btn-secondary" href="<?= wfm_h($wfmUrl) ?>"><?= wfm_h($wfmLang['cancel']) ?></a></div>
</form>
</div>
