<?php
use GameMate\Rules;
$key=$vars['game'];
$policy=$vars['policy'];
$op=$vars['op'];
$e=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
foreach(['game'=>$key,'revision'=>$policy['revision'],'op'=>$op] as $k=>$value) echo elgg_view('input/hidden',['name'=>$k,'value'=>$value]);
?>
<?php if($op==='accept'): ?>
<label class="qr-check"><input required type="checkbox" name="agree" value="yes"> Tôi đã đọc và đồng ý với nội quy phiên bản <?= $policy['revision'] ?>.</label>
<button>Xác nhận nội quy</button>
<?php elseif($op==='reset'): ?>
<p>Gỡ các điều kiện của cộng đồng và trở về chế độ theo tin tuyển. Lịch sử vẫn được giữ.</p>
<button class="muted">Xác nhận đặt lại</button>
<?php else: ?>
<div class="qr-grid">
<?php foreach(Rules::MODES as $k=>$label): $rule=$policy[$k]; ?>
<div class="qr-pane"><h3><?= $label ?></h3>
<label>Quyền vào nhanh<select name="<?= $k ?>_access"><?php foreach(Rules::ACCESS as $value=>$caption): ?><option value="<?= $value ?>" <?= $rule['access']===$value?'selected':'' ?>><?= $caption ?></option><?php endforeach ?></select></label>
<label>Rank tối thiểu<select name="<?= $k ?>_rank"><option value="">Không giới hạn</option><?php foreach(GameMate\Profiles::games()[$key]['ranks'] as $rank): ?><option <?= $rule['rank']===$rank?'selected':'' ?>><?= $e($rank) ?></option><?php endforeach ?></select></label>
<label class="qr-check"><input type="checkbox" value="yes" name="<?= $k ?>_mic" <?= $rule['mic']?'checked':'' ?>> Yêu cầu mic</label></div>
<?php endforeach ?></div>
<label>Nội quy cần xác nhận<textarea name="rules" maxlength="1200" rows="4" placeholder="Để trống nếu không cần xác nhận"><?= $e($policy['rules']) ?></textarea></label>
<p>Rank hoặc mic sẽ yêu cầu hồ sơ đúng game. Khi chỉ duyệt thủ công, hai điều kiện này không áp dụng. Thay đổi có hiệu lực cả với tin đã đăng. Nếu có nội quy, người chơi cần xác nhận lại sau mỗi lần cập nhật.</p>
<button>Công bố quy tắc</button>
<?php endif ?>
