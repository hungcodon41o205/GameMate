<?php
use GameMate\Guild;
$scope=$vars['scope'];
$room=$vars['room'];
$channel=$vars['channel']??'all';
$uid=elgg_get_logged_in_user_guid();
$space=$scope==='dm'?'dm:'.min($uid,$room).':'.max($uid,$room):"$scope:$room:$channel";
$muted=Guild::subscribed($space,$uid);
echo '<div class="gm-silence">'.elgg_view_form('gamemate/forum',[],['params'=>compact('scope','room','channel')+['op'=>$muted?'unsubscribe':'subscribe'],'controls'=>'<button type="submit">'.($scope==='dm'?elgg_view_icon($muted?'bell':'bell-slash'):'').($muted?'Bật lại thông báo':'Tắt thông báo').'</button>']).'</div>';

$marks=GameMate\Library::unread($scope,$room,$channel);
?>
<nav class="lib-links">
<?php foreach(GameMate\Library::TABS as $key=>$name): ?><a href="<?= htmlspecialchars(GameMate\Library::url($scope,$room,$channel,$key)) ?>"><?php if ($scope==='dm') echo elgg_view_icon(match($key){'unread'=>'envelope','pins','pinned'=>'thumbtack',default=>'image'}); ?><?= $name ?><?= $key==='unread'?' · '.count($marks):'' ?></a><?php endforeach ?>
</nav>
