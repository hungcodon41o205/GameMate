<?php
use GameMate\Rules;
use GameMate\Profiles;
use GameMate\Social;
use GameMate\Hub;
elgg_require_css('gamemate/archive');
elgg_require_css('gamemate/rules');
$key=GameMate\Recruitment::input('game');
$game=Profiles::games()[$key]??null;
if (!$game) throw new \Elgg\Exceptions\Http\EntityNotFoundException();
$uid=elgg_get_logged_in_user_guid();
$policy=Rules::current($key);
$ok=Rules::accepted($key,$uid,$policy);
$profile=Profiles::get($uid,$key);
$e=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$form=fn($op)=>elgg_view_form('gamemate/rules',[],['game'=>$key,'policy'=>$policy,'op'=>$op]);
$admin=elgg_is_admin_logged_in();
$edit=$admin && get_input('edit');
$describe=function($item){
    if ($item['access']==='manual') return Rules::ACCESS['manual'];
    return implode(' · ',[Rules::ACCESS[$item['access']],$item['rank']?'Từ '.$item['rank']:'Mọi rank',$item['mic']?'Cần mic':'Mic tùy chọn']);
};
ob_start();
?>
<main class="arc qr">
<header style="background-image:linear-gradient(95deg,#08172bf7,#101d33bb 55%,#101d3344),url('<?= $e(Social::cover($key)) ?>')">
<small>GAMEMATE &nbsp; / &nbsp; <?= $e($game['name']) ?> &nbsp; · &nbsp; <?= $policy['revision']?'Phiên bản '.$policy['revision']:'Mặc định' ?></small>
<h1><?= $edit?'Quản lý quy tắc':'Điều kiện vào đội nhanh' ?></h1>
<nav><a href="<?= $e(Social::url($key)) ?>">← Cộng đồng</a><a href="<?= $e(elgg_generate_url('gamemate:find',['game'=>$key,'instant'=>'1'])) ?>">⚡ Đội có thể vào ngay</a>
<?php if($admin): ?><a class="qr-edit" href="<?= $e(Rules::url($key).($edit?'':'&edit=1')) ?>"><?= $edit?'Xem như người chơi':'Quản lý quy tắc' ?></a><?php endif ?></nav>
</header>
<?php if($edit): ?>
<section class="arc-card"><?= $form('publish') ?></section>
<details class="arc-card"><summary>Khôi phục mặc định</summary><?= $form('reset') ?></details>
<?php else: ?>
<section class="arc-card qr-profile"><img src="<?= $e(Social::icon($key)) ?>" alt="">
<div><small>HỒ SƠ CỦA BẠN</small><h3><?= $profile?$e($profile->rank_key.' · '.$profile->role_key.($profile->mic==='yes'?' · Có mic':' · Không mic')):'Chưa có hồ sơ cho game này' ?></h3></div>
<a href="<?= $e(Profiles::url($key)) ?>">Cập nhật hồ sơ →</a></section>
<div class="qr-grid"><?php foreach(Rules::MODES as $k=>$label):
$issues=Rules::reasons($key,$k,$uid,$policy); ?>
<section class="arc-card <?= $issues?'qr-wait':'qr-ok' ?>">
<small><?= $issues?($policy[$k]['access']==='manual'?'DUYỆT THỦ CÔNG':'CHƯA ĐỦ ĐIỀU KIỆN'):'✓ ĐẠT ĐIỀU KIỆN CỘNG ĐỒNG' ?></small>
<h3><?= $label ?></h3><p><?= $e($describe($policy[$k])) ?></p>
<?php foreach($issues as $reason): ?><div class="qr-reason"><?= $e($reason) ?></div><?php endforeach ?>
</section><?php endforeach ?></div>
<?php if($policy['rules']!==''): ?><section class="arc-card"><h3>Nội quy · <?= $e($game['name']) ?></h3>
<p><?= nl2br($e($policy['rules'])) ?></p>
<?= $ok?'<strong>✓ Đã xác nhận phiên bản '.$policy['revision'].'</strong>':$form('accept') ?></section><?php endif ?>
<p>Đội có thể đặt thêm điều kiện về rank, mic và vị trí. Tin duyệt thủ công vẫn cần chủ đội chấp nhận. Quy tắc mới không loại thành viên đã vào đội.</p>
<?php endif ?>
<?php if ($policy['revision']): ?><section class="arc-card"><h3>Lịch sử thay đổi</h3>
<?php foreach(Hub::db()->fetchAllAssociative('SELECT * FROM '.Hub::table('rules').' WHERE game=? ORDER BY revision DESC LIMIT 10',[$key]) as $history):
$past=json_decode($history['policy'],true); ?>
<details><summary>Phiên bản <?= $history['revision'] ?> · <?= GameMate\Activity::date($history['created']) ?></summary>
<?php foreach(Rules::MODES as $k=>$label): ?><p><b><?= $label ?></b> · <?= $e($describe($past[$k])) ?></p><?php endforeach ?>
<p><?= nl2br($e($past['rules'])) ?></p></details>
<?php endforeach ?></section><?php endif ?>
</main>
<?php echo elgg_view_page('Quy tắc vào đội',['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
