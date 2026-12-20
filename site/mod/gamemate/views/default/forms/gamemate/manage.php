<input type="hidden" name="id" value="<?= (int)$vars['id'] ?>">
<input type="hidden" name="room" value="<?= (int)($vars['room']??0) ?>">
<?php if (isset($vars['alert'])): ?>
<button type="submit" name="op" value="open" class="gm-notice <?= $vars['seen']?'':'fresh' ?>"><?= $vars['alert'] ?></button>
<?php elseif (!empty($vars['cover'])): ?>
<input type="file" name="media" accept="image/jpeg,image/png,image/webp" required aria-label="Ảnh bìa">
<button type="submit" name="op" value="cover" class="nx-cta">Lưu ảnh bìa</button>
<?php else: ?>
<?php if ($vars['pin']): ?><button type="submit" name="op" value="pin"><?= $vars['pinned']?'Bỏ ghim':($vars['room']?'Ghim cho đoàn':'Ghim cho tôi') ?></button><?php endif ?>
<?php if ($vars['edit']): ?>
<details><summary>Chỉnh sửa</summary><textarea name="body" maxlength="2000" aria-label="Sửa nội dung"><?= htmlspecialchars($vars['text']) ?></textarea><button type="submit" name="op" value="edit">Lưu sửa đổi</button></details>
<details><summary>Thu hồi</summary><button type="submit" name="op" value="recall">Thu hồi cho mọi người</button></details>
<?php endif ?>
<details><summary>Xóa</summary><button type="submit" name="op" value="hide">Xóa phía tôi</button></details>
<?php endif ?>
