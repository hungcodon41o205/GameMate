<?php
use GameMate\Activity;
$a=$vars['activity'];
$post=$vars['post'];
$entry=(int)$post['id'];
$uid=elgg_get_logged_in_user_guid();
$own=$uid===(int)$post['author'];
$event=$a['mode']==='event';
$ended=$a['closed']||$a['deadline']<=time();
$votes=$a['votes']??[];
$mine=$votes[$uid]??null;
$total=count($votes);
$form=fn($op,$label,$extra=[])=>elgg_view_form('gamemate/activity',[],['entry'=>$entry,'op'=>$op,'label'=>$label]+$extra);
?>
<section class="act-card">
<div class="act-head" <?= $event?'style="background-image:linear-gradient(95deg,#0c1a30 20%,#1023438c),url('.GameMate\Social::cover($post['game']).')"':'' ?>>
<small><?= $event?'SỰ KIỆN':'BÌNH CHỌN' ?> · <?= $ended?($event?($a['closed']?'ĐÃ HỦY':'ĐÃ BẮT ĐẦU'):'ĐÃ CHỐT'):($event && $total>=$a['capacity']?'ĐỦ NGƯỜI':'ĐANG MỞ') ?></small>
<h3><?= htmlspecialchars($post['body']) ?></h3>
<span><?= $event?'Bắt đầu':'Hạn bỏ phiếu' ?> · <?= Activity::date($a['deadline']) ?> (UTC+7)</span>
</div>
<div class="act-inner">
<?php if ($event): ?>
<strong><?= $total ?>/<?= $a['capacity'] ?> người đăng ký</strong>
<progress value="<?= $total ?>" max="<?= $a['capacity'] ?>"></progress>
<details><summary>Danh sách tham gia</summary>
<?php foreach ($votes as $id=>$_): $u=get_user($id); if (!$u) continue; ?>
<a href="<?= htmlspecialchars($u->getURL()) ?>"><?= htmlspecialchars($u->getDisplayName()) ?><?= $id==$post['author']?' · Tổ chức':'' ?></a>
<?php endforeach ?></details>
<?php if (!$ended && $mine!==null): ?><a href="<?= elgg_generate_url('gamemate:hub',['tab'=>'schedule']) ?>">Đã thêm vào Lịch chơi →</a>
<a class="act-export" download="GameMate-<?= $entry ?>.ics" href="<?= Activity::calendar($entry,(int)$a['deadline'],$post['body']) ?>">Tải lịch .ics · Nhắc trước 15 phút</a>
<small>Nhập tệp vào ứng dụng lịch hỗ trợ nhắc giờ. Tệp đã tải không tự cập nhật khi sự kiện bị hủy.</small><?php endif ?>
<?php if (!$ended && !$own && $mine===null && $total<$a['capacity']) echo $form('join','Đăng ký tham gia'); ?>
<?php else:
 $options=json_decode($a['choices'],true);
 $counts=array_count_values($votes); ?>
<strong><?= $total ?> lượt bỏ phiếu · Chọn một phương án</strong>
<?= $form('vote',$mine===null?'Bỏ phiếu':'Đổi phiếu',compact('options','counts','total','mine','ended')) ?>
<?php endif ?>
<?php if (!$ended && $mine!==null && (!$event||!$own)) echo $form('leave',$event?'Rút đăng ký':'Rút phiếu'); ?>
<?php if (!$ended && $own): ?><details class="act-close"><summary><?= $event?'Hủy sự kiện':'Chốt sớm' ?></summary>
<p><?= $event?'Sự kiện sẽ bị gỡ khỏi lịch của mọi người.':'Sau khi chốt sẽ không thể đổi phiếu.' ?></p>
<?= $form('close',$event?'Xác nhận hủy':'Chốt kết quả') ?></details><?php endif ?>
</div></section>
