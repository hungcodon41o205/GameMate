<?php
use GameMate\Hub;
$p=$vars['post'];
if (Hub::end($p)>time()) return;
$uid=elgg_get_logged_in_user_guid();
foreach (Hub::candidates($p) as $other) {
    $player=get_user($other);
    if (!$player) continue;
    $ratings=Hub::db()->fetchAllAssociative('SELECT * FROM '.Hub::table('ratings').' WHERE post_guid=? AND ((author=? AND target=?) OR (author=? AND target=?))',[$p->guid,$uid,$other,$other,$uid]);
    echo '<section class="nx-box"><h3>Đánh giá · '.htmlspecialchars($player->getDisplayName()).'</h3>';
    $rated=false;
    foreach ($ratings as $rating) {
        $own = (int)$rating['author']===$uid;
        $rated = $rated || $own;
        echo '<p>'.($own?'Bạn đã gửi':'Bạn nhận được').' · '.str_repeat('★',(int)$rating['stars']).' '.htmlspecialchars($rating['review']).'</p>';
    }
    if (!$rated) echo elgg_view_form('gamemate/hub',[],['op'=>'rate','guid'=>$p->guid,'target'=>$other]);
    echo '</section>';
}
