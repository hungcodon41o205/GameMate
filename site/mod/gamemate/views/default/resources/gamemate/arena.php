<?php
use GameMate\Arena;
use GameMate\Hub;
use GameMate\Social;
use GameMate\Profiles;
use GameMate\WallMarks;
elgg_require_css('gamemate/arena');
$tabs=['pass'=>'Battle Pass','cups'=>'Giải đấu','clips'=>'Highlight'];
$tab=get_input('tab');
if (!is_string($tab)||!isset($tabs[$tab])) $tab='pass';
$games=Profiles::games();
$game=get_input('game');
if (!is_string($game)||!isset($games[$game])) $game='';
$uid=elgg_get_logged_in_user_guid();
$db=Hub::db();
$wall=Hub::table('wall');
$cups=Hub::table('cups');
$squads=Hub::table('squads');
$esc=fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');
$url=fn($args)=>$esc(elgg_generate_url('gamemate:arena',$args));
$form=fn($op,$label,$args=[])=>elgg_view_form('gamemate/arena',$op==='clip'?['enctype'=>'multipart/form-data']:[],['op'=>$op,'label'=>$label]+$args);
$cupId=$tab==='cups'?(int)get_input('cup'):0;
$states=['open'=>'Đang tuyển','playing'=>'Đang đấu','finished'=>'Đã kết thúc','cancelled'=>'Đã hủy'];
if ($cupId) {
    try {$cup=Arena::get($cupId);} catch (DomainException $e) {throw new \Elgg\Exceptions\Http\GatekeeperException($e->getMessage());}
    $game=$cup['game'];
}
$season=Arena::season($uid,time());
$inv=GameMate\Rewards::inventory($uid);
$offset=max(0,(int)get_input('offset'));
$sort=get_input('sort')==='top'?'top':'new';
ob_start();
?>
<main class="ar">
<header style="background-image:linear-gradient(95deg,#071228 3%,#0b1634db 43%,#1a153954),url('<?= Social::cover($game?:($tab==='pass'?'apex':'valorant')) ?>')">
<div><small>GAMEMATE &nbsp; / &nbsp; <?= $tab==='pass'?'MÙA '.$season['label']:($game?$esc($games[$game]['name']):'ĐẤU TRƯỜNG') ?></small>
<h1><?= $cupId?$esc($cup['body']):$tabs[$tab] ?></h1>
<?= $tab==='pass'?'Chinh phục 6 mốc trước 00:00 ngày '.$season['end']:($tab==='clips'?'Khoảnh khắc đáng nhớ của cộng đồng':'Loại trực tiếp · Thời gian Việt Nam') ?></div>
<a href="<?= elgg_generate_url('gamemate:rewards',['tab'=>'gear']) ?>">◆ <?= $inv['balance'] ?> xu · Tủ đồ ↗</a>
</header>
<nav><?php foreach ($tabs as $k=>$name): ?><a class="<?= $k===$tab?'on':'' ?>" href="<?= $url(['tab'=>$k]) ?>"><?= $name ?></a><?php endforeach ?></nav>
<?php if ($tab==='pass'):
$xp=$season['xp'];$month=$season['key']; ?>
<section class="ar-box"><div class="ar-line"><strong><?= $xp ?> EXP mùa</strong><a href="<?= elgg_generate_url('gamemate:rewards') ?>">Làm nhiệm vụ →</a></div>
<progress max="250" value="<?= min(250,$xp) ?>"></progress>
<p>Nhận thưởng nhiệm vụ và thành tích trong tháng để tích EXP mùa. Mùa mới bắt đầu ngày 1 lúc 00:00 (UTC+7). Xu và vật phẩm đã nhận được giữ lại.</p></section>
<div class="ar-grid">
<?php $i=0;foreach (Arena::TRACK as $level=>[$coins,$item]):
$got=isset($inv['rows']["pass:$month:$level"]);
$ready=$xp>=$level;
$special=$item?GameMate\Rewards::ITEMS[$item]:null; ?>
<article class="ar-box ar-reward <?= $got?'taken':($ready?'available':'') ?>" style="--glow:<?= $special[3]??'#44d6ff' ?>">
<div class="ar-line"><small>MỐC 0<?= ++$i ?></small><b><?= $level ?> EXP</b></div>
<div class="ar-gem"><?= $got?'✓':($special?'✦':'◆') ?></div>
<h3>+<?= $coins ?> xu</h3>
<p><?= $special?($item==='aurora'?'Khung ':'Danh hiệu ').$special[1]:'Xu cửa hàng' ?></p>
<?php if ($got): ?><strong>Đã nhận ✓</strong><?php elseif ($ready): echo $form('claim','Nhận thưởng',['season'=>$month,'level'=>$level]); else: ?><small>Còn <?= $level-$xp ?> EXP</small><?php endif ?>
</article>
<?php endforeach ?></div>
<?php elseif ($cupId): ?>
<?php require __DIR__.'/arena_cup.php'; ?>
<?php else: ?>
<div class="ar-line"><form method="get" class="ar-filter"><input type="hidden" name="tab" value="<?= $tab ?>">
<select name="game" aria-label="Lọc game"><option value="">Tất cả game</option><?php foreach ($games as $key=>$g): ?><option value="<?= $key ?>" <?= $key===$game?'selected':'' ?>><?= $esc($g['name']) ?></option><?php endforeach ?></select>
<?php if ($tab==='clips'): ?><select name="sort" aria-label="Sắp xếp"><option value="new">Mới nhất</option><option value="top" <?= $sort==='top'?'selected':'' ?>>Nhiều phiếu nhất</option></select><?php endif ?>
<button class="ar-btn alt">Lọc</button></form></div>
<details class="ar-box ar-create"><summary>＋ <?= $tab==='cups'?'Tổ chức giải đấu':'Đăng Highlight' ?></summary>
<?= $tab==='cups'?$form('publish','Tạo giải',['game'=>$game]):$form('clip','Đăng video',['game'=>$game]) ?></details>
<?php
$where='w.moderated=0'.($game?' AND w.game=?':'');
$args=$game?[$game]:[];
if ($tab==='cups') {
    $rows=$db->fetchAllAssociative("SELECT w.*,c.*, (SELECT COUNT(*) FROM $squads t WHERE t.entry=w.id) AS total FROM $wall w JOIN $cups c ON c.entry=w.id WHERE $where ORDER BY w.id DESC LIMIT 13 OFFSET $offset",$args);
} else {
    $votes=Hub::table('clip_votes');
    $media=Hub::table('media');
    $order=$sort==='top'?'total DESC,':'';
    $rows=$db->fetchAllAssociative("SELECT w.*, (SELECT COUNT(*) FROM $votes v WHERE v.entry=w.id) AS total, EXISTS(SELECT 1 FROM $votes v WHERE v.entry=w.id AND player=?) AS voted FROM $wall w JOIN $media m ON m.ref=w.id AND m.scope='clip' WHERE $where ORDER BY $order w.id DESC LIMIT 13 OFFSET $offset",array_merge([$uid],$args));
}
?>
<div class="ar-grid">
<?php foreach (array_slice($rows,0,12) as $r): $entry=(int)$r['id']; ?>
<article class="ar-box ar-media" id="clip-<?= $entry ?>">
<?php if ($tab==='cups'): ?>
<img class="ar-cover" src="<?= Social::cover($r['game']) ?>" alt="">
<small><?= $r['state']==='open' && $r['starts']<=time()?'Hết hạn đăng ký':$states[$r['state']] ?> · <?= $r['total'] ?>/<?= $r['slots'] ?> đội</small>
<h3><?= $esc($r['body']) ?></h3><p><?= $esc($games[$r['game']]['name']) ?> · <?= GameMate\Activity::date($r['starts']) ?></p>
<a class="ar-btn" href="<?= $url(['tab'=>'cups','cup'=>$entry]) ?>">Xem giải →</a>
<?php else: ?>
<?= GameMate\Media::show('clip',$entry) ?>
<small><?= $esc($games[$r['game']]['name']) ?> · <?= $esc(get_user($r['author'])?->getDisplayName()) ?></small>
<h3><?= $esc($r['body']) ?></h3>
<div class="ar-line"><strong>★ <?= $r['total'] ?> phiếu</strong>
<?php if ($uid!=$r['author']) echo $form($r['voted']?'undo':'vote',$r['voted']?'Rút phiếu':'Bình chọn',compact('entry','game','sort','offset')); ?></div>
<a href="<?= $esc(WallMarks::url($r)) ?>">Bình luận và cảm xúc →</a>
<?php if ($uid==$r['author']): ?><details><summary>Gỡ video</summary><p>Video và phiếu sẽ bị xóa. Bình luận được giữ lại.</p><?= $form('remove','Xác nhận gỡ',compact('entry')) ?></details><?php endif ?>
<?php endif ?></article>
<?php endforeach ?></div>
<?php if (!$rows): ?><p class="ar-box">Chưa có nội dung phù hợp. Chọn game khác hoặc tạo bài đầu tiên.</p><?php endif ?>
<?php foreach ([-12=>'← Trang trước',12=>'Trang sau →'] as $delta=>$label) if (($delta<0 && $offset)||($delta>0 && count($rows)>12)): ?><a href="<?= $url(compact('tab','game','sort')+['offset'=>$offset+$delta]) ?>"><?= $label ?></a><?php endif ?>
<?php endif ?></main>
<?php echo elgg_view_page($tabs[$tab],['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
