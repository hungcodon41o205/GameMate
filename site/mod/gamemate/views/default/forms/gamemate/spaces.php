<?php
$op=$vars['op'];
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$c=$vars['custom']??[];
$labels=['channel'=>$c?'Lưu quyền kênh':'Tạo kênh','create'=>'Tạo nhóm','add'=>'Thêm vào nhóm','send'=>'Gửi','kick'=>'Loại','leave'=>'Rời nhóm','report'=>'Gửi báo cáo','hide'=>'Ẩn nội dung','restore'=>'Khôi phục','dismiss'=>'Bỏ qua'];
?>
<input type="hidden" name="op" value="<?= $op ?>">
<input type="hidden" name="ref" value="<?= (int)($vars['ref']??0) ?>">
<div class="sp-form">
<?php if ($op==='channel'): ?>
<input type="hidden" name="channel_id" value="<?= (int)($c['id']??0) ?>">
<input name="body" maxlength="36" required placeholder="Tên kênh" aria-label="Tên kênh" value="<?= $esc($c['name']??'') ?>">
<label>Ai có thể đọc?<select name="tier"><?php foreach (['all'=>'Cả quân đoàn']+GameMate\Social::TIERS as $k=>$label): ?><option value="<?= $k ?>" <?= ($c['tier']??'')===$k?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
<label><input type="checkbox" name="locked" value="yes" <?= !empty($c['readonly_mode'])?'checked':'' ?>> Chỉ chủ và phó đoàn được gửi</label>
<?php elseif ($op==='report'): ?>
<input name="body" required maxlength="300" placeholder="Nêu lý do báo cáo…" aria-label="Lý do báo cáo">
<?php elseif ($op==='create'||$op==='add'): ?>
<?php if ($op==='create'): ?><input name="body" required maxlength="50" placeholder="Tên nhóm" aria-label="Tên nhóm"><?php endif ?>
<small>Chọn bạn bè · Người mới có thể đọc lịch sử nhóm.</small>
<div class="sp-check">
<?php foreach ($vars['friends'] as $id): $u=get_user($id); if (!$u) continue; ?>
<label><input type="checkbox" name="players[]" value="<?= $id ?>"> <?= $esc($u->getDisplayName()) ?></label>
<?php endforeach ?></div>
<?php elseif ($op==='kick'): ?><input type="hidden" name="players[]" value="<?= $vars['player'] ?>">
<?php elseif ($op==='send'): ?><label class="lib-file">Ảnh<input type="file" name="media" accept="image/png,image/jpeg,image/webp" onchange="this.parentNode.firstChild.textContent=this.files.length?'✓ Ảnh':'Ảnh'"></label><input autocomplete="off" maxlength="2000" name="body" aria-label="Tin nhắn nhóm" placeholder="Nhắn tin nhóm…">
<?php endif ?>
<button class="sp-btn <?= in_array($op,['kick','leave','hide'])?'warn':'' ?>" data-action="<?= $op ?>"><?= $labels[$op] ?></button>
</div>
