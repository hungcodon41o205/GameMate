<?php
namespace GameMate;

final class Menu {
    public static function register(\Elgg\Event $event) {
        $items = $event->getValue();
        if (elgg_is_logged_in()) {
            $items[] = \ElggMenuItem::factory([
                'name' => 'gm-profile',
                'icon' => 'user',
                'text' => elgg_echo('gm:profile'),
                'href' => elgg_generate_url('gamemate:profile'),
            ]);
            $items[] = \ElggMenuItem::factory([
                'name' => 'gamemate',
                'icon' => 'gamepad',
                'text' => elgg_echo('gamemate:find'),
                'href' => elgg_generate_url('gamemate:find'),
            ]);
        }
        return $items;
    }
}

