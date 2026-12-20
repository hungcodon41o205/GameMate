<input type="hidden" name="op" value="<?= htmlspecialchars($vars['op']) ?>">
<?php foreach ($vars['values'] as $key=>$value): ?>
<input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars((string)$value) ?>">
<?php endforeach ?>
<?php $talk=in_array($vars['op'],['chat','clan_chat'],true); $dm=$vars['op']==='chat'; if ($dm): ?>
<div class="gm-tools dm-tools">
<input type="hidden" name="reply" value="0">
<button type="button" class="gm-clear" hidden></button>
<label class="gm-file" title="Ảnh tối đa 2 MB"><?= elgg_view_icon('image') ?><input type="file" name="media" aria-label="Gửi ảnh" accept="image/jpeg,image/png,image/webp"></label>
<small aria-live="polite"></small>
<details class="dm-emoji"><summary aria-label="Chọn cảm xúc"><?= elgg_view_icon('smile') ?></summary><div>
<?php foreach(['😀','🔥','💜','👍','🎮'] as $emoji): ?><button class="gm-insert" type="button"><?= $emoji ?></button><?php endforeach ?>
</div></details></div>
<?php elseif ($talk): ?>
<div class="gm-tools"><input type="hidden" name="reply" value="0"><button type="button" class="gm-clear" hidden></button>
<label class="gm-file">＋ Ảnh<input type="file" name="media" accept="image/jpeg,image/png,image/webp"></label>
<?php foreach(['😀','🔥','💜','👍','🎮'] as $emoji): ?><button class="gm-insert" type="button"><?= $emoji ?></button><?php endforeach ?>
<small>2 MB</small></div>
<?php endif ?>
<?php if ($vars['limit']): ?>
<textarea name="body" rows="<?= !$dm && $vars['limit']>100?2:1 ?>" maxlength="<?= $vars['limit'] ?>" placeholder="<?= $dm?'Nhắn tin…':htmlspecialchars($vars['placeholder']) ?>" aria-label="<?= htmlspecialchars($vars['placeholder']) ?>" <?= ($talk || $vars['op']==='alias')?'':'required' ?>></textarea>
<?php endif ?>
<?php if ($vars['op']==='tier'): ?>
<select name="tier" aria-label="Chọn tier">
<?php foreach (GameMate\Social::TIERS as $key=>$label): ?><option value="<?= $key ?>" <?= $vars['values']['current']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach ?>
</select>
<?php endif ?>
<button class="nx-cta" type="submit" aria-label="<?= htmlspecialchars($vars['button']) ?>"><?= $dm?elgg_view_icon('paper-plane'):htmlspecialchars($vars['button']) ?></button>
