<?php
use GameMate\Hub;
if (!elgg_is_admin_logged_in()) throw new \Elgg\Exceptions\Http\GatekeeperException('Chỉ dành cho quản trị viên.');
elgg_require_css('gamemate/spaces');
$state=get_input('state');
$tabs=['pending'=>'Chờ xử lý','hidden'=>'Đã ẩn','dismissed'=>'Bỏ qua','restored'=>'Khôi phục'];
if (!is_string($state)||!isset($tabs[$state])) $state='pending';
$offset=max(0,(int)get_input('offset'));
$reports=Hub::table('reports');
$wall=Hub::table('wall');
$rows=Hub::db()->fetchAllAssociative("SELECT r.*,w.game,w.body,w.author,w.parent FROM $reports r JOIN $wall w ON w.id=r.entry WHERE r.state=? ORDER BY r.id DESC LIMIT 21 OFFSET $offset",[$state]);
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
ob_start();
?>
<section class="sp-review">
<h1>Kiểm duyệt cộng đồng</h1>
<nav><?php foreach ($tabs as $k=>$label): ?><a class="sp-link <?= $k===$state?'on':'' ?>" href="?state=<?= $k ?>"><?= $label ?></a><?php endforeach ?></nav>
<?php foreach (array_slice($rows,0,20) as $r): ?>
<article class="nx-box">
<small><?= $esc(GameMate\Profiles::games()[$r['game']]['name']) ?> · <?= $r['parent']?'Bình luận':'Bài viết' ?> #<?= $r['entry'] ?> · <?= GameMate\Activity::date($r['created_at']) ?></small>
<h3><?= $esc(get_user($r['author'])?->getDisplayName()) ?></h3><p><?= $esc($r['body']) ?></p>
<p class="sp-reason"><?= $esc(get_user($r['reporter'])?->getDisplayName()) ?> báo cáo · <?= $esc($r['reason']) ?></p>
<?php if ($r['reviewed']): ?><small><?= $esc(get_user($r['reviewer'])?->getDisplayName()) ?> · <?= GameMate\Activity::date($r['reviewed']) ?></small><?php endif ?>
<nav><?php foreach (['pending'=>['hide','dismiss'],'hidden'=>['restore']][$state]??[] as $op) echo elgg_view_form('gamemate/spaces',[],['op'=>$op,'ref'=>$r['entry']]); ?></nav>
</article>
<?php endforeach ?>
<?php if (!$rows): ?><p>Không có báo cáo trong mục này.</p><?php endif ?>
<?php if ($offset): ?><a href="?state=<?= $state ?>&offset=<?= max(0,$offset-20) ?>">← Trước</a><?php endif ?>
<?php if (count($rows)>20): ?><a href="?state=<?= $state ?>&offset=<?= $offset+20 ?>">Sau →</a><?php endif ?>
</section>
<?php echo elgg_view_page('Kiểm duyệt',['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
