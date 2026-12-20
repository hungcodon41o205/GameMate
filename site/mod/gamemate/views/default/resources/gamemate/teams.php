<?php
use GameMate\Team;

$hosting = get_input('tab') === 'hosting';
$uid = elgg_get_logged_in_user_guid();
$offset = max(0, (int) get_input('offset'));
$options = ['type' => 'object', 'subtype' => 'gm_post', 'limit' => 13, 'offset' => $offset];
if ($hosting) {
    $options['owner_guid'] = $uid;
} else {
    $options['wheres'] = [static function ($qb, $alias) use ($uid) {
        $table = Team::table();
        return $qb->compare("(SELECT COUNT(*) FROM $table ga WHERE ga.post_guid=$alias.guid AND ga.applicant_guid=" . (int) $uid . ")", '>', 0, ELGG_VALUE_INTEGER);
    }];
}
$posts = elgg_get_entities($options);
$url = fn($n) => htmlspecialchars(elgg_generate_url('gamemate:teams', ['tab' => $hosting ? 'hosting' : 'sent', 'offset' => $n]));
ob_start();
?>

<?php if (!$posts): ?><p class="gm-empty"><?= elgg_echo($hosting ? 'team:nohost' : 'team:nosent') ?></p><?php endif ?>
<div class="lfg-results">
 <?php foreach (array_slice($posts, 0, 12) as $post):
    $rows = Team::rows($post);
    if (!$hosting && !$rows) continue;
    $status = $rows[0]['status'] ?? '';
    if ($status === 'pending' && $post->starts_at <= time()) $status = 'expired';
 ?>
 <section>
  <p class="gm-status"><?= $post->gm_state==='cancelled' ? 'Đã hủy buổi chơi' : ($hosting ? elgg_echo('team:pending') . ' · ' . count(array_filter($rows, fn($r) => $r['status'] === 'pending')) : elgg_echo('team:' . $status)) ?></p>
  <?= elgg_view('gamemate/post', ['post' => $post]) ?>
 </section>
 <?php endforeach ?>
</div>
<nav class="lfg-actions">
 <?php if ($offset): ?><a href="<?= $url(max(0,$offset-12)) ?>">← <?= elgg_echo('lfg:prev') ?></a><?php endif ?>
 <?php if (count($posts)>12): ?><a href="<?= $url($offset+12) ?>"><?= elgg_echo('lfg:next') ?> →</a><?php endif ?>
</nav>
<?php
echo elgg_view_page(elgg_echo('team:mine'), ['content' => ob_get_clean(), 'filter' => false, 'sidebar' => false]);

