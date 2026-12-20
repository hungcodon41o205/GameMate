<?php
use GameMate\Library as L;
use GameMate\Archive;
use GameMate\Recruitment as R;
elgg_require_css('gamemate/archive');
elgg_require_css('gamemate/library');
$scope=R::input('scope');
$room=(int)get_input('room');
$channel=R::input('channel')?:'all';
$mid=(int)get_input('mid');
$tab=R::input('tab');
$pg=max(0,min(10000,(int)get_input('pg')));
$offset=12*$pg;
$e=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
try {
    if($mid){
        $row=L::message($scope,$mid);
        $room=(int)$row['room'];
        $channel=$row['channel'];
        $rows=[$row];
        $pg=0;
        $tab='pick';
    } elseif(!isset(L::TABS[$tab])) $tab='media';
    $ctx=GameMate\Forum::context($scope,$room,$channel,0);
    $channel=$ctx['channel'];
    if(!in_array($scope,['dm','clan','group'],true)) throw new DomainException();
} catch(DomainException $err){throw new \Elgg\Exceptions\Http\GatekeeperException('Tin không còn khả dụng.');}
$unread=L::unread($scope,$room,$channel);
$can=L::allowed($scope,$room);
if(!$mid) $rows=$tab==='unread'?array_slice($unread,$offset,13):Archive::search($scope,$room,$channel,'','',0,PHP_INT_MAX,$tab,$offset);
$title=L::TABS[$tab]??'Tùy chọn tin nhắn';
$link=fn($t,$n=0)=>$e(L::url($scope,$room,$channel,$t,0,$n));
ob_start();
?>
<main class="arc lib">
<header><small>GAMEMATE &nbsp; / &nbsp; <?= $e($ctx['name']) ?></small><h1><?= $title ?></h1>
<nav><?php foreach(L::TABS as $key=>$name): ?><a class="<?= $key===$tab?'active':'' ?>" href="<?= $link($key) ?>"><?= $name ?><?= $key==='unread'?' · '.count($unread):'' ?></a><?php endforeach ?>
<a href="<?= $e($ctx['back']) ?>">← Trò chuyện</a></nav></header>
<?php if($tab==='unread'): ?><p>Chỉ bạn thấy các dấu này. Mở tin gốc không tự xóa dấu và không thay đổi xác nhận đã xem.</p><?php endif ?>
<?php if($tab==='pinned'): ?><p><?= $scope==='dm'?'Ghim riêng của bạn.':($can?'Bạn có thể quản lý ghim cho cả phòng.':'Các tin được quản lý phòng ghim.') ?></p><?php endif ?>
<?php if(!$rows): ?><section class="arc-card">Chưa có nội dung trong mục này.</section><?php endif ?>
<div class="<?= $tab==='media'?'lib-grid':'' ?>">
<?php foreach(array_slice($rows,0,12) as $item):
$id=(int)$item['id'];
$marked=isset($unread[$id]);
$buttons=$marked?['read'=>'Đánh dấu đã đọc']:['mark'=>'Đánh dấu chưa đọc'];
if($can) $buttons+=($item['pinned']?['unpin'=>'Bỏ ghim']:['pin'=>'Ghim tin']);
?>
<section class="arc-card">
<small><?= $e(get_user($item['author'])?->getDisplayName()) ?></small><time><?= GameMate\Activity::date($item['created_at']) ?></time>
<?= GameMate\Media::show($scope==='clan'?'room':$scope,$id) ?>
<p><?= nl2br($e($item['body'])) ?></p>
<a class="arc-jump" href="<?= $e(Archive::jump($scope,$item)) ?>">Mở tin gốc ↗</a>
<?php if(!$mid): ?><a class="lib-next" href="<?= $e(L::url($scope,$room,$channel,'pick',$id)) ?>"><?= elgg_view_icon('share') ?> Chuyển tiếp</a><?php endif ?>
<?= elgg_view_form('gamemate/library',[],['scope'=>$scope,'mid'=>$id,'buttons'=>$buttons]) ?>
</section>
<?php endforeach ?></div>
<?php if($mid):
$targets=L::destinations();
unset($targets["$scope:$room:$channel"]); ?>
<section class="arc-card"><h3>Chuyển tiếp tin nhắn</h3>
<p>Người nhận sẽ có bản sao nội dung và ảnh, kể cả khi bạn thu hồi tin gốc. Lượt thả cảm xúc và phản hồi không được gửi kèm.</p>
<?= $targets?elgg_view_form('gamemate/library',[],['scope'=>$scope,'mid'=>$mid,'buttons'=>[],'targets'=>$targets]):'Chưa có nơi nhận phù hợp.' ?></section>
<?php endif ?>
<nav><?php if($pg): ?><a href="<?= $link($tab,$pg-1) ?>">← Trang trước</a><?php endif ?>
<?php if(count($rows)>12): ?><a href="<?= $link($tab,$pg+1) ?>">Trang sau →</a><?php endif ?></nav>
</main>
<?php echo elgg_view_page($title,['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
