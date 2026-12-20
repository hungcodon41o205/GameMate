<?php
elgg_import_esm('gamemate/mention');
$tags=[];
$me=elgg_get_logged_in_user_guid();
foreach (array_unique($vars['ids']) as $id) {
    if ($id==$me || !($u=get_user($id)) || $u->isBanned() || GameMate\Friends::blocked($me,$id)) continue;
    $tags[]=['name'=>$u->getDisplayName(),'handle'=>$u->username];
    if (count($tags)>=100) break;
}
?>
<div hidden data-tags="<?= htmlspecialchars(json_encode($tags),ENT_QUOTES,'UTF-8') ?>"></div>
