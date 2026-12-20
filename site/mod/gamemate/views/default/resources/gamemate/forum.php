<?php
use GameMate\Forum;
use GameMate\Hub;
use GameMate\Guild;
use GameMate\Activity;
use GameMate\Recruitment as R;
elgg_require_css('gamemate/archive');
elgg_require_css('gamemate/forum');
$params=['scope'=>R::input('scope'),'room'=>(int)get_input('room'),'channel'=>R::input('channel'),'root'=>(int)get_input('root')];
try {
    extract(Forum::context(...$params));
} catch (DomainException $ex) {
    throw new \Elgg\Exceptions\Http\GatekeeperException($ex->getMessage());
}
$db=Hub::db();
$e=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$user=fn($id)=>$e(get_user($id)?->getDisplayName()?:'Game thủ');
$form=fn($op,$id,$controls,$extras=[])=>elgg_view_form('gamemate/forum',[],['params'=>$params+['op'=>$op]+($id===null?[]:['id'=>$id])+$extras,'controls'=>$controls]);
$title=$scope==='roles'?'Vai trò và quyền hạn':($root?'Luồng thảo luận':'Bình chọn');
$title=['events'=>'Sự kiện quân đoàn','audit'=>'Nhật ký quản trị'][$scope]??$title;
$page=max(0,min(100000,(int)get_input('pg')));
$size=$root?30:8;
$offset=$size*$page;
ob_start();
?>
<main class="arc fx">
<header><small>GAMEMATE &nbsp; / &nbsp; <?= $e($name) ?></small>
<h1><?= $title ?></h1><a href="<?= $e($back) ?>">← <?= $root?'Xem tin gốc':'Quay lại' ?></a></header>
<?php if ($scope==='events'):
$manage=$owner || Forum::can($room,$uid,'events');
$now=time();
$rows=$db->fetchAllAssociative('SELECT * FROM '.Hub::table('agenda')." WHERE clan=? ORDER BY (cancelled=0 AND starts>?) DESC, IF(cancelled=0 AND starts>?,starts,-starts) ASC,id DESC LIMIT 9 OFFSET $offset",[$room,$now,$now]); ?>
<?php if($manage): ?><details class="arc-card" <?= !$rows?'open':'' ?>><summary>＋ Lên lịch sự kiện</summary>
<?= $form('plan',0,'<div class="fx-grid"><label>Tên sự kiện<input name="body" maxlength="120" required placeholder="Đấu tập tại Ascent"></label><label>Giờ Việt Nam<input type="datetime-local" name="extra" required></label></div><button>Tạo sự kiện</button>') ?></details><?php endif ?>
<p>Đăng ký để nhận lời nhắc trong GameMate từ 15 phút trước giờ bắt đầu.</p>
<?php if(!$rows): ?><section class="arc-card">Chưa có sự kiện nào.</section><?php endif ?>
<?php foreach(array_slice($rows,0,8) as $entry):
$id=$entry['id'];
$people=$db->fetchFirstColumn('SELECT r.player FROM '.Hub::table('rsvp').' r JOIN '.Hub::table('clan_members').' m ON m.player=r.player AND m.clan=? WHERE meeting=?',[$room,$id]);
$joined=in_array($uid,$people);
$open=!$entry['cancelled'] && $entry['starts']>$now; ?>
<section class="arc-card fx-date">
<small><?= $entry['cancelled']?'ĐÃ HỦY':($open?'SẮP DIỄN RA':'ĐÃ ĐẾN GIỜ') ?> · <?= $user($entry['author']) ?></small>
<h3><?= $e($entry['title']) ?></h3><strong>◷ <?= Activity::date($entry['starts']) ?></strong>
<p><?= count($people) ?> người đăng ký</p><div class="fx-chips"><?php foreach($people as $person): ?><span><?= $user($person) ?></span><?php endforeach ?></div>
<?php if($open): ?>
<?= $form($joined?'leave':'join',$id,$joined?'<button class="muted">Hủy đăng ký</button>':'<button>Đăng ký tham gia</button>') ?>
<?php if($manage): ?><details><summary>Hủy sự kiện</summary><?= $form('cancel',$id,'<button class="muted">Xác nhận hủy</button>') ?></details><?php endif; endif ?></section>
<?php endforeach; elseif ($scope==='audit'):
$rows=$db->fetchAllAssociative('SELECT * FROM '.Hub::table('audit')." WHERE clan=? ORDER BY id DESC LIMIT 9 OFFSET $offset",[$room]); ?>
<section class="arc-card"><h3>Hoạt động gần đây</h3>
<?php if(!$rows): ?>Chưa có thao tác quản trị được ghi nhận.<?php endif ?>
<?php foreach(array_slice($rows,0,8) as $entry): ?><article class="fx-reply"><small><?= $user($entry['actor']) ?></small><time><?= Activity::date($entry['created']) ?></time><p><?= $e($entry['detail']) ?></p></article><?php endforeach ?></section>
<?php elseif ($scope==='roles'):
$roles=$db->fetchAllAssociativeIndexed('SELECT id,label,rights,badge FROM '.Hub::table('roles').' WHERE clan=? ORDER BY id',[$room]);
$editor=function($id,$label,$rights,$badge='cyan')use($e,$form){
    $fields='<input name="body" required maxlength="36" placeholder="Tên vai trò" value="'.$e($label).'">';
    $fields.='<label>Biểu tượng và màu<select name="extra">';
    foreach(Guild::BADGES as $key=>[$icon,$color]) $fields.='<option value="'.$key.'" '.($badge===$key?'selected':'').'>'.$icon.' '.['cyan'=>'Xanh lam','pink'=>'Hồng','amber'=>'Vàng','green'=>'Xanh lá','violet'=>'Tím'][$key].'</option>';
    $fields.='</select></label>';
    foreach(Forum::RIGHTS as $key=>$text) $fields.='<label><input type="checkbox" name="items[]" value="'.$key.'" '.(in_array($key,explode(',',$rights))?'checked':'').'> '.$text.'</label>';
    return $form('role',$id,$fields.'<button>'.($id?'Lưu quyền':'Tạo vai trò').'</button>');
};
?>
<div class="fx-grid"><div>
<section class="arc-card"><h3>Tạo vai trò</h3><?= $editor(0,'','') ?></section>
<?php foreach ($roles as $id=>$r): ?>
<section class="arc-card"><small style="color:<?= Guild::BADGES[$r['badge']][1] ?>"><?= Guild::BADGES[$r['badge']][0] ?> <?= $e($r['label']) ?></small>
<details><summary>Chỉnh sửa quyền</summary><?= $editor($id,$r['label'],$r['rights'],$r['badge']) ?></details>
<p><?= implode(' · ',array_intersect_key(Forum::RIGHTS,array_flip(explode(',',$r['rights'])))) ?></p>
<details><summary>Xóa vai trò</summary><p>Thành viên sẽ mất các quyền của vai trò này.</p><?= $form('delete',$id,'<button class="muted">Xác nhận xóa</button>') ?></details></section>
<?php endforeach ?></div>
<section class="arc-card"><h3>Phân công thành viên</h3><p>Chọn nhiều vai trò để kết hợp quyền. Bỏ chọn tất cả để thu hồi quyền tùy chỉnh.</p>
<?php foreach ($db->fetchFirstColumn('SELECT player FROM '.Hub::table('clan_members').' WHERE clan=? AND player<>?',[$room,$uid]) as $player):
$assigned=array_column(Forum::roles($room,$player),'id');
$opts='';
foreach ($roles as $id=>$r) {
    [$icon,$color]=Guild::BADGES[$r['badge']];
    $opts.='<label style="color:'.$color.'"><input type="checkbox" name="items[]" value="'.$id.'" '.(in_array($id,$assigned)?'checked':'').'>'.$icon.' '.$e($r['label']).'</label>';
} ?>
<div class="fx-person"><h3><?= $user($player) ?></h3>
<?= $opts?$form('multi',0,$opts.'<button>Áp dụng</button>',['choice'=>$player]):'Chưa tạo vai trò' ?>
</div><?php endforeach ?></section></div>
<?php elseif ($root):
$table=Hub::table('discussion');
$total=(int)$db->fetchOne("SELECT COUNT(*) FROM $table WHERE space=?",[$space]);
$rows=$db->fetchAllAssociative("SELECT * FROM $table WHERE space=? ORDER BY id DESC LIMIT 31 OFFSET $offset",[$space]);
?>
<section class="arc-card fx-root"><small>TIN GỐC · <?= $user($msg['author']) ?></small><h3><?= nl2br($e($msg['body']?:'Tệp đính kèm')) ?></h3>
<p>Chỉ người có quyền xem tin gốc mới đọc được luồng này.</p>
<?php $following=Guild::subscribed($space,$uid); ?>
<?= $form($following?'unsubscribe':'subscribe',0,$following?'<button class="muted">Đang theo dõi · Bỏ theo dõi</button>':'<button>＋ Theo dõi luồng</button>') ?>
<?php if(Guild::subscribed(substr($space,0,strrpos($space,':')),$uid)): ?><p>Thông báo của kênh này đang tắt.</p><?php endif ?></section>
<section class="arc-card"><h3><?= $total ?> phản hồi</h3>
<?php foreach(array_reverse(array_slice($rows,0,30)) as $entry): ?>
<article class="fx-reply"><small><?= $user($entry['author']) ?></small><time><?= Activity::date($entry['created']) ?></time>
<p><?= nl2br($e($entry['body'])) ?></p>
<?php if($moderate || $entry['author']==$uid): ?><details><summary>Gỡ</summary><?= $form('remove',$entry['id'],'<button class="muted">Xác nhận gỡ</button>') ?></details><?php endif ?></article>
<?php endforeach ?>
<?= $write?$form('reply',0,'<textarea name="body" required maxlength="2000" placeholder="Viết phản hồi trong luồng…"></textarea><button>Gửi phản hồi</button>'):'Kênh chỉ đọc' ?>
</section>
<?php else:
$table=Hub::table('polls');
$rows=$db->fetchAllAssociative("SELECT * FROM $table WHERE space=? ORDER BY id DESC LIMIT 9 OFFSET $offset",[$space]);
if ($write): ?>
<details class="arc-card" <?= !$rows?'open':'' ?>><summary>＋ Tạo bình chọn</summary>
<?php $fields='<input name="body" maxlength="160" required placeholder="Bạn muốn hỏi điều gì?"><div class="fx-grid">';
for($i=1;$i<=6;$i++) $fields.='<input name="items[]" maxlength="80" '.($i<3?'required':'').' placeholder="Lựa chọn '.$i.'">';
echo $form('create',0,$fields.'</div><button>Đăng bình chọn</button>'); ?></details>
<?php endif ?>
<?php if (!$rows): ?><p>Chưa có bình chọn nào.</p><?php endif ?>
<?php foreach(array_slice($rows,0,8) as $poll):
$id=$poll['id'];
$counts=$db->fetchAllAssociativeIndexed('SELECT choice,COUNT(*) AS n,MAX(player=?) AS mine FROM '.Hub::table('votes').' WHERE poll=? GROUP BY choice',[$uid,$id]);
$n=array_sum(array_column($counts,'n'));
?>
<section class="arc-card fx-poll"><small><?= $poll['closed']?'ĐÃ ĐÓNG':'ĐANG MỞ' ?> · <?= $user($poll['author']) ?></small><time><?= Activity::date($poll['created']) ?></time>
<h3><?= $e($poll['question']) ?></h3>
<?php $buttons='';
foreach(json_decode($poll['choices'],true) as $i=>$text){
    $num=$counts[$i]['n']??0;
    $percent=$n?round($num*100/$n):0;
    $mine=!empty($counts[$i]['mine']);
    $buttons.='<button type="submit" name="choice" value="'.$i.'" class="fx-option '.($mine?'chosen':'').'" style="--pct:'.$percent.'%" '.($poll['closed']?'disabled':'').'><span>'.($mine?'✓ ':'').$e($text).'</span><b>'.$num.' · '.$percent.'%</b></button>';
}
echo $poll['closed']?$buttons:$form('vote',$id,$buttons); ?>
<p><?= $n ?> phiếu <?= $poll['closed']?'':'· Chọn một phương án, có thể đổi trước khi đóng.' ?></p>
<?php if(!$poll['closed'] && ($moderate || $poll['author']==$uid)): ?><details><summary>Đóng bình chọn</summary><?= $form('close',$id,'<button class="muted">Xác nhận đóng</button>') ?></details><?php endif ?></section>
<?php endforeach; endif ?>
<nav><?php foreach([-1=>'← Trang trước',1=>'Trang sau →'] as $step=>$label):
if ($step<0?!$page:count($rows??[])<=$size) continue; ?>
<a href="<?= $e(elgg_generate_url('gamemate:forum',$params+['pg'=>$page+$step])) ?>"><?= $label ?></a>
<?php endforeach ?></nav></main>
<?php echo elgg_view_page($title,['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
