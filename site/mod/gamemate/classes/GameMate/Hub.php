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
        if ($post->mine()) return $ids;
        return in_array($uid,$ids,true) ? [(int)$post->owner_guid] : [];
    }

    public static function end(Post $p): int {
        return (int)$p->starts_at + 60 * ((int)$p->duration_minutes ?: 120);
    }

    public static function score(int $uid): string {
        $r = self::db()->fetchAssociative('SELECT COUNT(*) n,AVG(stars) avg_score FROM '.self::table('ratings').' WHERE target=?',[$uid]);
        return $r['n'] ? '★ '.number_format($r['avg_score'],1).' / 5 · '.$r['n'].' đánh giá' : 'Chưa có đánh giá';
    }

    public static function suggestions(): array {
        $uid = elgg_get_logged_in_user_guid();
        $matches = [];
        foreach (Profiles::games() as $key=>$game) {
            $profile = Profiles::get($uid,$key);
            if (!$profile) continue;
            $filters = array_fill_keys(['role','date','from','until','mine'], '');
            $filters += ['game'=>$key, 'rank'=>$profile->rank_key,'mic'=>$profile->mic === 'yes' ? '' : 'no'];
            for ($offset=0; ; $offset+=Recruitment::PAGE_SIZE) {
                $posts = Recruitment::search($filters,$offset);
                foreach (array_slice($posts,0,Recruitment::PAGE_SIZE) as $p) {
                    if ($p->mine() || Team::rows($p)) continue;
                    $hour = $p->localTime()->format('H:i');
                    $a = $profile->start_time;
                    $b = $profile->end_time;
                    $reasons = [];
                    if ($a <= $b ? ($hour >= $a && $hour <= $b) : ($hour >= $a || $hour <= $b)) $reasons['Đúng giờ chơi']=50;
                    if (in_array($profile->role_key,(array)$p->positions,true)) $reasons['Đúng vị trí']=30;
                    if (Profiles::get($p->owner_guid,$key)?->rank_key === $profile->rank_key) $reasons['Cùng hạng chủ đội']=20;
                    $matches[] = [$p,array_sum($reasons),implode(' · ',array_keys($reasons))];
                }
                if (count($posts)<=Recruitment::PAGE_SIZE) break;
            }
        }
        usort($matches,fn($a,$b)=>($b[1]<=>$a[1]) ?: ($a[0]->starts_at<=>$b[0]->starts_at));
        return array_slice($matches,0,12);
    }
}
