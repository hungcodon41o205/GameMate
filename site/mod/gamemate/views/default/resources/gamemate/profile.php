<?php
use GameMate\Profiles;

$games = Profiles::games();
$key = get_input('game');
$key = is_string($key) && isset($games[$key]) ? $key : 'valorant';
$user = elgg_get_logged_in_user_entity();
$profile = Profiles::get($user->guid, $key);
ob_start();
?>
<section class="gm-editor">
 <div class="nx-cover"><?= elgg_view('gamemate/arena') ?><div>
 <img class="nx-avatar" src="<?= htmlspecialchars($user->getIconURL('medium')) ?>" alt="">
 <div class="gm-label"><?= elgg_echo('gm:profile') ?></div>
 <h1><?= htmlspecialchars($user->getDisplayName()) ?></h1><span><?= GameMate\Hub::score($user->guid) ?></span></div></div>
 <p><?= elgg_echo('gm:visibility') ?></p>
 <nav class="gm-games">
 <?php foreach ($games as $id => $game): ?>
 <a href="<?= Profiles::url($id) ?>" <?= $key === $id ? 'aria-current="page"' : '' ?>><?= $game['name'] ?></a>
 <?php endforeach ?>
 </nav>
 <div class="gm-columns">
  <div class="gm-panel">
   <?= elgg_view_form('gamemate/profile/save', [], ['key' => $key, 'profile' => $profile]) ?>
   <?php if ($profile) echo elgg_view_form('gamemate/profile/delete', [], ['key' => $key]); ?>
  </div>
  <aside>
   <?= elgg_view('gamemate/cards', ['entity' => $user, 'editor' => true]) ?>
   <a href="<?= htmlspecialchars($user->getURL()) ?>"><?= elgg_echo('gm:public') ?> →</a>
  </aside>
 </div>
</section>
<?php
echo elgg_view_page(elgg_echo('gm:profile'), ['title' => false, 'content' => ob_get_clean(), 'sidebar' => false, 'filter' => false]);
