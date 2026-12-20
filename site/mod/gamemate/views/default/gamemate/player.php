<?php
use GameMate\Media;
use GameMate\Rewards;
elgg_require_css('gamemate/rewards');
use GameMate\Profiles;
use GameMate\Social;
use GameMate\Progression;
$user=$vars['user'];
$id=$user->guid;
$own=$id===elgg_get_logged_in_user_guid();
$level=$vars['level'];
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$game='valorant';
foreach (Profiles::games() as $key=>$g) if (Profiles::get($id,$key)) { $game=$key; break; }
$cover=Media::type('cover',$id)?Media::url('cover',$id):Social::cover($game);
$inv=Rewards::inventory($id);
$gear=$inv['gear'];
if (isset($gear['cover'])) $cover=Social::cover($gear['cover']);
$gearUrl=elgg_generate_url('gamemate:rewards',['tab'=>'gear']);
$earned=[];
foreach (Progression::RULES as $key=>$rule) if (isset($inv['rows']["awards:$key:0"])) $earned[]=$rule[4];
$tab=get_input('show');
if (!in_array($tab,['photos','awards'],true)) $tab='posts';
$url=$user->getURL();
$opts=['type'=>'object','subtype'=>'thewire','owner_guid'=>$id,'wheres'=>[[GameMate\Threads::class,'roots']]];
?>
<section class="gm-player-page" id="showcase">
 <header style="background-image:linear-gradient(90deg,#070e1de8,#09102533),url('<?= $esc($cover) ?>')">
 <div>
 <?php if (isset($gear['frame'])): ?><img class="rw-frame" alt="" style="--tone:<?= Rewards::ITEMS[$gear['frame']][3] ?>" src="<?= $esc($user->getIconURL('medium')) ?>"><?php endif ?>
 <div class="gm-label">GAMEMATE · #<?= $level['place']??'–' ?></div>
 <h2><?= $esc($user->getDisplayName()) ?></h2>
 <?php if (isset($gear['title'])): $item=Rewards::ITEMS[$gear['title']]; ?><span class="rw-tag" style="--tone:<?= $item[3] ?>">✦ <?= $item[1] ?></span><?php endif ?>
 <?php if ($inv['bio']!==''): ?><div class="rw-profile"><?= $esc($inv['bio']) ?></div><?php endif ?>
 <?php if ($own || !GameMate\Friends::blocked(elgg_get_logged_in_user_guid(),$id)): ?><i class="gm-dot" data-online="<?= $id ?>" data-label>Đang kiểm tra…</i><span class="pf-note" hidden data-activity="<?= $id ?>"></span><?php endif ?></div>
 <?php if ($own): ?><details><summary>Đổi ảnh bìa</summary><?php if (isset($gear['cover'])): ?><a href="<?= $gearUrl ?>">Tháo bìa trong tủ đồ để hiện ảnh tải lên</a><?php endif ?><?= elgg_view_form('gamemate/manage',['enctype'=>'multipart/form-data'],['id'=>$id,'cover'=>true]) ?><small>PNG, JPG, WebP · Tối đa 2 MB</small></details><?php endif ?>
 </header>
 <?php if (!$own):
 elgg_require_css('gamemate/squad');
 $status=GameMate\Friends::status(elgg_get_logged_in_user_entity(),$user);
 if ($status!=='unavailable') echo elgg_view_form('gamemate/friend',[],['state'=>$status,'target'=>$id]);
 endif ?>
 <nav class="gm-alert-tabs">
 <?php foreach (['posts'=>'Bài viết','photos'=>'Album ảnh','awards'=>'Thành tích'] as $key=>$name): ?>
 <a href="<?= $esc($url) ?>?show=<?= $key ?>#showcase" class="<?= $tab===$key?'active':'' ?>"><?= $name ?></a>
 <?php endforeach ?>
 <?php if ($own): ?><a href="<?= $gearUrl ?>">Tùy chỉnh hồ sơ</a><?php endif ?>
 </nav>
 <?php if ($tab==='posts'): ?>
 <?php if ($own): ?><div class="nx-box nx-compose"><?= elgg_view_form('gamemate/compose',['action'=>elgg_normalize_url('action/gamemate/feed'),'enctype'=>'multipart/form-data']) ?></div><?php endif ?>
 <div class="nx-wire"><?= elgg_list_entities($opts+['limit'=>5,'no_results'=>'Chưa có bài viết.']) ?></div>
 <?php elseif ($tab==='photos'): ?>
 <p>Ảnh từ các bài viết đã đăng</p>
 <div class="gm-album">
 <?php $count=0; foreach (elgg_get_entities($opts+['limit'=>false]) as $wire):
 if (!str_starts_with(Media::type('feed',$wire->guid),'image/')) continue;
 ++$count; ?>
 <a href="<?= $esc($wire->getURL()) ?>"><img loading="lazy" src="<?= Media::url('feed',$wire->guid) ?>" alt="<?= $esc(elgg_get_excerpt(strip_tags($wire->description),55)) ?>"></a>
 <?php endforeach; if (!$count): ?>Chưa có ảnh.<?php endif ?>
 </div>
 <?php elseif ($level): ?>
 <?php if ($earned): ?><p>Đã chinh phục · <?= implode(' · ',$earned) ?></p><?php endif ?>
 <?php if ($own): ?><a href="<?= elgg_generate_url('gamemate:rewards',['tab'=>'awards']) ?>">Nhận thưởng thành tích →</a><?php endif ?>
 <div class="xp-awards">
 <?php foreach (Progression::RULES as $key=>[$label,$points,$cap,$threshold,$badge]): $n=$level['counts'][$key]??0; ?>
 <div class="<?= $n>=$threshold?'earned':'' ?>"><strong><?= $n>=$threshold?'◆':'◇' ?> <?= $badge ?></strong><small><?= $label ?> · <?= $n ?>/<?= $threshold ?></small><progress max="<?= $threshold ?>" value="<?= min($n,$threshold) ?>"></progress></div>
 <?php endforeach ?>
 </div>
 <?php endif ?>
</section>
