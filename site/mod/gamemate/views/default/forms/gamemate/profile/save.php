<?php
$key = $vars['key'];
$game = GameMate\Profiles::games()[$key];
$p = $vars['profile'];
echo elgg_view('input/hidden', ['name' => 'game', 'value' => $key]);
echo elgg_view_field(['#type' => 'text', '#label' => elgg_echo('gm:name'), 'name' => 'nickname',
    'value' => $p?->nickname ?? '', 'maxlength' => 40, 'required' => true]);
$ranks = array_combine($game['ranks'], $game['ranks']);
$roles = array_combine($game['roles'], $game['roles']);
echo '<div class="gm-pair">';
foreach (['rank_key' => ['Unranked' => elgg_echo('gm:unranked')] + $ranks, 'role_key' => $roles] as $field => $options) {
    echo elgg_view_field(['#type' => 'select', '#label' => elgg_echo("gm:$field"), 'name' => $field,
        'options_values' => $options, 'value' => $p?->$field ?? array_key_first($options), 'required' => true]);
}
echo '</div><div class="gm-pair">';
foreach (['start_time' => '19:00', 'end_time' => '23:00'] as $field => $default) {
    echo '<label>' . elgg_echo("gm:$field") . '<input type="time" name="' . $field . '" required value="' .
        htmlspecialchars($p?->$field ?? $default) . '"></label>';
}
echo '</div><p class="gm-note">' . elgg_echo('gm:timezone') . '</p>';
echo elgg_view_field(['#type' => 'select', '#label' => elgg_echo('gm:mic'), 'name' => 'mic',
    'options_values' => ['no' => elgg_echo('gm:no'), 'yes' => elgg_echo('gm:yes')], 'value' => $p?->mic ?? 'no']);
echo elgg_view('input/submit', ['text' => elgg_echo('gm:save')]);
