<?php
echo elgg_view('input/hidden', ['name' => 'game', 'value' => $vars['key']]);
?>
<details class="gm-remove">
 <summary><?= elgg_echo('gm:delete') ?></summary>
 <label><input type="checkbox" name="confirm" value="yes" required> <?= elgg_echo('gm:confirm') ?></label>
 <?= elgg_view('input/submit', ['text' => elgg_echo('gm:delete'), 'class' => 'elgg-button elgg-button-delete']) ?>
</details>
