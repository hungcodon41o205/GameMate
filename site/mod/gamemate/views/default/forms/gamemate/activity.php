<?php
$op=$vars['op'];
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<input type="hidden" name="op" value="<?= $esc($op) ?>">
<?php if (isset($vars['game'])): $poll=$op==='poll'; ?>
<input type="hidden" name="game" value="<?= $esc($vars['game']) ?>">
<div class="act-create">
<label><?= $poll?'Câu hỏi':'Tên sự kiện và cách tham gia' ?><textarea name="body" rows="2" required maxlength="300" placeholder="<?= $poll?'Cả đội muốn chơi bản đồ nào?':'Đấu tập 5v5 · Hẹn tại phòng game…' ?>"></textarea></label>
<?php if ($poll): ?>
<div class="act-options"><?php for ($i=1;$i<=5;$i++): ?><input name="option<?= $i ?>" maxlength="70" <?= $i<=2?'required':'' ?> aria-label="Phương án <?= $i ?>" placeholder="Phương án <?= $i ?><?= $i>2?' · tùy chọn':'' ?>"><?php endfor ?></div>
<?php else: ?><label>Số chỗ tính cả bạn<input type="number" name="capacity" min="2" max="100" value="10" required></label><?php endif ?>
<label><?= $poll?'Hạn bỏ phiếu':'Giờ bắt đầu' ?> · Việt Nam<input type="datetime-local" name="when" required value="<?= (new DateTimeImmutable('+1 day',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d\TH:i') ?>"></label>
<button class="act-btn"><?= $poll?'Đăng bình chọn':'Tạo sự kiện' ?></button></div>
<?php else: ?>
<input type="hidden" name="entry" value="<?= (int)$vars['entry'] ?>">
<?php if ($op==='vote'): ?>
<div class="act-ballot">
<?php foreach ($vars['options'] as $i=>$text):
 $count=$vars['counts'][$i]??0;
 $percent=round($count*100/max(1,$vars['total']));
?>
<label style="--pct:<?= $percent ?>%">
<input type="radio" name="selection" value="<?= $i ?>" <?= $vars['mine']===$i?'checked':'' ?> <?= $vars['ended']?'disabled':'required' ?>>
<span><?= $esc($text) ?></span><b><?= $count ?> · <?= $percent ?>%</b></label>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if (empty($vars['ended'])): ?><button class="act-btn <?= $op==='leave'||$op==='close'?'muted':'' ?>"><?= $esc($vars['label']) ?></button><?php endif ?>
<?php endif ?>
