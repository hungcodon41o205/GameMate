<?php
use GameMate\Media;
use GameMate\Hub;
use GameMate\Recruitment;
try {
    $uid=elgg_get_logged_in_user_guid();
    $op=Recruitment::input('op');
    $id=(int)get_input('post');
    $original=get_entity($id);
    if ($op!=='publish' && (!$original instanceof ElggWire || $original->reply)) throw new DomainException('Bài viết không khả dụng.');
    if ($op==='react') {
        $emoji=Recruitment::input('emoji');
        if (!in_array($emoji,['👍','🔥','❤️','😂','😮','👏',''],true)) throw new DomainException('Cảm xúc không hợp lệ.');
        $table=Hub::table('reactions');
        if (!$emoji) Hub::db()->delete($table,['post'=>$id,'player'=>$uid]);
        else Hub::db()->executeStatement("INSERT INTO $table(post,player,emoji) VALUES(?,?,?) ON DUPLICATE KEY UPDATE emoji=VALUES(emoji)",[$id,$uid,$emoji]);
        if ($emoji) GameMate\Live::notify($original->owner_guid,'reaction',$id,$id);
        return elgg_ok_response('','',REFERRER);
    }
    if (!in_array($op,['publish','share'],true)) throw new DomainException('Thao tác không hợp lệ.');
    $text=Recruitment::input('description');
    $limit=(int)elgg_get_plugin_setting('limit','thewire')?:1500;
    if ($text==='' && $op==='share') $text='Đã chia sẻ một bài viết.';
    if ($text==='' && Media::attached()) $text='Chia sẻ khoảnh khắc';
    if ($text==='' || mb_strlen($text)>$limit) throw new DomainException("Nhập nội dung tối đa $limit ký tự hoặc chọn tệp.");
    Hub::db()->transactional(function() use($op,$uid,$text,$original){
        $post=new ElggWire();
        $post->owner_guid=$post->container_guid=$uid;
        $post->access_id=ACCESS_PUBLIC;
        $post->method='site';
        $post->description=htmlspecialchars($text,ENT_QUOTES,'UTF-8');
        if (preg_match_all('/(?:^|\s)#([\p{L}\p{N}_]+)/u',$text,$tags)) $post->tags=$tags[1];
        if ($op==='share') {
            $source=$original->gm_source?get_entity((int)$original->gm_source):$original;
            if (!$source instanceof ElggWire || $source->access_id!=ACCESS_PUBLIC || $original->access_id!=ACCESS_PUBLIC) throw new DomainException('Chỉ chia sẻ được bài công khai.');
            $post->gm_source=$source->guid;
            GameMate\Live::notify($source->owner_guid,'shared',$source->guid,$source->guid);
        }
        if (!$post->save()) throw new DomainException('Không lưu được bài.');
        $post->wire_thread=$post->guid;
        $post->save();
        if ($op==='publish') Media::store('feed',$post->guid);
        elgg_create_river_item(['action_type'=>'create','subject_guid'=>$uid,'object_guid'=>$post->guid]);
    });
    return elgg_ok_response('','Đã đăng lên bảng tin.',elgg_get_site_url());
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
