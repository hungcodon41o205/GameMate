<?php
elgg_require_css('gamemate/activities');
?>
<section class="nx-box act-agenda"><h3>Sự kiện cộng đồng · <?= count($vars['events']) ?></h3>
<?php foreach ($vars['events'] as $e): ?>
<a href="<?= htmlspecialchars(GameMate\WallMarks::url($e)) ?>">
<img src="<?= GameMate\Social::icon($e['game']) ?>" alt="">
<span><b><?= GameMate\Activity::date($e['deadline']) ?> · <?= htmlspecialchars(GameMate\Profiles::games()[$e['game']]['name']) ?></b>
<?= htmlspecialchars($e['body']) ?></span></a>
<?php endforeach ?></section>
