<?php
$stored=$vars['stored'];
?>
<input type="hidden" name="scope" value="<?= htmlspecialchars($vars['scope']) ?>">
<input type="hidden" name="mid" value="<?= (int)$vars['mid'] ?>">
<div class="arc-actions">
<?php if(empty($vars["missing"])): ?><select name="seconds" aria-label="Thời gian nhắc"><?php foreach (GameMate\Archive::TIMES as $sec=>$name): ?><option value="<?= $sec ?>"><?= $name ?></option><?php endforeach ?></select><?php endif ?>
<?php if ($stored): ?><?php if(empty($vars["missing"])): ?><button name="op" value="timer">Cập nhật nhắc</button><?php endif ?><button class="muted" name="op" value="remove">Bỏ lưu</button>
<?php else: ?><button name="op" value="save">Lưu riêng</button><?php endif ?>
</div>
