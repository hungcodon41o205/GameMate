<?php
$op=$vars['op'];
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
foreach (['op','entry','level','season','round','match','sort','offset'] as $key) if (isset($vars[$key])) echo elgg_view('input/hidden',['name'=>$key,'value'=>$vars[$key]]);
?>
<div class="ar-fields">
<?php if ($op==='publish'||$op==='clip'): ?>
<label>Trò chơi<select name="game"><?php foreach (GameMate\Profiles::games() as $k=>$g): ?><option value="<?= $k ?>" <?= $k===$vars['game']?'selected':'' ?>><?= $esc($g['name']) ?></option><?php endforeach ?></select></label>
<label><?= $op==='clip'?'Tiêu đề video':'Tên giải đấu' ?><input name="body" maxlength="120" required></label>
<?php if ($op==='publish'): ?>
<label>Quy mô<select name="slots"><?php foreach ([2,4,8] as $n): ?><option value="<?= $n ?>"><?= $n ?> đội</option><?php endforeach ?></select></label>
<label>Giờ thi đấu dự kiến · Hạn đăng ký (UTC+7)<input type="datetime-local" name="starts" required value="<?= (new DateTimeImmutable('+1 day',GameMate\Recruitment::zone()))->format('Y-m-d\TH:i') ?>"></label>
<label>Thể lệ và cách liên hệ<textarea name="rules" rows="2" maxlength="500"></textarea></label>
<?php else: ?><label>Video MP4 hoặc WebM · Tối đa 2 MB<input type="file" name="media" accept="video/webm,video/mp4" required></label><?php endif ?>
<small>Nội dung sẽ xuất hiện trong cộng đồng game đã chọn.</small>
<?php elseif ($op==='join'): ?>
<label>Tên đội<input name="name" required maxlength="48"></label>
<label>Danh sách thành viên trong game<textarea name="roster" required maxlength="350" placeholder="Nhập tên trong game, không ghi thông tin riêng tư"></textarea></label>
<?php elseif ($op==='score'): ?>
<div class="ar-score"><input type="number" min="0" max="99" required name="left" aria-label="Điểm đội trên"><span>–</span><input type="number" min="0" max="99" required name="right" aria-label="Điểm đội dưới"></div>
<?php elseif (isset($vars['game'])): ?><input type="hidden" name="game" value="<?= $esc($vars['game']) ?>"><?php endif ?>
<button data-op="<?= $op ?>" class="ar-btn <?= in_array($op,['cancel','leave','undo','remove'])?'alt':'' ?>"><?= $esc($vars['label']) ?></button>
</div>
