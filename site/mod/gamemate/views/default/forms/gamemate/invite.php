<?php
foreach (['ref','scope','target','key'] as $field) echo elgg_view('input/hidden',['name'=>$field,'value'=>$vars[$field]??0]);
?>
<div class="iv-actions">
<?php if (isset($vars['roles'])): ?>
<?php if ($vars['roles']): ?><select name="role" aria-label="Vị trí"><?php foreach ($vars['roles'] as $role): ?><option><?= htmlspecialchars($role) ?></option><?php endforeach ?></select><?php endif ?>
<button name="op" value="accept">Tham gia</button><button name="op" value="reject">Từ chối</button>
<?php elseif ($vars['key']): ?><button name="op" value="revoke">Thu hồi</button>
<?php else: ?><button name="op" value="send">+ Mời</button><?php endif ?>
</div>
