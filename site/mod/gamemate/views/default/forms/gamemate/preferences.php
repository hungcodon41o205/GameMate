<?php
use GameMate\Preferences;
if (isset($vars['topic'])): ?>
<input name="topic" value="<?= $vars['topic'] ?>" type="hidden">
<button class="pf-btn" name="op" value="seen">Đánh dấu mục này đã đọc</button>
<?php return; endif;
$p=$vars['p'];
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$muted=explode(',',$p['muted']);
?>
<div class="pf-grid">
<section>
<h2>Trạng thái của bạn</h2>
<div class="pf-modes">
<?php foreach (Preferences::MODES as $k=>$name): ?><label><input type="radio" name="mode" value="<?= $k ?>" <?= $p['mode']===$k?'checked':'' ?>><i class="gm-dot active" data-state="<?= $k ?>"></i><?= $name ?></label><?php endforeach ?>
</div>
<p>Ẩn mình hiển thị bạn là ngoại tuyến và ẩn tín hiệu đang nhập. Không làm phiền tạm ẩn số trên chuông.</p>
<label>Đang chơi<select name="game"><option value="">Không chọn game</option>
<?php foreach (GameMate\Profiles::games() as $k=>$g): ?><option value="<?= $k ?>" <?= $p['game']===$k?'selected':'' ?>><?= $esc($g['name']) ?></option><?php endforeach ?></select></label>
<label>Lời nhắn · tối đa 100 ký tự<input name="note" maxlength="100" placeholder="Cần một Support leo hạng tối nay…" value="<?= $esc($p['note']) ?>"></label>
<label>Ai được xem game và lời nhắn?<select name="audience"><?php foreach (Preferences::AUDIENCES as $k=>$name): ?><option value="<?= $k ?>" <?= $p['audience']===$k?'selected':'' ?>><?= $name ?></option><?php endforeach ?></select></label>
<label>Tự xóa trạng thái, game và lời nhắn<select name="duration">
<?php if ($p['expires']): ?><option value="keep">Giữ thời hạn hiện tại</option><?php endif ?>
<?php foreach (Preferences::DURATIONS as $k=>$name): ?><option value="<?= $k ?>" <?= !$p['expires'] && !$k?'selected':'' ?>><?= $name ?></option><?php endforeach ?>
</select></label>
</section>
<section>
<h2>Thông báo im lặng</h2>
<p>Chọn mục không tính vào số trên chuông. Bạn vẫn có thể xem tất cả thông báo trong hộp thư.</p>
<?php foreach (Preferences::TOPICS as $k=>$name): ?>
<label class="pf-switch"><span><?= $name ?></span><input name="muted[]" type="checkbox" value="<?= $k ?>" <?= in_array($k,$muted,true)?'checked':'' ?>></label>
<?php endforeach ?>
<p>Các mục im lặng được giữ nguyên khi bạn xóa trạng thái.</p>
</section></div>
<div class="pf-actions"><button class="pf-btn" name="op" value="save">Lưu thay đổi</button><button class="pf-btn alt" name="op" value="reset">Xóa trạng thái</button></div>
