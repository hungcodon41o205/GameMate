<?php $limit=(int)elgg_get_plugin_setting('limit','thewire'); ?>
<input type="hidden" name="op" value="publish">
<textarea name="description" rows="2" placeholder="Bạn đang chơi gì hôm nay?" aria-label="Nội dung bài viết" <?= $limit>0 ? 'maxlength="'.$limit.'"' : '' ?>></textarea>
<div class="gm-tools"><label class="gm-file">＋ Ảnh / Video<input type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" name="media"></label><small>Công khai · Tối đa 2 MB</small></div>
<div class="nx-title">
 <?php if ($limit>0): ?><output><?= $limit ?> ký tự còn lại</output><?php endif ?>
 <button class="elgg-button elgg-button-submit" type="submit">Đăng bài</button>
</div>
