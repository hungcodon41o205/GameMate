<?php
foreach(['scope','mid'] as $key) echo elgg_view('input/hidden',['name'=>$key,'value'=>$vars[$key]]);
?>
<div class="lib-controls">
<?php foreach($vars['buttons'] as $op=>$text): ?>
<button name="op" value="<?= $op ?>"><?= $text ?></button>
<?php endforeach ?>
<?php if(!empty($vars['targets'])): ?>
<label>Chọn nơi nhận<select name="to" required><option value="">Bạn bè, nhóm hoặc kênh…</option>
<?php foreach($vars['targets'] as $key=>$name): ?><option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($name) ?></option><?php endforeach ?></select></label>
<button name="op" value="forward"><?= elgg_view_icon('share') ?> Chuyển tiếp</button>
<?php endif ?></div>
