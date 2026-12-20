<?php
$post = $vars['post'];
$op = $vars['op'];
$confirm = in_array($op, ['remove','leave','reject'], true);
?>
<input type="hidden" name="guid" value="<?= (int) $post->guid ?>">
<input type="hidden" name="op" value="<?= $op ?>">
<input type="hidden" name="target" value="<?= (int) ($vars['target'] ?? 0) ?>">
<?php if ($op==='quick'): ?><button class="nx-cta" type="submit">⚡ Vào nhanh · <?= htmlspecialchars($vars['position']) ?></button><?php return; endif ?>
<?php if ($op === 'apply'): ?>
 <div class="lfg-form">
  <label><?= elgg_echo('lfg:role') ?>
   <select required name="position">
    <?php foreach ((array) $post->positions as $role): ?>
     <option <?= $role === $vars['preferred'] ? 'selected' : '' ?>><?= htmlspecialchars($role) ?></option>
    <?php endforeach ?>
   </select>
  </label>
  <label><?= elgg_echo('team:note') ?><textarea name="note" rows="3" maxlength="300"></textarea></label>
 </div>
<?php endif ?>
<?php if ($confirm): ?>
 <details class="gm-decision"><summary><?= elgg_echo('team:' . $op) ?></summary>
 <label><input type="checkbox" name="confirm" value="yes" required> <?= elgg_echo('team:confirm:' . $op) ?></label>
<?php endif ?>
<button type="submit" class="elgg-button <?= $confirm ? 'elgg-button-delete' : 'elgg-button-submit' ?>" data-team="<?= $op ?>"><?= elgg_echo('team:' . $op) ?></button>
<?php if ($confirm): ?></details><?php endif ?>
