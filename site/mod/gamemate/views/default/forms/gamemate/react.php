<input type="hidden" name="op" value="react">
<input type="hidden" name="post" value="<?= $vars['post'] ?>">
<?php foreach(['👍'=>'Thích','🔥'=>'Bùng cháy','❤️'=>'Yêu thích','😂'=>'Vui','😮'=>'Bất ngờ','👏'=>'Tán thưởng'] as $symbol=>$title): $selected=$vars['mine']===$symbol; ?>
<button type="submit" name="emoji" value="<?= $selected?'':$symbol ?>" aria-label="<?= $title ?>" title="<?= $selected?'Gỡ cảm xúc':$title ?>" aria-pressed="<?= $selected?'true':'false' ?>"><?= $symbol ?> <?= $vars['counts'][$symbol]??'' ?></button>
<?php endforeach ?>
