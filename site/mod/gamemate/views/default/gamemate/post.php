<?php
elgg_require_css('gamemate/catalog');
$p = $vars['post'];
$detail = !empty($vars['detail']);
$esc = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$game = GameMate\Profiles::games()[$p->game_key];
$ranks = (array) $p->accepted_ranks;
$label = fn($rank) => $rank === 'Unranked' ? elgg_echo('gm:unranked') : $esc($rank);
$owner = $p->getOwnerEntity(); $left = GameMate\Team::remaining($p);
?>
<article class="gm-card lfg-card gm-<?= $esc($p->game_key) ?>">
 <div class="gm-label"><img class="xp-thumb" width="44" height="32" alt="" src="<?= htmlspecialchars(\GameMate\Social::icon($p->game_key)) ?>"> <?= $game['name'] ?> · <?= elgg_echo('lfg:' . $p->play_mode) ?></div>
 <h3><a href="<?= $p->link() ?>"><?= $esc($p->title) ?></a></h3>
 <p><?= elgg_view_icon('clock') ?> <?= $p->localTime()->format('H:i · d/m/Y') ?> UTC+7 · <?= (int)($p->duration_minutes ?: 120) ?> phút</p>
 <p><?= elgg_view_icon('trophy') ?> <?= $label(reset($ranks)) ?><?= count($ranks) > 1 ? ' – ' . $label(end($ranks)) : '' ?></p>
 <p><?= elgg_view_icon('microphone') ?> <?= elgg_echo($p->mic_required === 'yes' ? 'lfg:required' : 'lfg:optional') ?></p>
 <div class="lfg-tags"><?php foreach ((array) $p->positions as $role): ?><span><?= $esc($role) ?></span><?php endforeach ?></div>
 <?php if (in_array($p->admission,['free','match'],true)): ?>
 <div class="lfg-actions"><span><?= $p->admission==='free'?'Vào nhanh theo cộng đồng':'Vào nhanh theo hồ sơ' ?></span>
 <?php if($left && $p->active() && !$p->mine() && (GameMate\Team::rows($p)[0]['status']??'withdrawn')==='withdrawn'):
 [$instant,$why]=GameMate\Rules::evaluate($p,elgg_get_logged_in_user_guid());
 if($instant): echo elgg_view_form('gamemate/team',[],['op'=>'quick','post'=>$p,'position'=>$instant]);
 else: ?><a class="gm-rule-reason" href="<?= GameMate\Rules::url($p->game_key) ?>"><?= $esc($why) ?> Xem quy tắc →</a><?php endif; endif ?>
 </div><?php endif ?>
 <?php if ($detail && $p->description): ?><p class="lfg-notes"><?= $esc($p->description) ?></p><?php endif ?>
 <div class="lfg-actions">
  <strong><?= $p->gm_state==='cancelled' ? 'Đã hủy buổi chơi' : ($p->active() ? ($left ? elgg_echo('lfg:needed', [$left]) : elgg_echo('team:full')) : elgg_echo($p->gm_state === 'closed' ? 'lfg:closed' : 'lfg:expired')) ?></strong>
  <?php if ($owner): ?><a href="<?= $esc($owner->getURL()) ?>"><img class="nx-avatar" src="<?= $esc($owner->getIconURL('tiny')) ?>" alt=""> <?= $esc($owner->getDisplayName()) ?></a><?php endif ?>
 </div>
 <div class="lfg-actions gm-card-actions">
  <?php if (GameMate\Lobby::allowed($p)): ?><a class="nx-cta" href="<?= elgg_generate_url('gamemate:lobby',['guid'=>$p->guid]) ?>"><?= elgg_view_icon('gamepad') ?> Phòng chờ</a><?php endif ?>
  <?php if (!$detail): ?><a class="nx-cta" href="<?= $p->link() ?>"><?= elgg_echo($p->mine() ? 'team:manage' : 'lfg:detail') ?></a>
  <?php else: ?><a href="<?= elgg_generate_url('gamemate:find') ?>"><?= elgg_view_icon('arrow-left') ?> Tìm đội</a><?php endif ?>
  <?php if ($p->mine() && $p->active()): ?><a class="gm-edit-action" aria-label="Sửa tin" title="Sửa tin" href="<?= elgg_generate_url('gamemate:edit', ['guid' => $p->guid]) ?>"><?= elgg_view_icon('pencil-alt') ?><span><?= elgg_echo('lfg:edit') ?></span></a><?php endif ?>
 </div>
</article>

