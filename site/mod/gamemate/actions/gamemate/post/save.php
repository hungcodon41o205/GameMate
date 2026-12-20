<?php
use GameMate\Post;
use GameMate\Recruitment;

$id = (int) get_input('guid');
$post = $id ? get_entity($id) : new Post();
if (!$post instanceof Post || ($id && (!$post->mine() || !$post->active()))) {
    return elgg_error_response(elgg_echo('lfg:denied'));
}
try {
    if ($id && get_input('notes_only') === '1') {
        $notes = Recruitment::input('notes');
        if (mb_strlen($notes) > 1200) throw new InvalidArgumentException(elgg_echo('lfg:invalid'));
        $values = ['description' => $notes];
    } else {
        $values = Recruitment::submission();
    }
    if ($id) {
        GameMate\Team::edit($post, $values);
        return elgg_ok_response('', elgg_echo('lfg:saved'), $post->link());
    }
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
if (!$id) {
    $post->owner_guid = $post->container_guid = elgg_get_logged_in_user_guid();
}
$post->access_id = ACCESS_LOGGED_IN;
foreach ($values as $name => $value) {
    $post->$name = $value;
}
if (!$post->save()) {
    return elgg_error_response(elgg_echo('gm:failure'));
}
return elgg_ok_response('', elgg_echo('lfg:saved'), $post->link());

