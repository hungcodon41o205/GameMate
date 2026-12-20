<?php
use GameMate\Profiles;

$key = get_input('game');
if (!is_string($key) || !isset(Profiles::games()[$key]) || get_input('confirm') !== 'yes') {
    return elgg_error_response(elgg_echo('gm:confirm'));
}
$profile = Profiles::get(elgg_get_logged_in_user_guid(), $key);
if (!$profile || !$profile->delete()) {
    return elgg_error_response(elgg_echo('gm:failure'));
}
return elgg_ok_response('', elgg_echo('gm:deleted'), Profiles::url($key));
