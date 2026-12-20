<?php
use GameMate\Profiles;

$key = get_input('game');
$game = is_string($key) ? (Profiles::games()[$key] ?? null) : null;
if (!$game) {
    return elgg_error_response(elgg_echo('gm:invalid'));
}
$data = [];
foreach (['nickname','role_key','rank_key','start_time','end_time','mic'] as $field) {
    $value = get_input($field);
    $data[$field] = is_string($value) ? trim($value) : null;
}
if (!Profiles::valid($data, $game)) {
    return elgg_error_response(elgg_echo('gm:invalid'), Profiles::url($key));
}
$owner = elgg_get_logged_in_user_guid();
$profile = Profiles::get($owner, $key);
if (!$profile) {
    $profile = new GameMate\GameProfile();
    $profile->owner_guid = $profile->container_guid = $owner;
    $profile->game_key = $key;
}
$profile->access_id = ACCESS_LOGGED_IN;
$profile->title = $game['name'];
foreach ($data as $field => $value) {
    $profile->$field = $value;
}
if (!$profile->save()) {
    return elgg_error_response(elgg_echo('gm:failure'));
}
return elgg_ok_response('', elgg_echo('gm:saved'), Profiles::url($key));
