<input type="hidden" name="post" value="<?= $vars['post']->guid ?>">
<?php if (isset($vars['launch'])): ?>
<button name="op" type="submit" value="<?= $vars['launch']?'stop':'launch' ?>" class="nx-cta" <?= !$vars['full']&&!$vars['launch']?'disabled':'' ?>><?= $vars['launch']?'Dừng đếm ngược':'Bắt đầu · 10 giây' ?></button>
<?php else: ?>
<label>Vị trí của bạn<select name="role"><?php foreach ($vars['roles'] as $role): ?><option <?= $role===$vars['me']['role']?'selected':'' ?>><?= htmlspecialchars($role) ?></option><?php endforeach ?></select></label>
<button type="submit" name="op" value="choose">Lưu vị trí</button>
<button type="submit" name="op" value="<?= $vars['me']['ready']?'wait':'ready' ?>" class="nx-cta"><?= $vars['me']['ready']?'Hủy sẵn sàng':'Tôi đã sẵn sàng' ?></button>
<?php endif ?>
