<?php
foreach (['code','tab','op'] as $field) echo elgg_view('input/hidden',['name'=>$field,'value'=>$vars[$field]]);
if ($vars['op']==='bio'): ?>
<textarea maxlength="140" name="bio" placeholder="Giới thiệu ngắn về bạn…" aria-label="Giới thiệu"><?= htmlspecialchars($vars['bio']) ?></textarea>
<?php endif ?>
<button class="rw-btn" data-op="<?= $vars['op'] ?>" data-code="<?= htmlspecialchars($vars['code']) ?>"><?= htmlspecialchars($vars['label']) ?></button>
