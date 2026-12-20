<?php
namespace GameMate;

use DateTimeImmutable;
use InvalidArgumentException;
use Elgg\Database\QueryBuilder;

final class Recruitment {
    public const PAGE_SIZE = 12;

    public static function zone(): \DateTimeZone {
        return new \DateTimeZone('Asia/Ho_Chi_Minh');
    }

    public static function input(string $name): string {
        $value = get_input($name, '');
        if (!is_string($value)) {
            throw new InvalidArgumentException(elgg_echo('lfg:invalid'));
        }
        return trim($value);
    }

    public static function ranks(array $game): array {
        return ['Unranked', ...$game['ranks']];
    }

    public static function instant(string $date, string $hour): int {
        $text = "$date $hour";
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $text, self::zone());
        if (!$dt || $dt->format('Y-m-d H:i') !== $text) {
            throw new InvalidArgumentException(elgg_echo('lfg:badtime'));
        }
        return $dt->getTimestamp();
    }

    public static function submission(): array {
        $key = self::input('game');
        $game = Profiles::games()[$key] ?? null;
        $title = self::input('headline');
        $notes = self::input('notes');
        $slots = self::input('slots');
        $duration = self::input('duration') ?: '120';
        if (!in_array($duration, ['30','60','90','120','180','240'], true)) throw new InvalidArgumentException(elgg_echo('lfg:badtime'));
        $mic = self::input('admission')==='free'?'no':self::input('mic');
        $mode = self::input('mode');
        $roles = get_input('positions', []);
        if (!$game || $title === '' || mb_strlen($title) > 100 || mb_strlen($notes) > 1200
            || !in_array($mode, ['ranked', 'casual'], true) || !in_array($mic, ['yes','no'], true)
            || !ctype_digit($slots) || (int)$slots < 1 || (int)$slots >= $game['size']) {
            throw new InvalidArgumentException(elgg_echo('lfg:invalid'));
        }
        $entry=self::input('admission')?:'manual';
        if (!in_array($entry,['manual','match','free'],true)) throw new InvalidArgumentException('Chế độ không hợp lệ.');
        if ($entry==='free') {
            $roles=$game['roles'];
            $mic='no';
        }
        if (!is_array($roles) || !$roles || count($roles) > count($game['roles'])) {
            throw new InvalidArgumentException(elgg_echo('lfg:badroles'));
        }
        foreach ($roles as $role) {
            if (!in_array($role, $game['roles'], true)) {
                throw new InvalidArgumentException(elgg_echo('lfg:badroles'));
            }
        }
        $ranks = self::ranks($game);
        $min = array_search(self::input('min_rank'), $ranks, true);
        $max = array_search(self::input('max_rank'), $ranks, true);
        if ($entry==='free') { $min=0; $max=count($ranks)-1; }
        if ($min === false || $max === false || $min > $max) {
            throw new InvalidArgumentException(elgg_echo('lfg:badrank'));
        }
        $start = self::instant(self::input('date'), self::input('start'));
        if ($start <= time()) {
            throw new InvalidArgumentException(elgg_echo('lfg:past'));
        }
        return [
            'title' => $title, 'description' => $notes, 'game_key' => $key,
            'admission'=>$entry, 'play_mode' => $mode, 'mic_required' => $mic, 'capacity' => (int) $slots,
            'positions' => array_values(array_unique($roles)),
            'accepted_ranks' => array_slice($ranks, $min, $max - $min + 1),
            'starts_at' => $start, 'duration_minutes' => (int) $duration, 'gm_state' => 'open',
        ];
    }

    public static function filters(): array {
        $f = [];
        foreach (['game','rank','role','date','from','until','mic','mine','instant'] as $name) {
            $f[$name] = self::input($name);
        }
        $games = Profiles::games();
        if ($f['game'] === 'all') $f['game'] = '';
        if ($f['game'] !== '') {
            if (!isset($games[$f['game']])) throw new InvalidArgumentException(elgg_echo('lfg:invalid'));
            $games = [$games[$f['game']]];
        }
        $ranks = $roles = [];
        foreach ($games as $game) {
            array_push($ranks, ...self::ranks($game));
            array_push($roles, ...$game['roles']);
        }
        if (!in_array($f['rank'], ['', ...$ranks], true) || !in_array($f['role'], ['', ...$roles], true)
            || !in_array($f['mic'], ['', 'yes','no'], true)) {
            throw new InvalidArgumentException(elgg_echo('lfg:invalid'));
        }
        return $f;
    }

    public static function search(array $f, int $offset): array {
        $pairs = ['gm_state' => 'open'];
        foreach (['game' => 'game_key','rank' => 'accepted_ranks','role' => 'positions','mic' => 'mic_required'] as $param => $field) {
            if ($f[$param] !== '') $pairs[$field] = $f[$param];
        }
        $date = $f['date'] ?: '2000-01-01';
        $midnight = self::instant($date, '00:00');
        $a = self::instant($date, $f['from'] ?: '00:00');
        $b = self::instant($date, $f['until'] ?: '23:59');
        $now = time();
        $window = static function (QueryBuilder $qb, $alias) use ($f, $a, $b, $midnight, $now) {
            $join = $qb->joinMetadataTable($alias, 'guid', 'starts_at');
            $ts = "CAST($join.value AS SIGNED)";
            $parts = [$qb->compare($ts, '>', $now, ELGG_VALUE_INTEGER)];
            if ($f['date'] !== '') {
                $parts[] = $qb->compare($ts, '>=', $a, ELGG_VALUE_INTEGER);
                $parts[] = $qb->compare($ts, '<=', $b < $a ? $b + 86400 : $b, ELGG_VALUE_INTEGER);
            } elseif ($f['from'] !== '' || $f['until'] !== '') {
                // Vietnam local seconds since midnight, independent of the database timezone.
                $local = "MOD($ts + 25200, 86400)";
                $parts[] = $qb->merge([
                    $qb->compare($local, '>=', $a - $midnight, ELGG_VALUE_INTEGER),
                    $qb->compare($local, '<=', $b - $midnight, ELGG_VALUE_INTEGER),
                ], $b < $a ? 'OR' : 'AND');
            }
            if ($f['mine'] !== '1') {
                $cap = $qb->joinMetadataTable($alias, 'guid', 'capacity');
                $table = Team::table();
                $parts[] = $qb->compare("CAST($cap.value AS SIGNED)", '>',
                    "(SELECT COUNT(*) FROM $table ga WHERE ga.post_guid=$alias.guid AND ga.status='accepted')");
            }
            return $qb->merge($parts);
        };
        $options = [
            'type' => 'object', 'subtype' => 'gm_post',
            'metadata_name_value_pairs' => $pairs, 'wheres' => [$window],
            'sort_by' => [['property' => 'starts_at', 'direction' => 'ASC', 'signed' => true],
                          ['property' => 'guid', 'direction' => 'ASC']],
            'offset' => $offset, 'limit' => self::PAGE_SIZE + 1,
        ];
        if ($f['mine'] === '1') $options['owner_guid'] = elgg_get_logged_in_user_guid();
        if (($f['instant']??'')!=='1') return elgg_get_entities($options);
        $result=[];
        $uid=elgg_get_logged_in_user_guid();
        $options['limit']=40;
        $options['offset']=0;
        do {
            $batch=elgg_get_entities($options);
            foreach ($batch as $post) {
                if (!$post->active() || !Team::instantRole($post,$uid) || !Team::remaining($post) || (Team::rows($post)[0]['status']??'withdrawn')!=='withdrawn') continue;
                if ($offset>0) { $offset--; continue; }
                $result[]=$post;
                if (count($result)>self::PAGE_SIZE) return $result;
            }
            $options['offset']+=40;
        } while (count($batch)===40);
        return $result;
    }
}

