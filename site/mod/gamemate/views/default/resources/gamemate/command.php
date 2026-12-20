<?php
use GameMate\Command as C;
use GameMate\Hub;
use GameMate\Social;
use GameMate\Activity;
use GameMate\Forum;
elgg_require_css('gamemate/archive');
elgg_require_css('gamemate/command');
elgg_import_esm('gamemate/command');
$clan=(int)get_input('clan');
$uid=elgg_get_logged_in_user_guid();
$tab=GameMate\Recruitment::input('tab')?:'stats';
$token=GameMate\Recruitment::input('token');
$db=Hub::db();
$e=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$name=fn($id)=>$e(get_user($id)?->getDisplayName()?:'Game thủ');
$form=fn($op,$target=0,$value='')=>elgg_view_form('gamemate/command',[],['op'=>$op,'target'=>$target,'clan'=>$clan,'value'=>$value]);
$group=$db->fetchAssociative('SELECT * FROM '.Hub::table('clans').' WHERE id=?',[$clan]);
$members=Hub::table('clan_members');
$passes=Hub::table('passes');
$pen=Hub::table('penalties');
$chat=Hub::table('clan_chat');
$now=time();
$private=in_array($tab,['join','mine'],true);
$tabs=[];
try{
    C::check($group);
    if($tab==='join'){
        $invite=C::pass($clan,$token);
        C::eligible($clan,$uid);
        C::check($group['recruiting'],'Quân đoàn đã đóng tuyển.');
        $title='Lời mời gia nhập';
    } elseif($tab==='mine'){
        $title='Thông báo của tôi';
    } else {
        $access=C::rights($clan,$uid);
        $tabs=['stats'=>'Tổng quan','people'=>'Thành viên'];
        if($access['links']) $tabs['links']='Liên kết mời';
        if($access['discipline']) $tabs['safety']='Kỷ luật';
        C::check(isset($tabs[$tab]));
        $title=$tabs[$tab];
    }
}catch(DomainException $err){
    throw new \Elgg\Exceptions\Http\GatekeeperException($err->getMessage());
}
ob_start();
?>
<main class="arc cmd">
<header><small>GAMEMATE &nbsp; / &nbsp; <?= $e($group['name']) ?></small>
<h1><?= $private?$title:'Trung tâm quân đoàn' ?></h1>
<?php if(!$private): ?><nav><?php foreach($tabs as $key=>$label): ?><a class="<?= $tab===$key?'selected':'' ?>" href="<?= $e(C::url($clan,$key)) ?>"><?= $label ?></a><?php endforeach ?><a href="<?= Social::clanUrl($clan) ?>">← Trò chuyện</a></nav><?php endif ?>
</header>
<?php if($tab==='join'): ?>
<section class="arc-card"><h3><?= $e($group['name']) ?></h3><p><?= $e(GameMate\Profiles::games()[$group['game']]['name']) ?> · Hết hạn <?= Activity::date($invite['expires']) ?></p>
<?php if(Social::channels($clan,$uid)): ?><a href="<?= Social::clanUrl($clan) ?>">Bạn đã là thành viên →</a><?php else: ?><?= $form('redeem',0,$token) ?><?php endif ?></section>
<?php elseif($tab==='stats'):
$start=(new DateTimeImmutable('today',GameMate\Recruitment::zone()))->modify('-6 days')->getTimestamp();
$visible=array_keys(Social::channels($clan,$uid));
$channels=implode(',',array_fill(0,count($visible),'?'));
$counts=array_fill(0,7,0);
$players=[];
foreach($db->fetchAllAssociative("SELECT FLOOR((created_at-?)/86400) AS day_no,author,COUNT(*) AS n FROM $chat WHERE clan=? AND created_at BETWEEN ? AND ? AND recalled=0 AND channel IN ($channels) GROUP BY day_no,author",[$start,$clan,$start,$now,...$visible]) as $row){
    $counts[$row['day_no']]+=$row['n'];
    $players[$row['author']]=true;
}
$metrics=['Thành viên'=>$db->fetchOne("SELECT COUNT(*) FROM $members WHERE clan=?",[$clan]),'Tin nhắn · 7 ngày'=>array_sum($counts),'Người nhắn · 7 ngày'=>count($players),'Sự kiện sắp tới'=>$db->fetchOne('SELECT COUNT(*) FROM '.Hub::table('agenda').' WHERE clan=? AND cancelled=0 AND starts>?',[$clan,$now])];
?>
<div class="cmd-metrics"><?php foreach($metrics as $label=>$number): ?><section class="arc-card"><small><?= $label ?></small><b><?= $number ?></b></section><?php endforeach ?></div>
<div class="cmd-grid"><section class="arc-card"><h3>Tin nhắn trong 7 ngày</h3><p>Chỉ tính các kênh bạn có quyền xem · Giờ Việt Nam</p>
<div class="cmd-chart"><?php foreach($counts as $i=>$n): ?><div><b><?= $n ?></b><i style="height:<?= $n?max(5,round(136*$n/max($counts))):2 ?>px"></i><small><?= (new DateTimeImmutable('@'.($start+86400*$i)))->setTimezone(GameMate\Recruitment::zone())->format('d/m') ?></small></div><?php endforeach ?></div></section>
<section class="arc-card cmd-short"><h3>Quản lý nhanh</h3>
<a href="<?= Social::clanUrl($clan,'news') ?>">📣 Kênh thông báo</a>
<a href="<?= Forum::link('events',$clan) ?>">Lịch sự kiện</a>
<a href="<?= Social::clanUrl($clan) ?>#roster">Đội hình và phân tier</a>
<?php if($access['lead']): ?><a href="<?= Forum::link('roles',$clan) ?>">Vai trò và quyền hạn</a><?php endif ?>
<?php if($access['lead']||Forum::can($clan,$uid,'audit')): ?><a href="<?= Forum::link('audit',$clan) ?>">Nhật ký quản trị</a><?php endif ?>
<a href="<?= $e(C::url($clan,'mine')) ?>">Cảnh báo của tôi</a></section></div>
<?php elseif($tab==='links'): ?>
<section class="arc-card"><h3>Mời người chơi</h3><p>Người có liên kết được tham gia ngay, kể cả khi đoàn đang duyệt đơn thủ công. Chỉ chia sẻ với người bạn muốn mời.</p>
<?= $group['recruiting']?$form('create'):'Đang đóng tuyển.' ?></section>
<?php foreach($db->fetchAllAssociative("SELECT * FROM $passes WHERE clan=? ORDER BY id DESC",[$clan]) as $entry):
$valid=!$entry['revoked'] && $entry['expires']>$now && $entry['uses']<$entry['quota']; ?>
<section class="arc-card cmd-pass"><small>#<?= $entry['id'] ?> · <?= $entry['revoked']?'Đã thu hồi':($valid?($group['recruiting']?'Đang mở':'Tạm dừng'):'Hết hiệu lực') ?></small>
<p>Đã dùng <?= $entry['uses'] ?>/<?= $entry['quota'] ?> lượt · Hết hạn <?= Activity::date($entry['expires']) ?></p>
<?php if($valid): ?><div class="cmd-fields"><input aria-label="Liên kết mời" readonly value="<?= $e(C::url($clan,'join',$entry['token'])) ?>"><button type="button" data-copy-pass aria-live="polite"><?= elgg_view_icon('copy') ?> <span class="gm-copy-label">Sao chép</span></button><?= $form('revoke',$entry['id']) ?></div><?php endif ?></section>
<?php endforeach; elseif($tab==='people'): ?>
<?php foreach($db->fetchAllAssociative("SELECT * FROM $members WHERE clan=? ORDER BY player=? DESC,player",[$clan,$uid]) as $m):
$id=(int)$m['player']; $u=get_user($id); if(!$u)continue; ?>
<section class="arc-card cmd-person">
<div class="cmd-row"><img src="<?= $e($u->getIconURL('small')) ?>" alt=""><div><h3><?= $e($m['alias_name']?:$u->getDisplayName()) ?></h3><small>@<?= $e($u->username) ?> · <?= $id==$group['owner']?'Chủ đoàn':($m['deputy']?'Phó đoàn':$e(Social::TIERS[$m['tier']])) ?></small></div></div>
<?php if($id===$uid || $access['lead'] || ($access['manage'] && $id!=$group['owner'] && !$m['deputy'])) echo $form('alias',$id,$m['alias_name']);
if($access['discipline'] && $id!==$uid && $id!=$group['owner'] && ($access['lead'] || (!$m['deputy'] && !Forum::can($clan,$id,'discipline')))): ?>
<details><summary>Cảnh cáo</summary><?= $form('warn',$id) ?></details>
<details><summary>Cấm tạm thời</summary><?= $form('ban',$id) ?></details>
<?php endif ?></section><?php endforeach; else:
$mine=$tab==='mine';
$pg=max(0,min(10000,(int)get_input('pg')));
$offset=12*$pg;
$rows=$db->fetchAllAssociative("SELECT * FROM $pen WHERE clan=?".($mine?' AND player=?':'')." ORDER BY id DESC LIMIT 13 OFFSET $offset",$mine?[$clan,$uid]:[$clan]);
if(!$rows): ?><section class="arc-card">Chưa có cảnh cáo hoặc lệnh cấm.</section><?php endif ?>
<?php foreach(array_slice($rows,0,12) as $entry):
$active=!$entry['lifted'] && $entry['expires']>$now; ?>
<section class="arc-card"><small><?= $entry['expires']?($entry['lifted']?'Đã gỡ cấm':($active?'Cấm đến '.Activity::date($entry['expires']):'Đã hết hạn')):'Cảnh cáo' ?></small>
<h3><?= $name($entry['player']) ?></h3><p><?= $e($entry['reason']) ?></p>
<time><?= $name($entry['actor']) ?> · <?= Activity::date($entry['created']) ?></time>
<?php if(!$mine && $active) echo $form('lift',$entry['id']); ?></section>
<?php endforeach ?>
<nav><?php if($pg): ?><a href="<?= $e(C::url($clan,$tab).'&pg='.($pg-1)) ?>">Trang trước</a><?php endif ?>
<?php if(count($rows)>12): ?><a href="<?= $e(C::url($clan,$tab).'&pg='.($pg+1)) ?>">Trang sau</a><?php endif ?></nav>
<?php endif ?></main>
<?php echo elgg_view_page($title,['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
