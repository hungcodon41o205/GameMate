<?php
foreach(['op','target','clan'] as $key) echo elgg_view('input/hidden',['name'=>$key,'value'=>$vars[$key]]);
$op=$vars['op'];
?>
<div class="cmd-fields">
<?php if($op==='redeem') echo elgg_view('input/hidden',['name'=>'body','value'=>$vars['value']]); ?>
<?php if($op==='alias'): ?><label>Biệt danh trong quân đoàn<input name="body" maxlength="32" placeholder="Để trống để dùng tên gốc" value="<?= htmlspecialchars($vars['value']) ?>"></label><?php endif ?>
<?php if(in_array($op,['warn','ban'])): ?><label>Lý do<input name="body" required maxlength="250"></label><?php endif ?>
<?php if($op==='create'): ?><label>Số lượt sử dụng<input type="number" min="1" max="100" value="5" name="quota" required></label><?php endif ?>
<?php if(in_array($op,['create','ban'])): ?><label>Thời hạn<select name="seconds"><?php foreach(GameMate\Command::TIMES as $n=>$label): ?><option value="<?= $n ?>" <?= $n===86400?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label><?php endif ?>
<?php if($op==='ban'): ?><label class="cmd-confirm"><input name="confirm" type="checkbox" value="yes" required> Xác nhận loại khỏi đoàn và cấm tạm thời</label><?php endif ?>
<button class="<?= in_array($op,['ban','revoke'])?'muted':'' ?>"><?= ['alias'=>'Lưu biệt danh','warn'=>'Gửi cảnh cáo','ban'=>'Cấm thành viên','lift'=>'Gỡ cấm','create'=>'Tạo liên kết','revoke'=>'Thu hồi','redeem'=>'Tham gia quân đoàn'][$op] ?></button>
</div>
