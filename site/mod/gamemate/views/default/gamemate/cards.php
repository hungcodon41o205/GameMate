<?php
use GameMate\Profiles;

$user = $vars['entity'] ?? null;
if (!$user instanceof ElggUser || !elgg_is_logged_in() || $user->isBanned()) {
    return;
}
$own = $user->guid === elgg_get_logged_in_user_guid();
$editor = !empty($vars['editor']);
$level = GameMate\Progression::players()[$user->guid] ?? null;
if ($level) echo elgg_view('gamemate/level',['row'=>$level]);
if (!$editor) echo elgg_view('gamemate/player',['user'=>$user,'level'=>$level]);
$cards = [];
foreach (Profiles::games() as $key => $game) {
    $p = Profiles::get($user->guid, $key);
    if (!$p) continue;
    $rank = $p->rank_key === 'Unranked' ? elgg_echo('gm:unranked') : $p->rank_key;
    ob_start();
    ?>
    <article class="gm-card gm-<?= $key ?>">
        <div class="gm-label"><?= $game['name'] ?></div>
        <h3><?= htmlspecialchars($p->nickname) ?></h3>
        <p><?= htmlspecialchars($rank) ?> · <?= htmlspecialchars($p->role_key) ?></p>
        <p><?= elgg_view_icon('clock') ?> <?= htmlspecialchars($p->start_time . ' – ' . $p->end_time) ?> <?= $p->end_time < $p->start_time ? '(+1)' : '' ?> UTC+7</p>
        <p><?= elgg_view_icon('microphone') ?> <?= elgg_echo('gm:' . $p->mic) ?></p>
    </article>
    <?php
    $cards[] = ob_get_clean();
}
if (!$own && !GameMate\Friends::blocked(elgg_get_logged_in_user_guid(),$user->guid) && !in_array($user->guid,GameMate\Friends::ids(elgg_get_logged_in_user_guid()),true)) echo elgg_view('output/url', ['href'=>elgg_generate_url('gamemate:chat',['peer'=>$user->guid]), 'text'=>'Trò chuyện riêng','class'=>'nx-cta']);
if (!$cards && !$own) return;
?>
<section class="gm-cards"><?php $rep=GameMate\Hub::reputation($user->guid); ?>
<section class="gm-rep">
<header><strong>Uy tín game thủ</strong><span><?= $rep['label'] ?></span></header>
<?php if ($rep['people']): ?>
<b>★ <?= number_format($rep['stars'],1) ?>/5</b> · <?= $rep['votes'] ?> lượt từ <?= $rep['people'] ?> đồng đội
<progress value="<?= $rep['percent'] ?>" max="100" aria-label="Tỷ lệ đồng đội đánh giá tốt"></progress>
<p><?= $rep['percent'] ?>% đồng đội đánh giá trung bình từ 4 sao</p>
<?php else: ?><p>Đánh giá sau trận sẽ xuất hiện tại đây.</p><?php endif ?>
<details><summary>Cách tính uy tín</summary>Mỗi đồng đội có trọng số bằng nhau. Cần ít nhất 3 người đánh giá, điểm trung bình từ 4 sao và ít nhất 80% đánh giá tốt để nhận danh hiệu Đồng đội uy tín.</details>
<?php if ($own): ?><a href="<?= elgg_generate_url('gamemate:hub',['tab'=>'schedule','past'=>1]) ?>">Đánh giá sau trận →</a><?php endif ?>
</section>
 <h2><?= elgg_echo('gm:profile') ?></h2>
 <?= $cards ? implode('', $cards) : '<p>' . elgg_echo('gm:empty') . '</p>' ?>
 <?php if ($own && !$editor): ?><a href="<?= Profiles::url('valorant') ?>"><?= elgg_echo('gm:manage') ?> →</a><?php endif ?>
</section>
