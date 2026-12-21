<?php
elgg_require_css('gamemate/archive');
elgg_require_css('gamemate/catalog');
use GameMate\Social;
use GameMate\Profiles;
use GameMate\Hub;
use GameMate\WallMarks;
use GameMate\Spaces;
elgg_require_css('gamemate/spaces');
elgg_require_css('gamemate/activities');
elgg_require_css('gamemate/marks');
elgg_import_esm('gamemate/marks');
$games=Profiles::games();
$key=get_input('game');
$game=is_string($key)&&isset($games[$key])?$key:'valorant';
$db=Hub::db();
$uid=elgg_get_logged_in_user_guid();
$wall=Hub::table('wall');
$members=Hub::table('clan_members');
$groups=$db->fetchAllAssociativeIndexed('SELECT id,name,owner,recruiting,approval,notice FROM '.Hub::table('clans').' WHERE game=? ORDER BY id DESC',[$game]);
$offset=max(0,(int)get_input('offset'));
$filter=get_input('filter');
if (!is_string($filter)||!isset(WallMarks::FILTERS[$filter])) $filter='all';
$q=get_input('q');
$q=is_string($q)?mb_substr(trim($q),0,100):'';
$focus=get_input('focus')?(int)get_input('thread'):0;
if ($focus) $offset=0;
$tag=get_input('tag','');
if ($focus || !is_string($tag) || !isset(WallMarks::TAGS[$tag])) $tag='';
$params=compact('filter','q','tag');
$posts=WallMarks::posts($game,$filter,$q,$offset,$focus,$tag);
$ids=array_map('intval',array_column(array_slice($posts,0,15),'id'));
$activities=GameMate\Activity::load($ids);
$comments=[];
if ($ids) {
    foreach ($db->fetchAllAssociative("SELECT * FROM $wall WHERE game=? AND moderated=0 AND parent IN (".implode(',',$ids).") ORDER BY id",[$game]) as $reply) {
        $comments[$reply['parent']][]=$reply;
        $ids[]=$reply['id'];
    }
}
$marks=WallMarks::read($ids);
$bar=fn($item)=>elgg_view('gamemate/marks',['entry'=>$item,'marks'=>$marks[$item['id']]??[]]);
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$person=static function($id) use($esc){
    $u=get_user((int)$id);
    if (!$u) return 'Thành viên';
    return '<a href="'.$esc($u->getURL()).'"><img class="nx-avatar" alt="" src="'.$esc($u->getIconURL('small')).'"> '.$esc($u->getDisplayName()).'</a>';
};
ob_start();
?>
<?= elgg_view('gamemate/share_targets') ?>
<nav class="xp-games" aria-label="Chọn cộng đồng game"><?php foreach ($games as $id=>$g): ?><a href="<?= Social::url($id) ?>" <?= $game===$id?'aria-current="page"':'' ?>><img width="32" height="32" src="<?= $esc(Social::icon($id)) ?>" alt=""><strong><?= $g['name'] ?></strong></a><?php endforeach ?></nav>
<header data-game="<?= $game ?>" class="social-cover" style="background-image:linear-gradient(90deg,#090e1cef,transparent),url('<?= $esc(Social::cover($game)) ?>')">
 <h1><?= $games[$game]['name'] ?></h1>
 <a class="nx-cta" href="<?= elgg_generate_url('gamemate:find',['game'=>$game]) ?>"><?= elgg_view_icon('search') ?> Tìm đội</a>
 <a class="nx-cta" href="#clans"><?= elgg_view_icon('shield-alt') ?> Quân đoàn · <?= count($groups) ?></a>
</header>
<div class="social-grid">
<main>
<a class="sp-link" href="<?= GameMate\Rules::url($game) ?>">⚡ Quy tắc vào đội nhanh · <?= $esc($games[$game]['name']) ?> →</a>
<?= elgg_view('gamemate/taglist' ,['ids'=>array_merge(GameMate\Friends::ids($uid),array_column($posts,'author'))]) ?>
<?php if (elgg_is_admin_logged_in()): ?><a class="sp-link" href="<?= elgg_generate_url('gamemate:review') ?>">Kiểm duyệt cộng đồng →</a><?php endif ?>
<section class="nx-box"><h3>Đăng trong <?= $games[$game]['name'] ?></h3>
<?= Social::form('write',['game'=>$game],'Đăng bài','Chia sẻ hoặc nhắc @tài_khoản…',1500) ?>
<div class="act-launch">
<a class="sp-link" href="<?= elgg_generate_url('gamemate:arena',['tab'=>'cups','game'=>$game]) ?>">Giải đấu</a>
<a class="sp-link" href="<?= elgg_generate_url('gamemate:arena',['tab'=>'clips','game'=>$game]) ?>">Highlight</a>
<?php foreach (['poll'=>'Bình chọn','event'=>'Sự kiện'] as $op=>$label): ?>
<details data-create="<?= $op ?>"><summary>＋ <?= $label ?></summary><?= elgg_view_form('gamemate/activity',[],compact('game','op')) ?></details>
<?php endforeach ?>
</div></section>
<nav class="gm-tags" aria-label="Chủ đề cộng đồng">
<?php foreach ([''=>'Mọi chủ đề']+WallMarks::TAGS as $code=>$name): ?>
<a href="<?= $esc(Social::url($game,['tag'=>$code,'filter'=>$filter,'q'=>$q])) ?>" <?= $tag===$code?'aria-current="page"':'' ?>><?= $code?'# ':'' ?><?= $name ?></a>
<?php endforeach ?></nav>
<section class="nx-box wm-filter">
<a class="arc-link" href="<?= GameMate\Forum::link('game',0,$game) ?>">Bình chọn cộng đồng ↗</a>
<form method="get"><input type="hidden" name="game" value="<?= $esc($game) ?>"><input type="hidden" name="filter" value="<?= $filter ?>">
<input type="hidden" name="tag" value="<?= $tag ?>"><input type="search" name="q" maxlength="100" value="<?= $esc($q) ?>" placeholder="Tìm bài, bình luận…" aria-label="Tìm trong cộng đồng"><button>Tìm</button></form>
<nav><?php foreach (WallMarks::FILTERS as $k=>$name): ?><a href="<?= $esc(Social::url($game,['filter'=>$k,'q'=>$q,'tag'=>$tag])) ?>" data-filter="<?= $k ?>" <?= !$focus && $filter===$k?'aria-current="page"':'' ?>><?= $name ?></a><?php endforeach ?></nav>
<?php if ($focus||$q!==''||!$posts): ?><a href="<?= Social::url($game) ?>">← Tất cả bài viết</a><?php endif ?>
<?php if (!$posts): ?><p>Không có bài viết phù hợp.</p><?php endif ?>
</section>
<?php foreach (array_slice($posts,0,15) as $entry):
 $id=(int)$entry['id'];
 $clan=$groups[$entry['clan']]??null;
 $replies=$comments[$id]??[];
?>
<article class="nx-box social-entry" id="thread-<?= $id ?>">
 <?= $person($entry['author']) ?> · <?= elgg_view_friendly_time($entry['created_at']) ?>
 <?php if ($clan): ?><a class="social-label" href="#clan-<?= (int)$entry['clan'] ?>"><?= $clan['recruiting']?'Tuyển thành viên':'Đã đóng tuyển' ?> · <?= $esc($clan['name']) ?> →</a><?php endif ?>
 <?php if (isset($activities[$id])): echo elgg_view('gamemate/activity',['activity'=>$activities[$id],'post'=>$entry]); else: ?>
 <?php $body=$entry['body'];
 $code=preg_match('/^#([a-z]+) /i',$body,$m) ? strtolower($m[1]) : '';
 if (isset(WallMarks::TAGS[$code])):
 $body=substr($body,strlen($m[0])); ?>
 <a class="gm-chip" href="<?= $esc(Social::url($game,['tag'=>$code])) ?>"># <?= WallMarks::TAGS[$code] ?></a>
 <?php endif ?>
 <p><?= Spaces::rich($body) ?></p>
 <?php endif ?>
 <?php if (GameMate\Media::type('clip',$id)) echo GameMate\Media::show('clip',$id); ?>
 <?php if ($db->fetchOne('SELECT entry FROM '.Hub::table('cups').' WHERE entry=?',[$id])): ?><a class="sp-link" href="<?= elgg_generate_url('gamemate:arena',['tab'=>'cups','cup'=>$id]) ?>">Xem giải đấu →</a><?php endif ?>
 <?= $bar($entry) ?>
 <details class="gm-comments" <?= $q!=='' || (int)get_input('thread')===$id?'open':'' ?>><summary><?= $replies?'Xem bình luận ('.count($replies).')':'Bình luận' ?></summary>
 <?php foreach ($replies as $reply): ?>
 <div class="social-reply" id="reply-<?= $reply['id'] ?>"><a href="#thread-<?= $id ?>">↳ Trả lời bài viết #<?= $id ?></a> <span class="wm-author"><?= $person($reply['author']) ?></span><p><?= Spaces::rich($reply['body']) ?></p><?= $bar($reply) ?></div>
 <?php endforeach ?>
 <?= Social::form('reply',['game'=>$game,'target'=>$id,'offset'=>$offset],'Trả lời','Viết phản hồi…',1500) ?></details>
</article>
<?php endforeach ?>
<?php if ($offset): ?><a href="<?= Social::url($game,$params+['offset'=>max(0,$offset-15)]) ?>">← Trang trước</a><?php endif ?>
<?php if (count($posts)>15): ?><a href="<?= Social::url($game,$params+['offset'=>$offset+15]) ?>">Trang sau →</a><?php endif ?>
</main>
<aside id="clans">
 <section class="nx-box"><h3>Tạo quân đoàn</h3><?= Social::form('create',['game'=>$game],'Tạo quân đoàn','Tên quân đoàn',48) ?></section>
 <?php foreach ($groups as $id=>$clan):
 $ids=array_map('intval',$db->fetchFirstColumn("SELECT player FROM $members WHERE clan=?",[$id]));
 $args=['game'=>$game,'target'=>$id];
 $owner=(int)$clan['owner']===$uid;
 ?>
 <section class="nx-box" id="clan-<?= $id ?>">
 <h3 class="gm-clan-name"><img width="34" height="34" src="<?= GameMate\Media::type('avatar',$id)?GameMate\Media::url('avatar',$id):Social::icon($game) ?>" alt=""><?= $esc($clan['name']) ?></h3>
 <p>Đội trưởng · <?= $person($clan['owner']) ?></p>
 <details><summary><?= count($ids) ?> thành viên</summary><?php foreach($ids as $player): ?><p><?= $person($player) ?></p><?php endforeach ?></details>
 <?php if (in_array($uid,$ids,true)): ?><a class="nx-cta gm-room-link" href="<?= Social::clanUrl($id) ?>">Phòng quân đoàn →</a><?php endif ?>
 <?php if ($owner): ?>
 <?= Social::form($clan['recruiting']?'close':'open',$args,$clan['recruiting']?'Đóng tuyển':'Mở tuyển') ?>
 <?php if ($clan['recruiting']): ?><?= Social::form('recruit',$args,'Đăng tuyển','Yêu cầu và lịch sinh hoạt…',1500) ?><?php endif ?>
 <?php elseif (in_array($uid,$ids,true)): ?><?= Social::form('leave',$args,'Rời quân đoàn') ?>
 <?php elseif ($db->fetchOne('SELECT 1 FROM '.Hub::table('clan_requests').' WHERE clan=? AND player=?',[$id,$uid])): ?><p>Đang chờ duyệt</p><?= Social::form('withdraw',$args,'Rút đơn') ?>
 <?php elseif ($clan['recruiting']): ?><?= Social::form('join',$args,$clan['approval']?'Xin gia nhập':'Tham gia quân đoàn') ?>
 <?php else: ?>Đã đóng tuyển<?php endif ?>
 </section>
 <?php endforeach ?>
</aside></div>
<?php
echo elgg_view_page('Cộng đồng '.$games[$game]['name'],['title'=>false,'sidebar'=>false,'filter'=>false,'content'=>ob_get_clean()]);
