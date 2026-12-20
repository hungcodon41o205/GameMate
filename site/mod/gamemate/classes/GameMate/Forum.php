<?php
namespace GameMate;

final class Forum {
    const RIGHTS=['links'=>'Quản lý liên kết mời','discipline'=>'Cảnh cáo, cấm và gỡ cấm thành viên','events'=>'Quản lý sự kiện','audit'=>'Xem nhật ký quản trị','approve'=>'Duyệt đơn gia nhập','publish'=>'Đăng trong kênh chỉ đọc','moderate'=>'Đóng bình chọn và gỡ phản hồi trong luồng'];
    public static function link(string $scope,int $room=0,string $channel='all',int $root=0): string {
        return htmlspecialchars(elgg_generate_url('gamemate:forum',compact('scope','room','channel','root')),ENT_QUOTES);
    }
    public static function roles(int $clan,int $player): array {
        return Hub::db()->fetchAllAssociative('SELECT r.* FROM '.Hub::table('assignments').' a JOIN '.Hub::table('roles').' r ON a.role_id=r.id WHERE a.clan=? AND a.player=?',[$clan,$player])?:[];
    }
    public static function role(int $clan,int $player): array {
        return self::roles($clan,$player)[0]??[];
    }
    public static function can(int $clan,int $player,string $right): bool {
        foreach(self::roles($clan,$player) as $role) if(in_array($right,explode(',',$role['rights']),true)) return true;
        return false;
    }
    private static function check($ok,string $message='Bạn không có quyền thực hiện thao tác này.'): void {
        if (!$ok) throw new \DomainException($message);
    }
    public static function context(string $scope,int $room,string $channel,int $root): array {
        $uid=elgg_get_logged_in_user_guid();
        self::check($uid && $root>=0);
        $owner=$moderate=false;
        $write=true;
        $msg=null;
        if ($root) {
            $msg=Archive::resolve($scope,$root);
            self::check($msg,'Tin gốc không còn khả dụng.');
            $room=(int)$msg['room'];
            $channel=$msg['channel'];
        }
        if (in_array($scope,['roles','events','audit'],true)) {
            self::check(!$root);
            $name=Archive::name('clan',$room,'all');
            $owner=Hub::db()->fetchOne('SELECT owner FROM '.Hub::table('clans').' WHERE id=?',[$room])==$uid;
            self::check($owner || $scope==='events' || ($scope==='audit' && self::can($room,$uid,'audit')));
            $back=Social::clanUrl($room);
        } elseif ($scope==='game') {
            self::check(isset(Profiles::games()[$channel]));
            $name=Profiles::games()[$channel]['name'];
            $room=0;
            $back=elgg_generate_url('gamemate:community',['game'=>$channel]);
            $moderate=elgg_is_admin_logged_in();
        } else {
            self::check(in_array($scope,['dm','group','clan'],true) && $room>0);
            if ($scope!=='clan') $channel='all';
            $name=Archive::name($scope,$room,$channel);
            if ($scope==='clan') {
                $back=Social::clanUrl($room,$channel);
                $owner=Hub::db()->fetchOne('SELECT owner FROM '.Hub::table('clans').' WHERE id=?',[$room])==$uid;
                $write=Spaces::writable($room,$uid,$channel);
                $moderate=$owner || self::can($room,$uid,'moderate');
            } elseif ($scope==='group') {
                $back=elgg_generate_url('gamemate:groups',compact('room'));
                $moderate=Hub::db()->fetchOne('SELECT owner FROM '.Hub::table('circles').' WHERE id=?',[$room])==$uid;
            } else $back=elgg_generate_url('gamemate:chat',['peer'=>$room]);
        }
        $space=$scope==='dm'?'dm:'.min($uid,$room).':'.max($uid,$room):"$scope:$room:$channel";
        if ($root) {
            $back=Archive::jump($scope,$msg);
            $space.=':'.($scope==='dm'?(int)(get_entity($root)->gm_inbox?:$root):$root);
        }
        return compact('scope','room','channel','root','name','owner','write','moderate','space','back','msg','uid');
    }
    public static function run(array $params,string $op,int $id,string $body,array $values,int $choice,string $extra=""): void {
        $db=Hub::db();
        $db->transactional(function() use($db,$params,$op,$id,$body,$values,$choice,$extra){
            $ctx=self::context(...$params);
            extract($ctx);
            $author=$uid;
            $created=time();
            $roles=Hub::table('roles');
            $links=Hub::table('assignments');
            $polls=Hub::table('polls');
            $votes=Hub::table('votes');
            $thread=Hub::table('discussion');
            if ($scope==='events') {
                Guild::event($ctx,$op,$id,$body,$extra);
                return;
            }
            self::check($scope!=='audit');
            if (in_array($op,['subscribe','unsubscribe'],true)) {
                self::check(in_array($scope,['clan','group','dm'],true));
                $table=Hub::table('subscriptions');
                $db->delete($table,['space'=>$space,'player'=>$uid]);
                if ($op==='subscribe') $db->insert($table,['space'=>$space,'player'=>$uid,'root'=>$root]);
                return;
            }
            if ($scope==='roles') {
                self::check($owner);
                $clan=$room;
                if ($id) self::check($db->fetchOne("SELECT id FROM $roles WHERE clan=? AND id=? FOR UPDATE",[$clan,$id]));
                if ($op==='assign' || $op==='multi') {
                    self::check($choice!==$uid && $db->fetchOne('SELECT player FROM '.Hub::table('clan_members').' WHERE clan=? AND player=? FOR UPDATE',[$clan,$choice]));
                    $db->delete($links,['clan'=>$clan,'player'=>$choice]);
                    $labels=[];
                    foreach(array_unique($op==='multi'?$values:($id?[$id]:[])) as $rid){
                        $name=$db->fetchOne("SELECT label FROM $roles WHERE id=? AND clan=? FOR UPDATE",[(int)$rid,$clan]);
                        self::check($name!==false);
                        $labels[]=$name;
                        $db->insert($links,['clan'=>$clan,'player'=>$choice,'role_id'=>(int)$rid]);
                    }
                    Guild::audit($room,'Phân quyền · '.get_user($choice)->getDisplayName().' · '.(implode(', ',$labels)?:'Gỡ tất cả'));
                } elseif ($op==='delete' && $id) {
                    Guild::audit($room,'Xóa vai trò · '.$db->fetchOne("SELECT label FROM $roles WHERE id=?",[$id]));
                    $db->delete($roles,compact('clan','id'));
                }
                elseif ($op==='role') {
                    $label=trim($body);
                    $badge=isset(Guild::BADGES[$extra])?$extra:'cyan';
                    Guild::audit($room,($id?'Sửa':'Tạo').' vai trò · '.$label.' · '.implode(', ',array_intersect_key(self::RIGHTS,array_flip($values))));
                    $rights=implode(',',array_intersect(array_keys(self::RIGHTS),$values));
                    self::check($label!=='' && mb_strlen($label)<=36 && $rights!=='' && !$db->fetchOne("SELECT id FROM $roles WHERE clan=? AND label=? AND id<>?",[$clan,$label,$id]),'Nhập tên riêng và chọn ít nhất một quyền.');
                    if ($id) $db->update($roles,compact('label','rights','badge'),compact('clan','id'));
                    else $db->insert($roles,compact('clan','label','rights','badge'));
                } else self::check(false);
            } elseif ($root) {
                if ($op==='reply') {
                    self::check($write && trim($body)!=='' && mb_strlen($body)<=2000,'Không thể đăng. Kiểm tra quyền gửi và độ dài từ 1 đến 2.000 ký tự.');
                    $db->insert($thread,compact('space','author','body','created'));
                    Guild::reply($ctx);
                } else {
                    if ($scope==='clan') Guild::audit($room,'Gỡ phản hồi #'.$id.' trong luồng #'.$root);
                    self::check($op==='remove' && $db->delete($thread,compact('space','id')+($moderate?[]:compact('author'))));
                }
            } elseif ($op==='create') {
                self::check($write);
                $question=trim($body);
                $list=array_values(array_filter(array_map('trim',$values),fn($s)=>$s!==''));
                self::check($question!=='' && mb_strlen($question)<=160 && count($list)>=2 && count($list)<=6 && count(array_unique(array_map('mb_strtolower',$list)))===count($list) && max(array_map('mb_strlen',$list))<=80,'Cần câu hỏi và 2–6 lựa chọn khác nhau, mỗi lựa chọn tối đa 80 ký tự.');
                $choices=json_encode($list,JSON_THROW_ON_ERROR);
                $db->insert($polls,compact('space','author','created','question','choices'));
            } else {
                $poll=$db->fetchAssociative("SELECT * FROM $polls WHERE space=? AND id=? FOR UPDATE",[$space,$id]);
                self::check($poll && !$poll['closed'],'Bình chọn không tồn tại hoặc đã đóng.');
                if ($op==='close') {
                    self::check($moderate || $poll['author']==$uid);
                    if ($scope==='clan') Guild::audit($room,'Đóng bình chọn #'.$id);
                    $db->update($polls,['closed'=>1],compact('id'));
                } else {
                    self::check($op==='vote' && isset(json_decode($poll['choices'],true)[$choice]));
                    $db->executeStatement("INSERT INTO $votes(poll,player,choice) VALUES (?,?,?) ON DUPLICATE KEY UPDATE choice=VALUES(choice)",[$id,$uid,$choice]);
                }
            }
        });
    }
}
