<?php
use GameMate\Spaces;
$rows=$vars['rows'];
$rx=$vars['rx']??GameMate\ChatMarks::batch('group',(int)($rows[0]['room']??0),'all',$rows);
$uid=elgg_get_logged_in_user_guid();
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
?>
<?php if (!$rows): ?><p>Chưa có tin nhắn. Gửi lời chào cho cả nhóm nhé!</p><?php endif ?>
<?php foreach (array_reverse($rows) as $msg): $u=get_user($msg['author']); ?>
<div id="group-msg-<?= (int)$msg['id'] ?>" class="<?= $uid==$msg['author']?'mine':'' ?>"><small><?= $esc($u?->getDisplayName()) ?> · <?= GameMate\Activity::date($msg['created_at']) ?></small><p><?= Spaces::rich($msg['body']) ?></p><?= GameMate\Media::show('group',$msg['id']) ?><?= !empty($msg['pinned'])?'📌':'' ?><?= elgg_view('gamemate/chatmarks',['scope'=>'group','id'=>$msg['id'],'data'=>$rx[$msg['id']]??[],'writable'=>true]) ?><small><a href="<?= GameMate\Forum::link('group',0,'all',$msg['id']) ?>">↳ <?= !empty($rx[$msg['id']]['count'])?$rx[$msg['id']]['count'].' phản hồi':'Luồng' ?></a> · <a href="<?= htmlspecialchars(elgg_generate_url('gamemate:archive',['scope'=>'group','pick'=>$msg['id']])) ?>">☆ Lưu / nhắc</a></small></div>
<?php endforeach ?>