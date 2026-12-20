<?php
use GameMate\Hub;
use GameMate\Post;

$uid = elgg_get_logged_in_user_guid();
if (get_input('op') === 'cancel') {
    $post=get_entity((int)get_input('guid'));
    if (!$post instanceof Post || !$post->mine() || get_input('confirm')!=='yes') {
        return elgg_error_response(elgg_echo('team:denied'));
    }
    try {
        GameMate\Team::change($post,'cancel');
    } catch (DomainException $e) {
        return elgg_error_response($e->getMessage());
    }
    return elgg_ok_response('', 'Đã hủy buổi chơi và thông báo cho các thành viên.', $post->link());
}
if (get_input('op') === 'seen') {
    Hub::db()->update(Hub::table('alerts'), ['seen'=>1], ['recipient'=>$uid,'seen'=>0]);
    return elgg_ok_response('', 'Đã đọc tất cả thông báo.', elgg_generate_url('gamemate:hub',['tab'=>'alerts']));
}
$post = get_entity((int)get_input('guid'));
$target = (int)get_input('target');
$stars = get_input('stars');
$review = get_input('review', '');
if (get_input('op') !== 'rate' || !$post instanceof Post || Hub::end($post)>time() ||
    $target === $uid || !in_array($target, Hub::candidates($post), true) ||
    !in_array($stars, ['1','2','3','4','5'], true) || !is_string($review) || mb_strlen($review)>300) {
    return elgg_error_response('Không thể đánh giá buổi chơi này.');
}
$feedback=get_input('feedback','');
if (!is_string($feedback) || ($feedback!=='' && !isset(Hub::FEEDBACK[$feedback]))) {
    return elgg_error_response('Nhận xét không hợp lệ.');
}
if ($feedback!=='') $review='['.Hub::FEEDBACK[$feedback].'] '.trim($review);
if (mb_strlen($review)>300) return elgg_error_response('Vui lòng rút gọn nhận xét.');
try {
    Hub::db()->insert(Hub::table('ratings'), [
        'author'=>$uid, 'target'=>$target, 'post_guid'=>$post->guid,
        'stars'=>(int)$stars, 'review'=>trim($review), 'created_at'=>time(),
    ]);
} catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
    return elgg_error_response('Bạn đã đánh giá người này trong buổi chơi này.');
}
return elgg_ok_response('', 'Đã lưu đánh giá.', $post->link());
