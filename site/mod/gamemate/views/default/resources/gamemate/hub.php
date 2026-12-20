<?php
use GameMate\Hub;
use GameMate\Preferences;
$topic=get_input('topic');
if (!is_string($topic)||!isset(Preferences::TOPICS[$topic])) $topic='';
$tab=$vars['tab'];
$uid=elgg_get_logged_in_user_guid();
$offset=max(0,(int)get_input('offset'));
$past=get_input('past')==='1';
$title=['schedule'=>'Lịch chơi','alerts'=>'Thông báo','suggestions'=>'Đội phù hợp'][$tab];
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$url=fn($i)=>$esc(elgg_generate_url('gamemate:hub',['tab'=>$tab,'topic'=>$topic,'only'=>get_input('only')==='new'?'new':'all','offset'=>$i,'past'=>(int)$past]));
ob_start();
$more=false;
if ($tab==='schedule') {
    echo '<nav class="gm-games"><a href="?past=0" '.(!$past?'aria-current="page"':'').'>Sắp tới</a><a href="?past=1" '.($past?'aria-current="page"':'').'>Đã bắt đầu</a></nav>';
    $events=GameMate\Activity::agenda($uid,$past);
    if ($events && !$offset) echo elgg_view('gamemate/agenda',compact('events'));
    $items=Hub::schedule($past,13,$offset);
    $more=count($items)>12;
    foreach (array_slice($items,0,12) as $post) {
        $state=$post->mine()?'Bạn là chủ đội':'Bạn đã tham gia';
        if ($past) $state.=Hub::end($post)<=time()?' · Đã kết thúc':' · Đang chơi';
        else foreach ($items as $other) {
            if ($other->guid!==$post->guid && $other->starts_at<Hub::end($post) && $post->starts_at<Hub::end($other)) {
                $state.=' · Trùng lịch'; break;
            }
        }
        echo '<p class="gm-status">'.$state.'</p>'.elgg_view('gamemate/post',['post'=>$post]);
    }
} elseif ($tab==='alerts') {
    GameMate\Archive::dispatch();
    $labels=['cancel'=>'hủy buổi chơi','apply'=>'gửi đơn tham gia','withdraw'=>'rút đơn','accept'=>'duyệt bạn vào đội','reject'=>'từ chối đơn','leave'=>'rời đội','remove'=>'mời bạn ra khỏi đội','close'=>'đóng tuyển'];
    $new=get_input('only')==='new';
    $labels+=GameMate\Live::LABELS;
    $kinds=Preferences::kinds($topic);
    $clause=$kinds?' AND kind IN ('.implode(',',array_fill(0,count($kinds),'?')).')':'';
    $items=Hub::db()->fetchAllAssociative('SELECT * FROM '.Hub::table('alerts').' WHERE recipient=? '.$clause.($new?' AND seen=0':'').' ORDER BY id DESC LIMIT 13 OFFSET '.$offset,array_merge([$uid],$kinds));
    $more=count($items)>12;
    echo '<section class="gm-inbox" aria-label="Thông báo">';
    $day=null;
    $tz=GameMate\Recruitment::zone();
    $today=new DateTimeImmutable('today',$tz);
    echo elgg_view('gamemate/topics',compact('topic','uid','new'));
    foreach (array_slice($items,0,12) as $item) {
        $actor=get_user($item['actor']);
        if (!$actor) continue;
        $p=get_entity($item['post_guid']);
        $context=$p instanceof GameMate\Post?' · '.$esc($p->title):'';
        if (in_array($item['kind'],['cup_join','cup_update','tag_wall','wall','wall_react','wall_watch','event_join','event_cancel','poll_end'],true)) {
            $discussion=Hub::db()->fetchAssociative('SELECT game,body FROM '.Hub::table('wall').' WHERE id=? AND moderated=0 AND (parent IS NULL OR parent IN (SELECT id FROM '.Hub::table('wall').' WHERE moderated=0))',[$item['context_id']]);
            if ($discussion) {
                $name=GameMate\Profiles::games()[$discussion['game']]['name']??$discussion['game'];
                $context=' · '.$esc($name).' · '.$esc(mb_strimwidth($discussion['body'],0,75,'…','UTF-8'));
            }
        }
        $date=(new DateTimeImmutable('@'.$item['created_at']))->setTimezone($tz);
        $group=$date >= $today?'Hôm nay':($date >= $today->modify('-1 day')?'Hôm qua':'Trước đó');
        if ($group!==$day) {
            echo '<h2 class="gm-day">'.$group.'</h2>';
            $day=$group;
        }
        $alert='<img class="nx-avatar" alt="" src="'.$esc($actor->getIconURL('small')).'"><span><strong>'.$esc($actor->getDisplayName()).'</strong> '.($labels[$item['kind']]??'có hoạt động mới').$context.'<small>'.elgg_view_friendly_time($item['created_at']).'</small></span>';
        echo elgg_view_form('gamemate/manage',[],['id'=>$item['id'],'seen'=>$item['seen'],'alert'=>$alert]);
    }
} else {
    $items=Hub::suggestions();
    echo '<p>Ưu tiên đội hợp giờ chơi, vị trí và hạng của bạn. <a href="'.elgg_generate_url('gamemate:profile').'">Cập nhật hồ sơ</a></p>';
    foreach ($items as [$post,$score,$reason]) {
        echo '<p class="gm-status">'.$score.'/100 · '.($reason ?: 'Đủ điều kiện tham gia').'</p>'.elgg_view('gamemate/post',['post'=>$post]);
    }
}
if ($tab==='alerts' && !$items) {
    echo '<div class="gm-zero">'.elgg_view_icon('bell').'<strong>'.($new?'Bạn đã đọc hết thông báo':'Chưa có thông báo').'</strong><span>'.($topic?'Thử chọn loại hoạt động khác.':'Hoạt động mới sẽ xuất hiện ở đây.').'</span></div>';
} elseif (!$items && empty($events)) echo '<div class="gm-empty">Chưa có '.['alerts'=>'thông báo','schedule'=>'buổi chơi','suggestions'=>'đội phù hợp'][$tab].'. <a href="'.elgg_generate_url('gamemate:find').'">Tìm đồng đội →</a></div>';
if ($offset) echo '<a href="'.$url(max(0,$offset-12)).'">← Trang trước</a> ';
if ($more) echo '<a href="'.$url($offset+12).'">Trang sau →</a>';
if ($tab==='alerts') echo '</section>';
echo elgg_view_page($title,['title'=>$tab==='alerts'?false:$title,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
