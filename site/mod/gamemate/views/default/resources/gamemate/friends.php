<?php
use GameMate\Friends;
use GameMate\Hub;
elgg_require_css('gamemate/squad');
$me=elgg_get_logged_in_user_entity();
$mine=Friends::ids($me->guid);
$tabs=['friends'=>'Bạn bè','favorites'=>'Đã ghim','bygame'=>'Theo game','invites'=>'Mời vào đội / quân đoàn','online'=>'Trực tuyến','looking'=>'Đang tìm đội','received'=>'Lời mời','sent'=>'Đã gửi','discover'=>'Tìm bạn','blocked'=>'Đã chặn'];
$tab=get_input('tab');
if (!is_string($tab)||!isset($tabs[$tab])) $tab=$mine?'friends':'discover';
$lists=array_fill_keys(array_keys($tabs),[]);
$statuses=GameMate\Preferences::visible($mine,$me->guid);
$active=array_keys($statuses);
$q=trim((string)get_input('q',''));
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
foreach (elgg_get_entities(['type'=>'user','limit'=>false]) as $user) {
    if ($user->guid===$me->guid || $user->isBanned()) continue;
    $state=Friends::status($me,$user);
    if ($state==='unavailable') continue;
    $lists[$state][]=$user;
    if ($state==='friends' && in_array($user->guid,$active,true)) $lists['online'][]=$user;
    if ($state==='friends' && ($statuses[$user->guid]['mode']??'')==='looking') $lists['looking'][]=$user;
}
$priority=[];
foreach ($lists['friends'] as $friend) {
    $id=$friend->guid;
    $pinned=$me->hasRelationship($id,'gm_favorite');
    if ($pinned) $lists['favorites'][]=$friend;
    $priority[$id]=[!$pinned,($statuses[$id]['mode']??'')!=='looking',!isset($statuses[$id]),$statuses[$id]['title']??'',mb_strtolower($friend->getDisplayName())];
}
$lists['bygame']=$lists['friends'];
$smart=in_array($tab,['friends','favorites','bygame','online','looking'],true);
if ($tab==='bygame') {
    foreach ($priority as $id=>$value) $priority[$id]=[empty($statuses[$id]['title']),$statuses[$id]['title']??'',...$value];
}
if ($smart) usort($lists[$tab],fn($a,$b)=>$priority[$a->guid]<=>$priority[$b->guid]);
$lookingGame=get_input('game');
if (!$smart||!is_string($lookingGame)||!isset(GameMate\Profiles::games()[$lookingGame])) $lookingGame='';
$lists['invites']=GameMate\Invites::inbox($me->guid);
ob_start();
?>
<section class="sq-friends">
<header><div><div class="gm-label">GAMEMATE / KẾT NỐI</div><h1>Bạn bè</h1></div><form method="get"><input type="hidden" name="tab" value="<?= $tab ?>"><?php if ($lookingGame): ?><input type="hidden" name="game" value="<?= $esc($lookingGame) ?>"><?php endif ?><input type="search" name="q"  aria-label="Tìm trong danh sách" value="<?= $esc($q) ?>" placeholder="Tên hoặc @tài khoản"><button>Tìm</button></form></header>
<a class="pf-link" href="<?= elgg_generate_url('gamemate:preferences') ?>">Chỉnh trạng thái và quyền riêng tư →</a>
<nav><?php foreach ($tabs as $key=>$name): ?><a href="?tab=<?= $key ?>" <?= $key===$tab?'aria-current="page"':'' ?>><?= $name ?> <b><?= count($lists[$key]) ?></b></a><?php endforeach ?></nav>
<?php if ($smart): ?>
<p class="gm-sort"><?= $tab==='bygame'?'Nhóm theo game bạn bè đang chia sẻ.':'Ưu tiên bạn đã ghim, đang tìm đội rồi đến bạn trực tuyến.' ?></p>
<form class="pf-find" method="get"><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="q" value="<?= $esc($q) ?>">
<select name="game" aria-label="Game đang tìm đội"><option value="">Tất cả trò chơi</option>
<?php foreach (GameMate\Profiles::games() as $key=>$game): ?>
<option value="<?= $key ?>" <?= $lookingGame===$key?'selected':'' ?>><?= $esc($game['name']) ?></option>
<?php endforeach ?></select><button class="pf-btn">Lọc theo game</button>
<?php if ($lookingGame): ?><a href="<?= elgg_generate_url('gamemate:find',['game'=>$lookingGame]) ?>">Xem tin tuyển →</a><?php endif ?></form>
<?php endif ?>
<?php if ($tab==='blocked'): ?><p>Chặn sẽ hủy kết bạn, ngăn lời mời và tin nhắn riêng theo cả hai chiều. Các bạn vẫn có thể gặp nhau trong nhóm chung.</p><?php endif ?>
<?php if ($tab==='invites'): echo elgg_view('gamemate/inbox',['rows'=>$lists[$tab],'q'=>$q]); else: ?>
<div class="sq-list">
<?php $lastGame=null; $shown=0; foreach ($lists[$tab] as $user):
    $id=$user->guid;
    if ($q!=='' && mb_stripos($user->getDisplayName().' @'.$user->username,$q)===false) continue;
    if ($lookingGame!=='' && ($statuses[$id]['game']??'')!==$lookingGame) continue;
    if ($tab==='bygame') {
        $title=($statuses[$id]['title']??'') ?: 'Chưa chia sẻ game';
        if ($title!==$lastGame) echo '<h2 class="gm-game-head">'.$esc($title).'</h2>';
        $lastGame=$title;
    }
    $shown++;
    $mutual=array_intersect($mine,Friends::ids($id));
?>
<article data-person="<?= $id ?>">
<?php if ($smart && $me->hasRelationship($id,'gm_favorite')): ?><span class="gm-star">★ Đã ghim</span><?php endif ?>
<a class="sq-person" href="<?= $esc($user->getURL()) ?>"><img src="<?= $esc($user->getIconURL('medium')) ?>" alt=""><div><strong><?= $esc($user->getDisplayName()) ?></strong><small>@<?= $esc($user->username) ?></small></div></a>
<?php if ($tab!=='blocked'): ?><i class="gm-dot" data-label data-online="<?= $id ?>">Đang kiểm tra…</i><span class="pf-note" hidden data-activity="<?= $id ?>"></span>
<?php if ($mutual): ?><details class="sq-mutual"><summary><?= count($mutual) ?> bạn chung</summary><?php foreach ($mutual as $friend): if ($u=get_user($friend)): ?><a href="<?= $esc($u->getURL()) ?>"><?= $esc($u->getDisplayName()) ?></a><?php endif; endforeach ?></details>
<?php else: ?><small>Chưa có bạn chung</small><?php endif; endif ?>
<?php if ($tab!=='blocked'): ?><small class="gm-trust"><?= Hub::score($id) ?></small><?php endif ?>
<?= elgg_view_form('gamemate/friend',[],['target'=>$id,'state'=>$smart?'friends':$tab]) ?>
</article>
<?php endforeach ?>
</div>
<?php if (!$shown): ?><div class="gm-empty"><?= $tab==='looking'?'Chưa có bạn bè tìm đội phù hợp.':($q!==''?'Không tìm thấy tài khoản phù hợp.':'Danh sách này đang trống.') ?> <a href="?tab=discover">Tìm bạn chơi →</a></div><?php endif ?>
<?php endif ?>
</section>
<?php
echo elgg_view_page('Bạn bè',['title'=>false,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
