<?php
use GameMate\Archive as A;
use GameMate\Hub;
use GameMate\Activity;
elgg_require_css('gamemate/archive');
$uid=elgg_get_logged_in_user_guid();
$db=Hub::db();
$table=Hub::table('saved_messages');
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$url=fn($params=[])=>$e(elgg_generate_url('gamemate:archive',$params));
$scope=(string)get_input('scope','');
$room=(int)get_input('room');
$channel=(string)get_input('channel','all');
$pick=(int)get_input('pick');
$saved=(int)get_input('saved');
$due=(bool)get_input('due');
$page=max(0,min(10000,(int)get_input('page')));
$offset=$page*12;
$title='Tin đã lưu';
$params=[];
$rows=[];
if ($pick) {
    $title='Lưu tin và hẹn giờ';
    if ($r=A::resolve($scope,$pick)) $rows[]=$r;
} elseif ($scope) {
    $title=A::name($scope,$room,$channel);
    $q=trim((string)get_input('q',''));
    $who=(string)get_input('who','');
    $type=(string)get_input('type','');
    $date=function($key){
        $s=(string)get_input($key,'');
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s,new DateTimeZone('Asia/Ho_Chi_Minh'));
        return $d && $d->format('Y-m-d')===$s?$d:null;
    };
    $start=$date('from'); $end=$date('until');
    $from=$start?->format('Y-m-d'); $until=$end?->format('Y-m-d');
    $params=compact('scope','room','channel','q','who','type','from','until');
    $rows=A::search($scope,$room,$channel,$q,$who,$start?->getTimestamp()??0,$end?->modify('+1 day')?->getTimestamp()??PHP_INT_MAX,$type,$offset);
} else {
    if ($due) $params=['due'=>1];
    $filter=$saved?' AND id=?':($due?' AND remind_at>0':'');
    $order=$due?'remind_at ASC':'created_at DESC';
    $rows=$db->fetchAllAssociative("SELECT * FROM $table WHERE player=? $filter ORDER BY $order,id DESC LIMIT 13 OFFSET $offset",$saved?[$uid,$saved]:[$uid]);
}
ob_start();
?>
<div class="arc">
<header><small>GAMEMATE &nbsp; / &nbsp; <?= $scope && !$pick?'TÌM TRONG HỘI THOẠI':'KHO CÁ NHÂN' ?></small>
<h1><?= $e($title) ?></h1>
<nav><a href="<?= $url() ?>">Tin đã lưu</a><a href="<?= $url(['due'=>1]) ?>">Lời nhắc sắp tới</a><a href="<?= elgg_generate_url('gamemate:chat') ?>">Trò chuyện ↗</a></nav></header>
<?php if ($scope && !$pick): ?>
<form class="arc-form" method="get">
<?php foreach(compact('scope','room','channel') as $k=>$v): ?><input type="hidden" name="<?= $k ?>" value="<?= $e($v) ?>"><?php endforeach ?>
<label>Từ khóa<input name="q" placeholder="Tìm nội dung…" value="<?= $e($q) ?>"></label>
<?php foreach(['who'=>[''=>'Mọi người','me'=>'Tôi','others'=>'Người khác'],'type'=>[''=>'Tất cả','media'=>'Có tệp','pinned'=>'Đã ghim']] as $k=>$opts):
 ?>
<label><?= $k==='who'?'Người gửi':'Loại tin' ?><select name="<?= $k ?>"><?php foreach($opts as $v=>$label): ?><option value="<?= $v ?>" <?= $$k===$v?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
<?php endforeach ?>
<label>Từ ngày<input type="date" name="from" value="<?= $e($from) ?>"></label>
<label>Đến ngày<input type="date" name="until" value="<?= $e($until) ?>"></label>
<button>Tìm tin</button><a href="<?= $e(A::link($scope,$room,$channel)) ?>">Đặt lại</a>
</form>
<?php else: ?><p>Chỉ bạn thấy danh sách này. Lời nhắc xuất hiện trong thông báo khi bạn mở GameMate hoặc đang trực tuyến.</p><?php endif ?>
<?php if (!$rows): ?><section class="arc-card">Không có tin nhắn phù hợp hoặc bạn không còn quyền xem.</section><?php endif ?>
<?php foreach(array_slice($rows,0,12) as $item):
$s=$scope?:$item['scope'];
$r=$scope?$item:A::resolve($s,$item['mid']);
if (!$r): ?>
<section class="arc-card">Tin không còn khả dụng.<?= elgg_view_form('gamemate/bookmark',[],['scope'=>$s,'mid'=>$item['mid'],'stored'=>true,'missing'=>true]) ?></section>
<?php continue; endif;
$id=(int)$r['id'];
$store=$scope?$db->fetchAssociative("SELECT * FROM $table WHERE player=? AND scope=? AND mid=?",[$uid,$s,$id]):$item;
$user=get_user($r['author']);
?>
<section class="arc-card">
<small><?= A::SCOPES[$s] ?> · <?= $e(A::name($s,$r['room'],$r['channel'])) ?> <?= ($r['pinned']??false)?' · Đã ghim':'' ?></small>
<h3><?= $e($user?->getDisplayName()?:'Game thủ') ?> <time><?= Activity::date($r['created_at']) ?></time></h3>
<p><?= nl2br($e($r['body'])) ?></p>
<?php echo GameMate\Media::show($s==='clan'?'room':$s,$id); ?>
<a class="arc-jump" href="<?= $e(A::jump($s,$r)) ?>">Mở tin gốc ↗</a>
<?php if ($store): ?><strong>✓ Đã lưu <?= $store['remind_at']?' · Nhắc lúc '.(new DateTimeImmutable('@'.$store['remind_at']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y'):'' ?></strong><?php endif ?>
<?= elgg_view_form('gamemate/bookmark',[],['scope'=>$s,'mid'=>$id,'stored'=>(bool)$store]) ?>
</section>
<?php endforeach ?>
<nav><?php if ($page): ?><a href="<?= $url($params+['page'=>$page-1]) ?>">← Trang trước</a><?php endif ?>
<?php if(count($rows)>12): ?><a href="<?= $url($params+['page'=>$page+1]) ?>">Trang sau →</a><?php endif ?></nav>
</div>
<?php echo elgg_view_page($title,['title'=>false,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
