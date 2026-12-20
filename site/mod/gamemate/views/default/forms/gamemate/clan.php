<?php $c=$vars['group']; ?>
<input type="hidden" name="op" value="settings">
<input type="hidden" name="target" value="<?= (int)$vars['id'] ?>">
<input type="hidden" name="game" value="<?= htmlspecialchars($c['game']) ?>">
<label>Ảnh đại diện<input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"></label>
<label>Ảnh bìa<input type="file" name="banner" accept="image/png,image/jpeg,image/webp"></label>
<small>PNG, JPG hoặc WebP · Tối đa 2 MB mỗi ảnh</small>
<label>Gia nhập<select name="tier"><option value="open">Tham gia ngay</option><option value="review" <?= $c['approval']?'selected':'' ?>>Chủ đoàn duyệt đơn</option></select></label>
<label>Thông báo ghim<textarea name="body" rows="3" maxlength="500" placeholder="Lịch tập, quy định, thông báo…"><?= htmlspecialchars($c['notice']) ?></textarea></label>
<button class="nx-cta" type="submit">Lưu thay đổi</button>
