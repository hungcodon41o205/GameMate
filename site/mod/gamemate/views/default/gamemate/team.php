<?php
use GameMate\Profiles;
use GameMate\Team;

$p = $vars['post'];
$owner = $p->mine();
$uid = elgg_get_logged_in_user_guid();
$rows = Team::rows($p);
$mine = $owner ? null : ($rows[0] ?? null);
$players = Team::roster($p);
$left = max(0, $p->capacity - count($players));
$future = $p->starts_at > time();
$esc = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$form = fn($op, $target = 0, $preferred = '') => elgg_view_form('gamemate/team', [], [
    'post' => $p, 'op' => $op, 'target' => $target, 'preferred' => $preferred,
]);
$person = static function ($id) use ($esc) {
    $user = get_user((int) $id);
    return $user ? '<a href="' . $esc($user->getURL()) . '">' . $esc($user->getDisplayName()) . '</a>' : elgg_echo('team:unknown');
};
?>
<section class="gm-team">
 <div class="lfg-actions"><a href="<?= elgg_generate_url('gamemate:teams') ?>"><?= elgg_echo('team:mine') ?> →</a></div>
 <?php if (!$owner): ?>
 <section class="gm-panel">
  <h2><?= elgg_echo('team:request') ?></h2>
  <?php if ($mine): ?>
   <p class="gm-status"><?= elgg_echo('team:' . (!$future && $mine['status'] === 'pending' ? 'expired' : $mine['status'])) ?> · <?= $esc($mine['position_key']) ?></p>
   <?php if ($mine['message'] !== ''): ?><p class="gm-message"><?= $esc($mine['message']) ?></p><?php endif ?>
  <?php endif ?>
  <?php if ($future && ($mine['status'] ?? '') === 'accepted'): ?>
    <?= $form('leave') ?>
  <?php elseif ($p->active() && ($mine['status'] ?? '') === 'pending'): ?>
    <?php if (!$left): ?><p><?= elgg_echo('team:waiting') ?></p><?php endif ?>
    <?= $form('withdraw') ?>
  <?php elseif ($p->active() && $left && (!$mine || $mine['status'] === 'withdrawn')): ?>
    <?php $issue = Team::issue($p, $uid); if (Team::instantRole($p,$uid)): ?>
     <p>Bạn có thể vào thẳng phòng chờ bằng nút Vào nhanh ở trên.</p>
    <?php elseif ($issue): ?>
     <p><?= elgg_echo('team:' . $issue) ?></p>
     <a href="<?= Profiles::url($p->game_key) ?>"><?= elgg_echo('gm:manage') ?> →</a>
    <?php else: ?>
     <p><?= elgg_echo('team:privacy') ?></p>
     <?= $form('apply', 0, Profiles::get($uid, $p->game_key)->role_key) ?>
    <?php endif ?>
  <?php elseif (!$mine): ?><p><?= elgg_echo('team:unavailable') ?></p>
  <?php endif ?>
 </section>
 <?php endif ?>
 <?php if ($owner || ($mine['status'] ?? '') === 'accepted'): ?>
 <section class="gm-panel">
  <h2><?= elgg_echo('team:players') ?> · <?= count($players) ?>/<?= (int) $p->capacity ?></h2>
  <p><?= elgg_echo('team:host') ?> · <?= $person($p->owner_guid) ?></p>
  <?php if (!$players): ?><p><?= elgg_echo('team:nobody') ?></p><?php endif ?>
  <?php foreach ($players as $row): ?>
   <div class="gm-person">
    <strong><?= $person($row['applicant_guid']) ?> · <?= $esc($row['position_key']) ?></strong>
    <?php if ($owner && $future) echo $form('remove', $row['applicant_guid']); ?>
   </div>
  <?php endforeach ?>
 </section>
 <?php endif ?>
 <?php if ($owner): ?>
 <section class="gm-panel">
  <?php $pending = array_filter($rows, fn($r) => $r['status'] === 'pending'); ?>
  <h2><?= elgg_echo($future ? 'team:pending' : 'team:expired') ?> · <?= count($pending) ?></h2>
  <?php if (!$left && $p->active()): ?><p><?= elgg_echo('team:auto') ?></p><?php endif ?>
  <?php if (!$pending): ?><p><?= elgg_echo('team:empty') ?></p><?php endif ?>
  <?php foreach ($pending as $row):
    $id = (int) $row['applicant_guid'];
    $profile = Profiles::get($id, $p->game_key);
    $issue = Team::issue($p, $id);
  ?>
   <article class="gm-person">
    <strong><?= $person($id) ?> · <?= $esc($row['position_key']) ?></strong>
    <?php if ($profile): ?>
     <p><?= $esc($profile->nickname) ?> · <?= $esc($profile->rank_key) ?> · <?= elgg_echo('gm:' . $profile->mic) ?></p>
    <?php endif ?>
    <?php if ($row['message'] !== ''): ?><p class="gm-message"><?= $esc($row['message']) ?></p><?php endif ?>
    <?php if ($p->active()): ?>
     <div class="lfg-actions">
      <?php if ($issue): ?><span><?= elgg_echo('team:ineligible') ?></span>
      <?php elseif ($left): ?><?= $form('accept', $id) ?><?php endif ?>
      <?= $form('reject', $id) ?>
     </div>
    <?php endif ?>
   </article>
  <?php endforeach ?>
  <?php $past = array_filter($rows, fn($r) => !in_array($r['status'], ['accepted','pending'], true)); ?>
  <?php if ($past): ?><details><summary><?= elgg_echo('team:history') ?> (<?= count($past) ?>)</summary>
   <?php foreach ($past as $row): ?><p><?= $person($row['applicant_guid']) ?> · <?= elgg_echo('team:' . $row['status']) ?></p><?php endforeach ?>
  </details><?php endif ?>
 </section>
 <?php endif ?>
</section>
