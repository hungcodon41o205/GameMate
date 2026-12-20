<?php
namespace GameMate;

final class Invites {
    private static function check($ok,string $reason='Lời mời không còn hiệu lực.'): void {
        if (!$ok) throw new \DomainException($reason);
    }

    public static function inbox(int $uid): array {
        $friends=Friends::ids($uid);
        $rows=Hub::db()->fetchAllAssociative('SELECT * FROM '.Hub::table('invites').' WHERE recipient=? AND created_at>? ORDER BY id DESC',[$uid,time()-604800]);
        $out=[];
        foreach ($rows as $row) {
            $from=(int)$row['sender'];
            if (!in_array($from,$friends,true)||Friends::blocked($from,$uid)) continue;
            $id=(int)$row['ref'];
            if ($row['scope']==='team') {
                $p=get_entity($id);
                if (!$p instanceof Post || $p->starts_at<=time() || $p->gm_state!=='open' || !Team::remaining($p) || Lobby::allowed($p)) continue;
                $out[]=$row+['title'=>$p->title,'game'=>$p->game_key,'roles'=>(array)$p->positions,'info'=>$p->localTime()->format('H:i · d/m').' · Còn '.Team::remaining($p).' chỗ'];
            } else {
                $c=Hub::db()->fetchAssociative('SELECT * FROM '.Hub::table('clans').' WHERE id=?',[$id]);
                if (!$c || !$c['recruiting'] || Social::channels($id,$uid) || !self::manager($c,$from)) continue;
                $out[]=$row+['title'=>$c['name'],'game'=>$c['game'],'roles'=>[],'info'=>'Vào trực tiếp'];
            }
        }
        return $out;
    }

    private static function manager(array $c,int $uid): bool {
        return (int)$c['owner']===$uid || Hub::db()->fetchOne('SELECT deputy FROM '.Hub::table('clan_members').' WHERE clan=? AND player=?',[$c['id'],$uid]);
    }

    public static function change(string $op,string $scope,int $id,int $target,int $key,string $role): string {
        $uid=elgg_get_logged_in_user_guid();
        $table=Hub::table('invites');
        $db=Hub::db();
        self::check(in_array($scope,['team','clan'],true));
        $team=$scope==='team';
        $url=elgg_generate_url('gamemate:'.($team?'lobby':'clan'),[($team?'guid':'id')=>$id]);
        $inbox=elgg_generate_url('gamemate:friends',['tab'=>'invites']);
        if ($op==='reject'||$op==='revoke') {
            self::check($db->delete($table,['id'=>$key,'scope'=>$scope,'ref'=>$id,($op==='reject'?'recipient':'sender')=>$uid]));
            return $op==='reject'?$inbox:$url;
        }
        self::check($op==='send'||$op==='accept');
        $p=$team?get_entity($id):null;
        $run=function($db,$meta=[]) use ($table,$op,$scope,$team,$id,$target,$key,$uid,$role,$p) {
            $send=$op==='send';
            $to=$send?$target:$uid;
            $where=['scope'=>$scope,'ref'=>$id,'recipient'=>$to];
            $row=$db->fetchAssociative("SELECT * FROM $table WHERE scope=? AND ref=? AND recipient=? FOR UPDATE",array_values($where));
            if ($row && $row['created_at']<=time()-604800) {
                $db->delete($table,$where);
                $row=false;
            }
            if ($send) self::check(!$row,'Đã gửi lời mời.');
            else self::check($row && (int)$row['id']===$key);
            $from=$send?$uid:(int)$row['sender'];
            self::check($from!==$to && in_array($to,Friends::ids($from),true) && !Friends::blocked($from,$to),'Chỉ mời được bạn bè.');
            foreach ([$to,$from] as $player) self::check(($u=get_user($player)) && !$u->isBanned());
            if ($team) {
                self::check((int)$p->owner_guid===$from && $meta['gm_state']==='open' && Team::remaining($p)>0,'Đội đã đủ người hoặc đóng tuyển.');
                $apps=Team::table();
                $member=['post_guid'=>$id,'applicant_guid'=>$to];
                $status=$db->fetchOne("SELECT status FROM $apps WHERE post_guid=? AND applicant_guid=?",[$id,$to]);
                self::check($status!=='accepted','Đã có trong đội.');
                $issue=Team::issue($p,$to);
                self::check(!$issue,['profile'=>'Cần hồ sơ game.','rank'=>'Hạng chưa phù hợp.','mic'=>'Đội yêu cầu mic.'][$issue]??'Không đủ điều kiện.');
                if (!$send) {
                    self::check(in_array($role,(array)$p->positions,true),'Hãy chọn vị trí tuyển.');
                    $data=['position_key'=>$role,'status'=>'accepted','updated_at'=>time()];
                    if ($status) $db->update($apps,$data,$member);
                    else $db->insert($apps,$member+$data+['created_at'=>time(),'message'=>'']);
                    $db->delete(Hub::table('lobby'),['post'=>$id,'player'=>$to]);
                    $db->update(Hub::table('lobby'),['launch'=>0,'ready'=>0],['post'=>$id]);
                }
            } else {
                $c=$db->fetchAssociative('SELECT * FROM '.Hub::table('clans').' WHERE id=? FOR UPDATE',[$id]);
                Command::eligible($id,$to);
                self::check($c && $c['recruiting'] && self::manager($c,$from) && !Social::channels($id,$to));
                if (!$send) {
                    $member=['clan'=>$id,'player'=>$to];
                    $db->delete(Hub::table('clan_requests'),$member);
                    $db->insert(Hub::table('clan_members'),$member);
                }
            }
            if ($send) {
                $db->insert($table,$where+['sender'=>$from,'created_at'=>time()]);
                Live::notify($to,$scope.'_inv',$id);
            } else {
                $db->delete($table,$where);
                Live::notify($from,'joined_'.$scope,$id);
            }
        };
        if ($team) {
            self::check($p instanceof Post);
            Team::locked($p,$run);
        } else $db->transactional($run);
        return $url;
    }
}
