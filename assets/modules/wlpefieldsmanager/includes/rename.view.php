<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
$name = $wfmSelected[0];
$calls = $wfmUsage->calls($name);
$mentions = $wfmUsage->mentions($name); ?>
<div class="wfm-card">
<h2><?= wfm_h(wfm_ph($wfmLang['rename_title'], array('name' => $name))) ?></h2>
<p><?= wfm_h(wfm_ph($wfmLang['rename_intro'], array('n' => $wfmFilled[$name]))) ?></p>
<form method="post" action="<?= wfm_h($wfmUrl) ?>">
    <input type="hidden" name="wfm_do" value="rename" /><input type="hidden" name="wfm_token" value="<?= wfm_h($wfmToken) ?>" /><input type="hidden" name="wfm_one" value="<?= WlpeFieldsManager::key($name) ?>" />
    <div class="wfm-form"><div class="wfm-field"><label for="wfmName"><?= wfm_h($wfmLang['f_new_name']) ?></label><input type="text" class="form-control" id="wfmName" name="wfm_name" value="<?= wfm_h($name) ?>" maxlength="64" pattern="[A-Za-z_][A-Za-z0-9_]*" title="<?= wfm_h($wfmLang['name_rule']) ?>" autocomplete="off" required autofocus /></div></div>
<?php if (count($calls)) { ?>
    <div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['rename_calls']) ?><?= wfm_places($wfmLang, $calls) ?></div>
<?php } if (count($mentions)) { ?>
    <div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['rename_mentions']) ?><?= wfm_places($wfmLang, $mentions) ?></div>
<?php } if (!count($calls) && !count($mentions)) { ?>
    <p class="wfm-note"><?= wfm_h($wfmLang['rename_free']) ?></p>
<?php } if (count($wfmUsage->unknown())) { ?>
    <div class="wfm-warnbox wfm-impact"><?= wfm_h($wfmLang['unknown_calls']) ?><?= wfm_places($wfmLang, $wfmUsage->unknown()) ?></div>
<?php } ?>
    <div class="wfm-buttons"><button type="submit" class="btn btn-primary"><i class="fa fa-pencil"></i> <?= wfm_h($wfmLang['b_rename']) ?></button> <a class="btn btn-secondary" href="<?= wfm_h($wfmUrl) ?>"><?= wfm_h($wfmLang['cancel']) ?></a></div>
</form>
</div>
