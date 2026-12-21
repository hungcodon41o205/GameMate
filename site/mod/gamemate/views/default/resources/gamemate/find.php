<?php
elgg_require_css('gamemate/catalog');
use GameMate\Profiles;
use GameMate\Recruitment;

elgg_import_esm('gamemate/recruit');
$games = Profiles::games();
$options = [];
foreach ($games as $key => $game) {
    foreach (Recruitment::ranks($game) as $rank) $options['rank'][$rank][] = $key;
    foreach ($game['roles'] as $role) $options['role'][$role][] = $key;
}
$offset = max(0, (int) get_input('offset', 0));
$f = array_fill_keys(['game','rank','role','date','from','until','mic','mine','instant'], '');
$posts = [];
$error = '';
try {
    $f = Recruitment::filters();
    $posts = Recruitment::search($f, $offset);
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
}
$more = count($posts) > Recruitment::PAGE_SIZE;
$esc = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$url = elgg_generate_url('gamemate:find');
$page = fn($i) => $esc(elgg_generate_url('gamemate:find', array_filter($f + ['offset' => $i])));
ob_start();
?>
<nav class="nx-picker">
 <a href="<?= $url ?>" <?= !$f['game']?'aria-current="page"':'' ?>><?= elgg_view_icon('gamepad') ?> Tất cả trò chơi</a>
 <?php foreach ($games as $k=>$g): ?>
  <a href="<?= elgg_generate_url('gamemate:find',['game'=>$k]) ?>" <?= $f['game']===$k?'aria-current="page"':'' ?>><img class="xp-thumb" width="44" height="32" alt="" src="<?= htmlspecialchars(\GameMate\Social::icon($k)) ?>"><?= $g['name'] ?></a>
 <?php endforeach ?>
 <a href="<?= elgg_generate_url('gamemate:hub',['tab'=>'suggestions']) ?>">✦ Đội phù hợp</a>
</nav>
<div class="nx-lobby">
<section class="gm-finder lfg-board">
 <h3>Bộ lọc nâng cao</h3>
 <div class="lfg-actions nx-quick">
  <h1><?= elgg_echo('gamemate:find') ?></h1>
  <a class="elgg-button elgg-button-action" href="<?= elgg_generate_url('gamemate:teams') ?>"><?= elgg_echo('team:mine') ?></a>
  <a class="elgg-button elgg-button-submit" href="<?= elgg_generate_url('gamemate:add', ['game' => $f['game']]) ?>"><?= elgg_view_icon('plus') ?> Đăng tin</a>
 </div>
 <form class="lfg-form" action="<?= $url ?>" method="get">
  <div class="lfg-grid">
   <label><?= elgg_echo('lfg:game') ?><select name="game" data-gm-game>
    <option value=""><?= elgg_echo('gamemate:all') ?></option>
    <?php foreach ($games as $key => $game): ?><option value="<?= $key ?>" <?= $key === $f['game'] ? 'selected' : '' ?>><?= $game['name'] ?></option><?php endforeach ?>
   </select></label>
   <?php foreach ($options as $field => $choices): ?>
   <label><?= elgg_echo('lfg:' . $field) ?><select name="<?= $field ?>" data-gm-filter>
    <option value=""><?= elgg_echo('all') ?></option>
    <?php foreach ($choices as $value => $keys): ?>
     <option value="<?= $value ?>" data-games="<?= implode(' ', $keys) ?>" <?= $f[$field] === $value ? 'selected' : '' ?>><?= $value === 'Unranked' ? elgg_echo('gm:unranked') : $value ?></option>
    <?php endforeach ?>
   </select></label>
   <?php endforeach ?>
   <label><?= elgg_echo('lfg:mic') ?><select name="mic"><option value=""><?= elgg_echo('all') ?></option>
   <?php foreach (['yes' => 'required','no' => 'optional'] as $key => $label): ?><option value="<?= $key ?>" <?= $key === $f['mic'] ? 'selected' : '' ?>><?= elgg_echo('lfg:' . $label) ?></option><?php endforeach ?>
   </select></label>
   <?php foreach (['date','from','until'] as $field): ?>
   <label><?= elgg_echo('lfg:' . $field) ?><input type="<?= $field === 'date' ? 'date' : 'time' ?>" name="<?= $field ?>" value="<?= $esc($f[$field]) ?>"></label>
   <?php endforeach ?>
   <label class="lfg-mine"><input type="checkbox" name="instant" value="1" <?= $f['instant']==='1'?'checked':'' ?>> ⚡ Chỉ đội có thể vào ngay</label>
   <label class="lfg-mine"><input type="checkbox" name="mine" value="1" <?= $f['mine'] === '1' ? 'checked' : '' ?>> <?= elgg_echo('lfg:mine') ?></label>
  </div>
  <div class="lfg-actions">
   <button type="submit" class="elgg-button elgg-button-submit"><?= elgg_echo('lfg:search') ?></button>
   <a href="<?= $url ?>"><?= elgg_echo('lfg:reset') ?></a>
   <small><?= elgg_echo('lfg:hint') ?></small>
  </div>
 </form>
</section>
<div class="nx-list">
<?php if(isset($games[$f['game']])): ?><a class="sp-link" href="<?= GameMate\Rules::url($f['game']) ?>">Điều kiện vào nhanh · <?= $esc($games[$f['game']]['name']) ?> →</a><?php endif ?>
 <div class="nx-title"><h2>Đội đang tuyển</h2><a href="<?= elgg_generate_url('gamemate:teams') ?>">Đội của tôi →</a></div>
<?php if (!$posts): ?>
 <div class="gm-empty"><?= elgg_view_icon('gamepad') ?><strong><?= $error ?: elgg_echo('lfg:empty') ?></strong><a href="<?= $url ?>"><?= elgg_echo('lfg:reset') ?></a></div>
<?php endif ?>
<div class="lfg-results">
 <?php foreach (array_slice($posts, 0, Recruitment::PAGE_SIZE) as $post) echo elgg_view('gamemate/post', ['post' => $post]); ?>
</div>
<nav class="lfg-actions">
 <?php if ($offset): ?><a href="<?= $page(max(0, $offset - Recruitment::PAGE_SIZE)) ?>">← <?= elgg_echo('lfg:prev') ?></a><?php endif ?>
 <?php if ($more): ?><a href="<?= $page($offset + Recruitment::PAGE_SIZE) ?>"><?= elgg_echo('lfg:next') ?> →</a><?php endif ?>
</nav>
</div>
<aside class="nx-create nx-box" id="quick-post">
 <h3>Tạo tin tuyển đội ⚡</h3>
 <?= elgg_view_form('gamemate/post/save', ['ajax'=>true], ['post'=>null]) ?>
</aside>
</div>
<?php
echo elgg_view_page(elgg_echo('gamemate:find'), ['title' => false, 'content' => ob_get_clean(), 'sidebar' => false, 'filter' => false]);

