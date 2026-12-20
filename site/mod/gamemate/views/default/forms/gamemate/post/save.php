<?php
use GameMate\Profiles;
use GameMate\Recruitment;

elgg_import_esm('gamemate/recruit');
$p = $vars['post'] ?? null;
$games = Profiles::games();
$requested = get_input('game');
$key = $p?->game_key ?? (is_string($requested) && isset($games[$requested]) ? $requested : 'valorant');
$start = $p?->localTime() ?? new DateTimeImmutable('+1 hour', Recruitment::zone());
$ranks = (array) ($p?->accepted_ranks ?? []);
$positions = (array) ($p?->positions ?? []);
$esc = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<section class="lfg-form gm-panel">
 <input type="hidden" name="guid" value="<?= (int) $p?->guid ?>">
 <?php if ($p && GameMate\Team::hasRequests($p)): ?>
  <input type="hidden" name="notes_only" value="1">
  <p><?= elgg_echo('team:locked') ?></p>
 <?php else: ?>
 <label>Cách nhận người
 <select name="admission" data-admission>
 <?php foreach(['manual'=>'Chủ đội duyệt đơn','match'=>'Vào nhanh khi khớp hồ sơ game','free'=>'Tự do theo quy tắc cộng đồng'] as $keyMode=>$caption): ?>
 <option value="<?= $keyMode ?>" <?= $p?->admission===$keyMode?'selected':'' ?>><?= $caption ?></option>
 <?php endforeach ?></select></label>
 <p>Chế độ tự do bỏ qua bộ lọc của đội. Điều kiện của cộng đồng vẫn áp dụng. Chế độ khớp hồ sơ xét đúng game, khoảng rank, vị trí và mic của tin này.</p>
 <label><?= elgg_echo('lfg:title') ?>
  <input type="text" maxlength="100" required name="headline" value="<?= $esc($p?->title) ?>" placeholder="<?= elgg_echo('lfg:example') ?>">
 </label>
 <div class="lfg-grid">
  <label><?= elgg_echo('lfg:game') ?><select name="game" data-gm-game>
   <?php foreach ($games as $id => $game): ?><option data-size="<?= $game['size'] ?>" value="<?= $id ?>" <?= $id === $key ? 'selected' : '' ?>><?= $game['name'] ?></option><?php endforeach ?>
  </select></label>
  <label><?= elgg_echo('lfg:mode') ?><select name="mode">
   <option value="ranked"><?= elgg_echo('lfg:ranked') ?></option>
   <option value="casual" <?= $p?->play_mode === 'casual' ? 'selected' : '' ?>><?= elgg_echo('lfg:casual') ?></option>
  </select></label>
 </div>
 <?php foreach ($games as $id => $game):
     $list = Recruitment::ranks($game);
     $active = $id === $key;
 ?>
 <fieldset data-gm-fields="<?= $id ?>" <?= $active ? '' : 'disabled hidden' ?>>
  <div class="lfg-grid">
   <?php foreach (['min_rank' => $ranks[0] ?? 'Unranked', 'max_rank' => $ranks ? end($ranks) : end($list)] as $field => $selected): ?>
   <label><?= elgg_echo('lfg:' . $field) ?><select name="<?= $field ?>">
    <?php foreach ($list as $rank): ?><option value="<?= $rank ?>" <?= $rank === ($active ? $selected : ($field === 'min_rank' ? 'Unranked' : end($list))) ? 'selected' : '' ?>><?= $rank === 'Unranked' ? elgg_echo('gm:unranked') : $rank ?></option><?php endforeach ?>
   </select></label>
   <?php endforeach ?>
  </div>
  <div class="lfg-position"><?= elgg_echo('lfg:positions') ?></div>
  <div class="lfg-roles">
   <?php foreach ($game['roles'] as $role): ?>
    <label><input type="checkbox" name="positions[]" value="<?= $role ?>" <?= $active && in_array($role, $positions, true) ? 'checked' : '' ?>> <?= $role ?></label>
   <?php endforeach ?>
  </div>
 </fieldset>
 <?php endforeach ?>
 <div class="lfg-grid">
  <label><?= elgg_echo('lfg:date') ?><input type="date" name="date" required min="<?= (new DateTimeImmutable('now', Recruitment::zone()))->format('Y-m-d') ?>" value="<?= $start->format('Y-m-d') ?>"></label>
  <label><?= elgg_echo('lfg:start') ?><input type="time" name="start" required value="<?= $start->format('H:i') ?>"></label>
  <label>Thời lượng<select name="duration"><?php foreach ([30,60,90,120,180,240] as $minutes): ?><option value="<?= $minutes ?>" <?= (int)($p?->duration_minutes ?: 120) === $minutes ? 'selected' : '' ?>><?= $minutes ?> phút</option><?php endforeach ?></select></label>
  <label><?= elgg_echo('lfg:slots') ?><input type="number" name="slots" min="1" max="<?= $games[$key]['size']-1 ?>" required value="<?= (int) ($p?->capacity ?? 1) ?>"></label>
  <label><?= elgg_echo('lfg:mic') ?><select name="mic"><option value="no"><?= elgg_echo('lfg:optional') ?></option><option value="yes" <?= $p?->mic_required === 'yes' ? 'selected' : '' ?>><?= elgg_echo('lfg:required') ?></option></select></label>
 </div>
 <?php endif ?>
 <label><?= elgg_echo('lfg:notes') ?><textarea name="notes" maxlength="1200" rows="4"><?= $esc($p?->description) ?></textarea></label>
 <div class="lfg-actions">
  <?= elgg_view('input/submit', ['text' => elgg_echo($p ? 'lfg:save' : 'lfg:add')]) ?>
  <a href="<?= $p ? $p->link() : elgg_generate_url('gamemate:find') ?>"><?= elgg_echo('cancel') ?></a>
 </div>
</section>

