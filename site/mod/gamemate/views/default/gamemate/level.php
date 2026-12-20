<?php
elgg_require_css('gamemate/catalog'); $row=$vars['row']; ?>
<a class="xp-level" href="<?= elgg_generate_url('gamemate:ranks') ?>">
 <strong>Cấp <?= $row['level'] ?> · <?= $row['xp'] ?> EXP</strong>
 <progress max="100" value="<?= $row['xp']%100 ?>"></progress>
 <small>Còn <?= 100-$row['xp']%100 ?> EXP lên cấp <?= $row['level']+1 ?></small>
 <?php foreach ($row['badges'] as $badge): ?><span>◆ <?= $badge ?></span><?php endforeach ?>
</a>
