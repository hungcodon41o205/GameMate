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
        if ($past && Hub::end($post)<=time() && Hub::candidates($post)) {
            echo '<details class="gm-bundle"><summary>Đánh giá đồng đội sau trận</summary>'.elgg_view('gamemate/reviews',['post'=>$post]).'</details>';
        }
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
    foreach (Hub::bundles(array_slice($items,0,12),$tz) as $bundle) {
        $lines=[];
        $unread=0;
        foreach ($bundle as $item) {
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
            $unread+=empty($item['seen'])?1:0;
            $lines[]=elgg_view_form('gamemate/manage',[],['id'=>$item['id'],'seen'=>$item['seen'],'alert'=>$alert]);
        }
        if (count($lines)>1) {
            $item=$bundle[0];
            $actor=get_user($item['actor']);
            $name=match($item['kind']) {
                'dm'=>'Tin nhắn · '.$esc($actor?->getDisplayName()??'Thành viên'),
                'wall_react','reaction'=>'Cảm xúc trên cùng bài viết',
                'cup_join','event_join'=>'Đăng ký cùng sự kiện',
                default=>'Bình luận trên cùng bài viết',
            };
            echo '<details class="gm-bundle"><summary><strong>'.$name.'</strong> · '.count($lines).' hoạt động'.
                ($unread?' <b>'.$unread.' chưa đọc</b>':'').'</summary>'.implode('',$lines).'</details>';
        } else echo implode('',$lines);
    }
} else {
    $games=GameMate\Profiles::games();
    $game=get_input('game','');
    if (!is_string($game) || !isset($games[$game])) $game='';
    $full=get_input('full')==='1';
    $items=Hub::suggestions($game,$full);
    ?>
    <section class="gm-match">
      <header><div><strong>Ghép đội theo hồ sơ</strong>
        <p>Giờ chơi 50 điểm · Vị trí 30 · Hạng so với chủ đội 20</p></div>
        <a href="<?= elgg_generate_url('gamemate:profile') ?>">Cập nhật hồ sơ →</a>
      </header>
      <form method="get">
        <select name="game" aria-label="Lọc theo trò chơi">
          <option value="">Tất cả trò chơi</option>
          <?php foreach ($games as $key=>$g): ?>
          <option value="<?= $esc($key) ?>" <?= $key===$game?'selected':'' ?>><?= $esc($g['name']) ?></option>
          <?php endforeach ?>
        </select>
        <label><input type="checkbox" name="full" value="1" <?= $full?'checked':'' ?>> Rảnh trọn trận</label>
        <button class="nx-cta" type="submit">Lọc đội</button>
        <a href="<?= elgg_generate_url('gamemate:hub',['tab'=>'suggestions']) ?>">Đặt lại</a>
      </form>
      <?php foreach ($items as [$post,$score,$parts]): ?>
        <section class="gm-pick">
          <div class="gm-fit">
            <strong><?= $score ?>% phù hợp</strong>
            <?php foreach ($parts as [$reason,$points,$limit]): ?>
              <div><span><?= $esc($reason) ?></span><b><?= $points ?>/<?= $limit ?></b>
                <progress aria-label="<?= $esc($reason) ?>" value="<?= $points ?>" max="<?= $limit ?>"></progress>
              </div>
            <?php endforeach ?>
          </div>
          <?= elgg_view('gamemate/post',['post'=>$post]) ?>
        </section>
      <?php endforeach ?>
    </section>
    <?php
}
if ($tab==='alerts' && !$items) {
    echo '<div class="gm-zero">'.elgg_view_icon('bell').'<strong>'.($new?'Bạn đã đọc hết thông báo':'Chưa có thông báo').'</strong><span>'.($topic?'Thử chọn loại hoạt động khác.':'Hoạt động mới sẽ xuất hiện ở đây.').'</span></div>';
} elseif (!$items && empty($events)) echo '<div class="gm-empty">Chưa có '.['alerts'=>'thông báo','schedule'=>'buổi chơi','suggestions'=>'đội phù hợp'][$tab].'. <a href="'.elgg_generate_url('gamemate:find').'">Tìm đồng đội →</a></div>';
if ($offset) echo '<a href="'.$url(max(0,$offset-12)).'">← Trang trước</a> ';
if ($more) echo '<a href="'.$url($offset+12).'">Trang sau →</a>';
if ($tab==='alerts') echo '</section>';
echo elgg_view_page($title,['title'=>$tab==='alerts'?false:$title,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
