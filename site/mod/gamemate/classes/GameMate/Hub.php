<?php
namespace GameMate;

final class Hub {
    public static function db() { return _elgg_services()->db->getConnection('write'); }
    public static function table(string $suffix): string { return _elgg_services()->db->prefix . 'gm_' . $suffix; }

    public static function notify(Post $p, int $recipient, string $kind): void {
        self::db()->insert(self::table('alerts'), [
            'post_guid'=>$p->guid, 'recipient'=>$recipient, 'actor'=>elgg_get_logged_in_user_guid(),
            'kind'=>$kind, 'created_at'=>time(),
        ]);
    }

    public static function unread(): int {
        Archive::dispatch();
        return Preferences::count(elgg_get_logged_in_user_guid(),'',true);
    }

    public static function schedule(bool $past = false, int $limit = 12, int $offset = 0): array {
        $uid = (int) elgg_get_logged_in_user_guid();
        $table = Team::table();
        return elgg_get_entities([
            'type'=>'object','subtype'=>'gm_post','offset'=>$offset,
            'metadata_name_value_pairs'=>['gm_state'=>['open','closed']],'limit'=>$limit,
            'wheres'=>[static function($qb,$alias) use ($past,$uid,$table) {
                $join = $qb->joinMetadataTable($alias,'guid','starts_at');
                return $qb->merge([
                    $qb->compare("CAST($join.value AS SIGNED)", $past ? '<=' : '>', time(), ELGG_VALUE_INTEGER),
                    $qb->merge([
                        $qb->compare("$alias.owner_guid",'=',$uid,ELGG_VALUE_INTEGER),
                        $qb->compare("(SELECT COUNT(*) FROM $table a WHERE a.post_guid=$alias.guid AND a.applicant_guid=$uid AND a.status='accepted')",'>',0,ELGG_VALUE_INTEGER)
                    ],'OR')
                ]);
            }],
            'sort_by'=>[['property'=>'starts_at','signed'=>true,'direction'=>$past?'DESC':'ASC']],
        ]);
    }

    public static function candidates(Post $post): array {
        if ($post->gm_state==='cancelled') return [];
        $uid = elgg_get_logged_in_user_guid();
        $ids = array_map('intval',array_column(Team::roster($post),'applicant_guid'));
        $ids[]=(int)$post->owner_guid;
        return in_array($uid,$ids,true) ? array_values(array_diff(array_unique($ids),[$uid])) : [];
    }

    public static function end(Post $p): int {
        return (int)$p->starts_at + 60 * ((int)$p->duration_minutes ?: 120);
    }

    public const FEEDBACK=['punctual'=>'Đúng giờ','helpful'=>'Hỗ trợ tốt','friendly'=>'Thân thiện','late'=>'Đến muộn','absent'=>'Bỏ hẹn','conduct'=>'Thái độ chưa tốt'];

    public static function reputation(int $uid): array {
        $table=self::table('ratings');
        $r=self::db()->fetchAssociative("SELECT COUNT(*) people,COALESCE(SUM(n),0) votes,
            AVG(mean_stars) stars,COALESCE(SUM(mean_stars>=4),0) positive
            FROM (SELECT author,COUNT(*) n,AVG(stars) mean_stars FROM $table WHERE target=? GROUP BY author) peers",[$uid]);
        return self::standing((int)$r['people'],(int)$r['positive'],(float)$r['stars']) + ['votes'=>(int)$r['votes']];
    }

    public static function standing(int $people,int $positive,float $stars): array {
        $percent=$people ? (int)round(100*$positive/$people) : 0;
        $label=match(true) {
            $people===0=>'Chưa có đánh giá',
            $people<3=>'Đang tích lũy',
            $positive/$people>=0.8 && $stars>=4=>'Đồng đội uy tín',
            default=>'Đã được đánh giá',
        };
        return compact('people','percent','stars','label','positive');
    }

    // Keep each original action, unread state and destination in its own disclosure.
    public static function bundles(array $items, \DateTimeZone $tz): array {
        $groups=[];
        foreach ($items as $row) {
            $date=(new \DateTimeImmutable('@'.$row['created_at']))->setTimezone($tz)->format('Y-m-d');
            $subject=match($row['kind']) {
                'dm'=>(int)$row['actor'],
                'reaction','comment','wall','wall_react','wall_watch','event_join','cup_join'=>(int)$row['context_id'],
                default=>0,
            };
            $key=$subject ? implode(':',[$row['recipient'],$date,$row['kind'],$subject]) : 'single:'.$row['id'];
            $groups[$key][]=$row;
        }
        return array_values($groups);
    }

    public static function score(int $uid): string {
        $r=self::reputation($uid);
        return $r['people'] ? '★ '.number_format($r['stars'],1).'/5 · '.$r['people'].' đồng đội · '.$r['label'] : $r['label'];
    }

    // Daily availability repeats on both sides of midnight. All times use UTC+7.
    public static function compatibility(string $from, string $to, string $kickoff, int $duration,
        string $role, array $positions, array $ladder, string $rank, ?string $captain): array {
        $minute = static fn(string $time) => (int) substr($time,0,2)*60 + (int) substr($time,3,2);
        $a = $minute($from);
        $b = $minute($to);
        if ($b < $a) $b += 1440;
        $start = $minute($kickoff);
        $duration = max(1, $duration);
        $overlap = 0;
        for ($shift = -1440; $shift < $start + $duration; $shift += 1440) {
            $overlap += max(0, min($start+$duration, $b+$shift) - max($start, $a+$shift));
        }
        $exact = in_array($role,$positions,true);
        $flex = $role === 'Flex' || in_array('Flex',$positions,true);
        $x = array_search($rank,$ladder,true);
        $y = array_search($captain,$ladder,true);
        $gap = $x === false || $y === false ? null : abs($x-$y);
        return [
            ["Trùng $overlap/$duration phút", (int)floor(50*$overlap/$duration), 50],
            [$exact ? "Đúng vị trí $role" : ($flex ? 'Vị trí linh hoạt' : 'Khác vị trí'), $exact ? 30 : ($flex ? 20 : 0), 30],
            [$gap === null ? 'Chưa rõ hạng chủ đội' : ($gap ? "Cách chủ đội $gap bậc" : 'Cùng hạng chủ đội'),
                $gap === null ? 0 : max(0, 20-5*$gap), 20],
        ];
    }

    public static function suggestions(string $onlyGame = '', bool $fullTime = false): array {
        $uid = elgg_get_logged_in_user_guid();
        $matches = [];
        foreach (Profiles::games() as $key=>$game) {
            if ($onlyGame !== '' && $onlyGame !== $key) continue;
            $profile = Profiles::get($uid,$key);
            if (!$profile) continue;
            $filters = array_fill_keys(['role','date','from','until','mine'], '');
            $filters += ['game'=>$key, 'rank'=>$profile->rank_key,'mic'=>$profile->mic === 'yes' ? '' : 'no'];
            for ($offset=0; ; $offset+=Recruitment::PAGE_SIZE) {
                $posts = Recruitment::search($filters,$offset);
                foreach (array_slice($posts,0,Recruitment::PAGE_SIZE) as $p) {
                    if ($p->mine() || !$p->active() || !Team::remaining($p)
                        || (Team::rows($p)[0]['status'] ?? 'withdrawn') !== 'withdrawn') continue;
                    $parts = self::compatibility(
                        $profile->start_time, $profile->end_time, $p->localTime()->format('H:i'),
                        (int) ($p->duration_minutes ?: 120), $profile->role_key, (array) $p->positions,
                        $game['ranks'], $profile->rank_key, Profiles::get($p->owner_guid,$key)?->rank_key
                    );
                    if ($fullTime && $parts[0][1] !== 50) continue;
                    $matches[] = [$p, array_sum(array_column($parts, 1)), $parts];
                }
                if (count($posts)<=Recruitment::PAGE_SIZE) break;
            }
        }
        usort($matches,fn($a,$b)=>($b[1]<=>$a[1]) ?: ($a[0]->starts_at<=>$b[0]->starts_at));
        return array_slice($matches,0,12);
    }
}
