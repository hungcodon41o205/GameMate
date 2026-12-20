<?php
use GameMate\Hub;
use GameMate\Friends;
use GameMate\Team;
elgg_require_css('gamemate/connect');
$uid=elgg_get_logged_in_user_guid();
$scope=$vars['scope'];
$ref=$vars['ref'];
$db=Hub::db();
$pending=$db->fetchAllAssociativeIndexed('SELECT recipient,id,sender FROM '.Hub::table('invites').' WHERE scope=? AND ref=? AND created_at>?',[$scope,$ref,time()-604800]);
$members=$scope==='team'?array_keys($vars['slots']):$db->fetchFirstColumn('SELECT player FROM '.Hub::table('clan_members').' WHERE clan=?',[$ref]);
$count=0;
?>
<details class="iv-box"><summary>Mời bạn bè vào <?= $scope==='team'?'đội':'quân đoàn' ?> <small><?= count($pending) ?> đang chờ</small></summary>
<?php foreach (array_diff(Friends::ids($uid),$members) as $target):
    if (Friends::blocked($uid,$target)||!($u=get_user($target))) continue;
    $count++;
    $row=$pending[$target]??null;
    $issue=$scope==='team'?Team::issue($vars['post'],$target):null;
?>
<div class="iv-row" data-target="<?= $target ?>"><img src="<?= htmlspecialchars($u->getIconURL('small')) ?>" alt=""><strong><?= htmlspecialchars($u->getDisplayName()) ?></strong>
<?php if ($row && $row['sender']!=$uid): ?>Đã mời
<?php elseif (!$row && $issue): ?><small><?= ['profile'=>'Thiếu hồ sơ','mic'=>'Cần mic','rank'=>'Khác hạng'][$issue] ?></small>
<?php else: echo elgg_view_form('gamemate/invite',[],compact('target','scope','ref')+['key'=>$row['id']??0]); endif ?>
</div>
<?php endforeach ?>
<?php if (!$count): ?><p>Chưa có bạn bè để mời. <a href="<?= elgg_generate_url('gamemate:friends',['tab'=>'discover']) ?>">Tìm bạn chơi →</a></p><?php endif ?>
</details>
