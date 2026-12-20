<input type="hidden" name="guid" value="<?= (int) $vars['post']->guid ?>">
<details class="gm-remove">
 <summary><?= elgg_echo('lfg:close') ?></summary>
 <label><input type="checkbox" required name="confirm" value="yes"> <?= elgg_echo('lfg:confirm') ?></label>
 <?= elgg_view('input/submit', ['text' => elgg_echo('lfg:close')]) ?>
</details>
