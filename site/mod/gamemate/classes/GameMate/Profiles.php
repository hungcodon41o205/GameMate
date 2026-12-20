<?php
namespace GameMate;

final class Profiles {
    public static function games(): array {
        return [
            'valorant' => [
                'size' => 5, 'name' => 'Valorant',
                'roles' => ['Duelist', 'Controller', 'Initiator', 'Sentinel', 'Flex'],
                'ranks' => ['Iron','Bronze','Silver','Gold','Platinum','Diamond','Ascendant','Immortal','Radiant'],
            ],
            'lol' => [
                'size' => 5, 'name' => elgg_echo('gamemate:lol'),
                'roles' => ['Top','Jungle','Mid','ADC','Support','Flex'],
                'ranks' => ['Iron','Bronze','Silver','Gold','Platinum','Emerald','Diamond','Master','Grandmaster','Challenger'],
            ],
            'cs2' => ['name'=>'Counter-Strike 2', 'size'=>5,
                'roles'=>['AWP', 'Rifler', 'Entry', 'Support', 'IGL', 'Flex'], 'ranks'=>['Silver', 'Gold Nova', 'Master Guardian', 'Eagle', 'Supreme', 'Global Elite']],
            'dota2' => ['name'=>'Dota 2', 'size'=>5,
                'roles'=>['Carry', 'Mid', 'Offlane', 'Support', 'Hard-Support', 'Flex'], 'ranks'=>['Herald', 'Guardian', 'Crusader', 'Archon', 'Legend', 'Ancient', 'Divine', 'Immortal']],
            'pubg' => ['name'=>'PUBG', 'size'=>4,
                'roles'=>['Scout', 'Sniper', 'IGL', 'Support', 'Flex'], 'ranks'=>['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Master']],
            'apex' => ['name'=>'Apex Legends', 'size'=>3,
                'roles'=>['Assault', 'Skirmisher', 'Recon', 'Support', 'Controller', 'Flex'], 'ranks'=>['Rookie', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Master', 'Predator']],
            'overwatch' => ['name'=>'Overwatch 2', 'size'=>5,
                'roles'=>['Tank', 'Damage', 'Support', 'Flex'], 'ranks'=>['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Master', 'Grandmaster', 'Champion']],
            'rivals' => ['name'=>'Marvel Rivals', 'size'=>6,
                'roles'=>['Vanguard', 'Duelist', 'Strategist', 'Flex'], 'ranks'=>['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Grandmaster', 'Celestial', 'Eternity', 'One Above All']],
            'siege' => ['name'=>'Rainbow Six Siege', 'size'=>5,
                'roles'=>['Entry', 'Breacher', 'Support', 'Roamer', 'Anchor', 'Flex'], 'ranks'=>['Copper', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Emerald', 'Diamond', 'Champion']],
            'finals' => ['name'=>'THE FINALS', 'size'=>3,
                'roles'=>['Light', 'Medium', 'Heavy', 'Flex'], 'ranks'=>['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Ruby']],
            'deadby' => ['name'=>'Dead by Daylight', 'size'=>4,
                'roles'=>['Survivor', 'Flex'], 'ranks'=>['Ash', 'Bronze', 'Silver', 'Gold', 'Iridescent']],
            'helldivers' => ['name'=>'Helldivers 2', 'size'=>4,
                'roles'=>['Scout', 'Medic', 'Heavy', 'Support', 'Flex'], 'ranks'=>['Cadet', 'Sergeant', 'Captain', 'Admiral']],
        ];
    }

    public static function url(string $game): string {
        return elgg_generate_url('gamemate:profile', ['game' => $game]);
    }

    public static function get(int $owner, string $game): ?\ElggObject {
        $items = elgg_get_entities([
            'type' => 'object', 'subtype' => 'gm_profile', 'owner_guid' => $owner,
            'metadata_name_value_pairs' => ['game_key' => $game], 'limit' => 1,
        ]);
        return $items[0] ?? null;
    }

    public static function valid(array $data, array $game): bool {
        foreach ($data as $value) {
            if (!is_string($value)) {
                return false;
            }
        }
        $time = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
        return preg_match('/^[^<>\p{C}]{1,40}$/uD', $data['nickname'])
            && in_array($data['rank_key'], ['Unranked', ...$game['ranks']], true)
            && in_array($data['role_key'], $game['roles'], true)
            && in_array($data['mic'], ['yes','no'], true)
            && preg_match($time, $data['start_time']) && preg_match($time, $data['end_time'])
            && $data['start_time'] !== $data['end_time'];
    }
}
