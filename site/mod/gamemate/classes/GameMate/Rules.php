<?php
namespace GameMate;

final class Rules {
    const MODES=['ranked'=>'Đấu hạng','casual'=>'Chơi thường'];
    const ACCESS=['inherit'=>'Theo tin tuyển','profile'=>'Bắt buộc hồ sơ game','manual'=>'Chỉ duyệt thủ công'];
    public static function url(string $game): string {
        return elgg_generate_url('gamemate:rules',compact('game'));
    }
    public static function defaults(): array {
        return ['rules'=>'','ranked'=>['access'=>'inherit','rank'=>'','mic'=>false],'casual'=>['access'=>'inherit','rank'=>'','mic'=>false]];
    }
    public static function current(string $game,bool $lock=false): array {
        if (!isset(Profiles::games()[$game])) throw new \DomainException('Trò chơi không hợp lệ.');
        $row=Hub::db()->fetchAssociative('SELECT revision,policy FROM '.Hub::table('rules').' WHERE game=? ORDER BY revision DESC LIMIT 1'.($lock?' FOR UPDATE':''),[$game]);
        return $row?['revision'=>(int)$row['revision']]+json_decode($row['policy'],true):['revision'=>0]+self::defaults();
    }
    public static function accepted(string $game,int $uid,array $policy): bool {
        if ($policy['rules']==='') return true;
        return Hub::db()->fetchOne('SELECT revision FROM '.Hub::table('ack').' WHERE game=? AND player=?',[$game,$uid])==$policy['revision'];
    }
    public static function update(string $game,int $version,string $op,array $values): void {
        $uid=elgg_get_logged_in_user_guid();
        if (!$uid || ($op!=='accept' && !elgg_is_admin_logged_in())) throw new \DomainException('Chỉ quản trị viên được thay đổi quy tắc.');
        Hub::db()->transactional(function($db)use($uid,$game,$version,$op,$values){
            $policy=self::current($game,true);
            if ($policy['revision']!==$version) throw new \DomainException('Quy tắc đã thay đổi. Hãy đọc lại phiên bản mới.');
            if ($op==='accept'){
                if ($policy['rules']==='' || ($values['agree']??'')!=='yes') throw new \DomainException('Hãy xác nhận đã đọc nội quy.');
                $db->executeStatement('INSERT INTO '.Hub::table('ack').' (game,player,revision,created) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE revision=VALUES(revision),created=VALUES(created)',[$game,$uid,$version,time()]);
                return;
            }
            $next=self::defaults();
            if ($op==='publish'){
                $next['rules']=trim($values['rules']??'');
                if (mb_strlen($next['rules'])>1200) throw new \DomainException('Nội quy tối đa 1.200 ký tự.');
                foreach(self::MODES as $mode=>$label){
                    $access=$values[$mode.'_access']??'';
                    $rank=$values[$mode.'_rank']??'';
                    if(!isset(self::ACCESS[$access]) || !in_array($rank,['',...Profiles::games()[$game]['ranks']],true)) throw new \DomainException('Điều kiện không hợp lệ cho game này.');
                    $next[$mode]=compact('access','rank')+['mic'=>($values[$mode.'_mic']??'')==='yes'];
                }
            } elseif($op!=='reset') throw new \DomainException('Thao tác không hợp lệ.');
            unset($policy['revision']);
            if ($next==$policy) throw new \DomainException('Quy tắc chưa có thay đổi.');
            $db->insert(Hub::table('rules'),['game'=>$game,'revision'=>$version+1,'author'=>$uid,'created'=>time(),'policy'=>json_encode($next,JSON_UNESCAPED_UNICODE)]);
        });
    }
    public static function reasons(string $game,string $mode,int $uid,array $policy): array {
        $rule=$policy[$mode];
        if ($rule['access']==='manual') return ['Cộng đồng yêu cầu chủ đội duyệt đơn.'];
        $reasons=[];
        if (!self::accepted($game,$uid,$policy)) $reasons[]='Chưa xác nhận nội quy mới nhất.';
        if ($rule['access']==='profile'||$rule['rank']!==''||$rule['mic']){
            $profile=Profiles::get($uid,$game);
            if (!$profile) $reasons[]='Cần tạo hồ sơ cho game này.';
            else {
                $ranks=Recruitment::ranks(Profiles::games()[$game]);
                $index=array_search($profile->rank_key,$ranks,true);
                if ($rule['rank']!=='' && ($index===false || $index<array_search($rule['rank'],$ranks,true))) $reasons[]='Cần rank từ '.$rule['rank'].' trở lên.';
                if ($rule['mic'] && $profile->mic!=='yes') $reasons[]='Cần mic trong hồ sơ.';
            }
        }
        return $reasons;
    }
    public static function evaluate(Post $post,int $uid,bool $lock=false): array {
        $key=$post->game_key;
        $mode=$post->play_mode;
        if (!$uid || $uid==$post->owner_guid || !in_array($post->admission,['free','match'],true) || Friends::blocked($uid,$post->owner_guid) || !isset(self::MODES[$mode],Profiles::games()[$key])) return [null,'Không thể vào nhanh.'];
        $policy=self::current($key,$lock);
        $issues=self::reasons($key,$mode,$uid,$policy);
        if ($issues) return [null,implode(' ',$issues)];
        $game=Profiles::games()[$key];
        $profile=Profiles::get($uid,$key);
        $role=$profile?->role_key;
        if ($post->admission==='free') {
            if ($post->mic_required!=='no' || array_diff($game['roles'],(array)$post->positions) || array_diff(Recruitment::ranks($game),(array)$post->accepted_ranks)) return [null,'Tin tuyển cần duyệt.'];
            return [in_array($role,$game['roles'],true)?$role:'Linh hoạt',''];
        }
        $issue=Team::issue($post,$uid);
        if ($issue) return [null,['profile'=>'Cần hồ sơ game.','rank'=>'Ngoài khoảng rank của đội.','mic'=>'Đội yêu cầu mic.'][$issue]];
        if(!in_array($role,$game['roles'],true) || !in_array($role,(array)$post->positions,true)) return [null,'Vị trí chưa khớp tin tuyển.'];
        return [$role,''];
    }
}
