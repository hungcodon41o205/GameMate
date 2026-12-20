<?php
use GameMate\Media;
use GameMate\Hub;
$wire=$vars['entity'];
$post=$wire->guid;
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
echo Media::show('feed',$post);
if ($wire->gm_source) {
    $source=get_entity((int)$wire->gm_source);
    if ($source instanceof ElggWire) {
        echo '<section class="gm-shared"><a href="'.$esc($source->getURL()).'">↗ '.$esc($source->getOwnerEntity()?->getDisplayName()).'</a><p>'.$esc(html_entity_decode(strip_tags($source->description),ENT_QUOTES,'UTF-8')).'</p>'.Media::show('feed',$source->guid).'</section>';
    } else echo '<p>Bài gốc không còn khả dụng.</p>';
}
$items=Hub::db()->fetchAllKeyValue('SELECT player,emoji FROM '.Hub::table('reactions').' WHERE post=?',[$post]);
$counts=array_count_values($items);
$mine=$items[elgg_get_logged_in_user_guid()]??'';
if (!elgg_is_logged_in()) {
    foreach ($counts as $symbol=>$n) echo $esc($symbol).' '.$n.' ';
    return;
}
$action=['action'=>elgg_normalize_url('action/gamemate/feed')];
?>
<div class="gm-engage">
<?= elgg_view_form('gamemate/react',$action,compact('post','mine','counts')) ?>
<?php if ($wire->access_id==ACCESS_PUBLIC): ?><details><summary><?= elgg_view_icon('share') ?> Chia sẻ</summary><?= elgg_view_form('gamemate/share',$action,compact('post')) ?></details><?php endif ?>
</div>
