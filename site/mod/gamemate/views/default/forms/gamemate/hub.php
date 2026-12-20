<input type="hidden" name="op" value="<?= $vars['op'] ?>">
<?php if ($vars['op']==='cancel'): ?>
<input type="hidden" name="guid" value="<?= (int)$vars['guid'] ?>">
<details class="gm-remove"><summary>Hủy buổi chơi</summary>
<label><input type="checkbox" name="confirm" value="yes" required> Xóa buổi này khỏi lịch và báo cho người đã tham gia hoặc đang chờ. Không thể hoàn tác.</label>
<button class="elgg-button elgg-button-delete" type="submit">Xác nhận hủy buổi</button></details>
<?php return; endif ?>
<?php if ($vars['op']==='rate'): ?>
<input type="hidden" name="guid" value="<?= (int)$vars['guid'] ?>">
<input type="hidden" name="target" value="<?= (int)$vars['target'] ?>">
<label>Số sao<select name="stars"><?php foreach ([5,4,3,2,1] as $s): ?><option value="<?= $s ?>"><?= str_repeat('★',$s) ?></option><?php endforeach ?></select></label>
<label>Ghi nhận sau trận<select name="feedback"><option value="">Không chọn</option>
<?php foreach (GameMate\Hub::FEEDBACK as $value=>$label): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach ?>
</select></label><small>Nhận xét chỉ hiện với hai người. Số sao được tính vào uy tín công khai.</small>
<textarea name="review" maxlength="270" aria-label="Nhận xét" placeholder="Nhận xét về đồng đội"></textarea>
<?php endif ?>
<button type="submit" class="elgg-button elgg-button-submit"><?= $vars['op']==='rate' ? 'Gửi đánh giá' : 'Đánh dấu tất cả đã đọc' ?></button>
