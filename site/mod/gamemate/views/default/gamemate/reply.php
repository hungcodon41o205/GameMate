<?php
$wire=$vars['entity']??null;
if (!$wire instanceof ElggWire) return;
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
if ($wire->reply) {
    if ($parent=$wire->getParent()) {
        echo '<a class="social-label" href="'.$esc($parent->getURL()).'">↳ Trả lời '.$esc($parent->getOwnerEntity()?->getDisplayName()).'</a>';
    }
    return;
}
echo elgg_view('gamemate/feed',['entity'=>$wire]);
if (str_contains($_SERVER['REQUEST_URI']??'', '/thewire/thread/')) return;
$comments=elgg_get_entities([
    'type'=>'object','subtype'=>'thewire','limit'=>false,
    'metadata_name_value_pairs'=>['wire_thread'=>$wire->guid],
]);
$comments=array_filter(array_reverse($comments),fn($comment)=>$comment->reply);
if (!$comments && !elgg_is_logged_in()) return;
?>
<details class="gm-comments">
 <summary><?= $comments?'Xem bình luận ('.count($comments).')':'Bình luận' ?></summary>
 <?php foreach ($comments as $comment):
 $author=$comment->getOwnerEntity();
 if (!$author) continue;
 $parent=$comment->getParent(); ?>
 <div class="gm-comment">
  <img class="nx-avatar" alt="" src="<?= $esc($author->getIconURL('small')) ?>">
  <div><a href="<?= $esc($author->getURL()) ?>"><?= $esc($author->getDisplayName()) ?></a>
  <small> · <?= elgg_view_friendly_time($comment->time_created) ?></small>
  <?php if ($parent && $parent->guid!=$wire->guid): ?><small> ↳ <?= $esc($parent->getOwnerEntity()?->getDisplayName()) ?></small><?php endif ?>
  <p><?= $esc(html_entity_decode(strip_tags($comment->description),ENT_QUOTES,'UTF-8')) ?></p>
  <a href="<?= $esc($comment->getURL()) ?>">Chi tiết</a></div>
 </div>
 <?php endforeach ?>
 <?php if (elgg_is_logged_in()) echo elgg_view_form('gamemate/comment',['action'=>elgg_normalize_url('action/thewire/add')],['parent'=>$wire->guid]); ?>
</details>
