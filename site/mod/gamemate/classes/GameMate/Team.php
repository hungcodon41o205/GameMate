<?php
namespace GameMate;

use Doctrine\DBAL\Connection;
use DomainException;

final class Team {
    private static function db(): Connection {
        return _elgg_services()->db->getConnection('write');
    }

    public static function table(): string {
        return _elgg_services()->db->prefix . 'gm_applications';
    }

    public static function remaining(Post $post): int {
        $used = self::db()->fetchOne('SELECT COUNT(*) FROM ' . self::table() .
            " WHERE post_guid=? AND status='accepted'", [$post->guid]);
        return max(0, (int) $post->capacity - (int) $used);
    }

    public static function hasRequests(Post $post): bool {
        return (bool) self::db()->fetchOne('SELECT 1 FROM ' . self::table() . ' WHERE post_guid=? LIMIT 1', [$post->guid]);
    }

    public static function rows(Post $post): array {
        $sql = 'SELECT * FROM ' . self::table() . ' WHERE post_guid=?';
        $args = [$post->guid];
        if (!$post->mine()) {
            $sql .= ' AND applicant_guid=?';
            $args[] = elgg_get_logged_in_user_guid();
        }
        return self::db()->fetchAllAssociative($sql . ' ORDER BY created_at, applicant_guid', $args);
    }

    public static function roster(Post $post): array {
        return self::db()->fetchAllAssociative('SELECT applicant_guid,position_key FROM ' . self::table() .
            " WHERE post_guid=? AND status='accepted' ORDER BY updated_at", [$post->guid]);
    }

    public static function issue(Post $post, int $user): ?string {
        $profile = Profiles::get($user, $post->game_key);
        if (!$profile) return 'profile';
        if (!in_array($profile->rank_key, (array) $post->accepted_ranks, true)) return 'rank';
        if ($post->mic_required === 'yes' && $profile->mic !== 'yes') return 'mic';
        return null;
    }

    public static function instantRole(Post $post,int $uid): ?string {
        return Rules::evaluate($post,$uid)[0];
    }

    private static function requireState(bool $condition, string $reason = 'denied'): void {
        if (!$condition) throw new DomainException(elgg_echo('team:' . $reason));
    }

    // Serialize every roster change and edit on the same Elgg entity, including the first application.
    public static function locked(Post $post, callable $operation): mixed {
        return self::db()->transactional(function (Connection $db) use ($post, $operation) {
            $prefix = _elgg_services()->db->prefix;
            $id = (int) $post->guid;
            $owner = $db->fetchOne("SELECT owner_guid FROM {$prefix}entities WHERE guid=? FOR UPDATE", [$id]);
            self::requireState($owner && (int) $owner === (int) $post->owner_guid);
            // Do not rely on metadata cached before waiting for a concurrent edit.
            $meta = $db->fetchAllKeyValue("SELECT name,value FROM {$prefix}metadata WHERE entity_guid=?
                AND name IN ('starts_at','capacity','gm_state','game_key','mic_required','gm_revision')", [$id]);
            self::requireState((int) ($meta['starts_at'] ?? 0) > time(), 'expired');
            self::requireState((string) ($meta['gm_revision'] ?? '') === (string) $post->gm_revision, 'stale');
            return $operation($db, $meta);
        });
    }

    public static function edit(Post $post, array $values): void {
        self::requireState($post->mine());
        self::locked($post, function ($db, $meta) use ($post, $values) {
            self::requireState($meta['gm_state'] === 'open');
            if (self::hasRequests($post)) {
                self::requireState(count($values) === 1 && isset($values['description']), 'locked');
            }
            if (array_diff(array_keys($values),['description'])) $db->delete(Hub::table('lobby'),['post'=>$post->guid]);
            foreach ($values as $key => $value) $post->$key = $value;
            $post->gm_revision = bin2hex(random_bytes(8));
            self::requireState($post->save());
        });
    }

    public static function change(Post $post, string $action, int $target = 0, string $role = '', string $message = ''): void {
        $actor = elgg_get_logged_in_user_guid();
        self::requireState($actor > 0);
        $manager = in_array($action, ['accept','reject','remove','close','cancel'], true);
        self::requireState($manager === $post->mine());
        $user = $manager ? $target : $actor;
        self::locked($post, function (Connection $db, $meta) use ($post, $action, $user, $role, $message) {
            $table = self::table();
            $id = (int) $post->guid;
            $now = time();
            self::requireState($meta['gm_state'] !== 'cancelled', 'closed');
            if (in_array($action,['cancel','close'],true)) $db->delete(Hub::table('invites'),['scope'=>'team','ref'=>$id]);
            if ($action === 'cancel') {
                foreach ($db->fetchFirstColumn("SELECT applicant_guid FROM $table WHERE post_guid=? AND status IN ('pending','accepted')", [$id]) as $to) {
                    Hub::notify($post,(int)$to,'cancel');
                }
                $db->executeStatement("UPDATE $table SET status='closed',updated_at=? WHERE post_guid=? AND status IN ('pending','accepted')", [$now,$id]);
                $post->gm_state='cancelled';
                self::requireState($post->save());
                return;
            }
            if ($action !== 'leave' && $action !== 'remove') {
                self::requireState($meta['gm_state'] === 'open', 'closed');
            }
            if ($action === 'close') {
                foreach ($db->fetchFirstColumn("SELECT applicant_guid FROM $table WHERE post_guid=? AND status='pending'", [$id]) as $to) {
                    Hub::notify($post, (int) $to, 'close');
                }
                $db->executeStatement("UPDATE $table SET status='closed',updated_at=? WHERE post_guid=? AND status='pending'", [$now,$id]);
                $post->gm_state = 'closed';
                self::requireState($post->save());
                return;
            }
            $where = ['post_guid' => $id, 'applicant_guid' => $user];
            $row = $db->fetchAssociative("SELECT status,position_key FROM $table WHERE post_guid=? AND applicant_guid=?", [$id,$user]);
            $status = $row['status'] ?? null;
            $quick=$action==='quick';
            if ($quick) {
                [$role,$reason]=Rules::evaluate($post,$user,true);
                if (!$role) throw new DomainException($reason);
                self::requireState($role!==null && !get_user($user)->isBanned());
                $action='apply';
            }
            if ($action === 'accept' || $action === 'apply') {
                self::requireState($user > 0 && $user !== (int) $post->owner_guid);
                $applicant = get_user($user);
                self::requireState($applicant && !$applicant->isBanned());
                $used = $db->fetchOne("SELECT COUNT(*) FROM $table WHERE post_guid=? AND status='accepted'", [$id]);
                self::requireState((int) $used < (int) $meta['capacity'], 'full');
                $issue = $quick ? null : self::issue($post, $user);
                self::requireState(!$issue, $issue ?? 'denied');
                self::requireState($quick || in_array($action === 'apply' ? $role : ($row['position_key'] ?? ''), (array) $post->positions, true), 'position');
            }
            if ($action === 'apply') {
                self::requireState(!$row || $status === 'withdrawn', 'duplicate');
                self::requireState(mb_strlen($message) <= 300, 'length');
                $data = ['position_key' => $role, 'message' => $message, 'status' => $quick?'accepted':'pending',
                    'created_at' => $now, 'updated_at' => $now];
                if ($row) $db->update($table, $data, $where);
                else $db->insert($table, $where + $data);
                if ($quick) {
                    $db->delete(Hub::table('invites'),['scope'=>'team','ref'=>$id,'recipient'=>$user]);
                    $db->delete(Hub::table('lobby'),['post'=>$id,'player'=>$user]);
                    $db->update(Hub::table('lobby'),['launch'=>0,'ready'=>0],['post'=>$id]);
                    Live::notify($post->owner_guid,'joined_team',$id);
                } else Hub::notify($post, $post->owner_guid, 'apply');
                return;
            }
            $transitions = [
                'accept' => ['pending','accepted'], 'reject' => ['pending','rejected'],
                'withdraw' => ['pending','withdrawn'], 'leave' => ['accepted','withdrawn'],
                'remove' => ['accepted','removed'],
            ];
            self::requireState(isset($transitions[$action]) && $status === $transitions[$action][0], 'stale');
            if (in_array($action,['accept','leave','remove'],true)) {
                $db->delete(Hub::table('invites'),['scope'=>'team','ref'=>$id,'recipient'=>$user]);
                $db->delete(Hub::table('lobby'),['post'=>$id,'player'=>$user]);
                $db->update(Hub::table('lobby'),['launch'=>0,'ready'=>0],['post'=>$id]);
            }
            $db->update($table, ['status' => $transitions[$action][1], 'updated_at' => $now], $where);
            Hub::notify($post, $post->mine() ? $user : $post->owner_guid, $action);
        });
    }
}
