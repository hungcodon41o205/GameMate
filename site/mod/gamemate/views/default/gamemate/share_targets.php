<?php
use GameMate\Hub;
use GameMate\Friends;
$uid=elgg_get_logged_in_user_guid();
if (!$uid || !empty($GLOBALS['gm_targets_shown'])) return;
$GLOBALS['gm_targets_shown']=true;
$esc=fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$targets=[];
foreach (Friends::ids($uid) as $id) {
    $user=get_user($id);
    if ($user && !$user->isBanned() && !Friends::blocked($uid,$id)) {
        $targets[]=['Bạn bè',$user->getDisplayName(),elgg_generate_url('gamemate:chat',['peer'=>$id])];
    }
}
foreach (Hub::db()->fetchAllKeyValue('SELECT g.id,g.name FROM '.Hub::table('circles').' g JOIN '.Hub::table('circle_members').' m ON g.id=m.room WHERE m.player=?',[$uid]) as $id=>$label) {
    $targets[]=['Nhóm',$label,elgg_generate_url('gamemate:groups',['room'=>$id])];
}
foreach (Hub::db()->fetchAllKeyValue('SELECT c.id,c.name FROM '.Hub::table('clans').' c JOIN '.Hub::table('clan_members').' m ON m.clan=c.id WHERE m.player=?',[$uid]) as $id=>$label) {
    $targets[]=['Quân đoàn',$label,GameMate\Social::clanUrl($id,'all')];
}
?>
<template id="gx-targets" data-user="<?= $uid ?>">
<?php foreach ($targets as [$kind,$name,$url]): ?>
<button type="button" data-to="<?= $esc($url) ?>"><small><?= $kind ?></small> <?= $esc($name) ?></button>
<?php endforeach ?>
</template>
