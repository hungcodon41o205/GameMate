<?php
namespace GameMate;

final class Rewards {
    public const TABS=['daily'=>'Hôm nay','weekly'=>'Tuần này','awards'=>'Thành tích','store'=>'Cửa hàng','gear'=>'Tủ đồ'];
    public const TYPES=['frame'=>'Khung avatar','cover'=>'Ảnh bìa','title'=>'Danh hiệu'];
    public const ITEMS=[
        'aurora'=>['frame','Cực quang',null,'#71ffae'],
        'mythic'=>['title','Chiến thần',null,'#ffa3f6'],
        'ion'=>['frame','Xung điện',30,'#42e8ff'],
        'nova'=>['frame','Tinh vân',70,'#bc89ff'],
        'solar'=>['frame','Nhật thực',120,'#ffbe62'],
        'valorant'=>['cover','Valorant',40,'#ff8189'],
        'apex'=>['cover','Apex Legends',80,'#fdbe77'],
        'night'=>['title','Cú đêm',20,'#9dcaff'],
        'ace'=>['title','Át chủ bài',60,'#ff90bd'],
        'legend'=>['title','Huyền thoại',200,'#ffe392'],
    ];

    public static function inventory(int $uid): array {
        $rows=Hub::db()->fetchAllAssociativeIndexed('SELECT code,coins,equipped,bio FROM '.Hub::table('rewards').' WHERE player=?',[$uid]);
        $gear=[];
        foreach ($rows as $code=>$r) if ($r['equipped']) $gear[$r['equipped']]=$code;
        return ['rows'=>$rows,'gear'=>$gear,'balance'=>array_sum(array_column($rows,'coins')),'bio'=>$rows['bio']['bio']??''];
    }

    public static function periods(int $now): array {
        $date=(new \DateTimeImmutable('@'.$now))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->setTime(0,0);
        return ['daily'=>$date->getTimestamp(),'weekly'=>$date->modify('monday this week')->getTimestamp(),'awards'=>0];
    }

    public static function tasks(int $uid,string $tab,int $start): array {
        if ($tab==='awards') {
            $counts=Progression::players()[$uid]['counts']??[];
            $tasks=[];
            foreach (Progression::RULES as $key=>[$label,,,$goal,$badge]) {
                $tasks[$key]=[$badge,$label,$counts[$key]??0,$goal,80,40];
            }
            return $tasks;
        }
        $db=Hub::db();
        $count=fn($table,$cond,$field='author')=>(int)$db->fetchOne('SELECT COUNT(*) FROM '.Hub::table($table)." WHERE $field=? AND created_at>=? AND $cond",[$uid,$start]);
        $posts=$count('wall','parent IS NULL AND clan IS NULL AND moderated=0');
        $replies=$count('wall','parent IS NOT NULL AND moderated=0 AND parent IN (SELECT id FROM '.Hub::table('wall').' WHERE moderated=0)');
        $team=(int)$db->fetchOne('SELECT COUNT(*) FROM '._elgg_services()->db->prefix."entities WHERE owner_guid=? AND time_created>=? AND enabled='yes' AND subtype='gm_post' AND access_id IN (?,?)",[$uid,$start,ACCESS_PUBLIC,ACCESS_LOGGED_IN]);
        if ($tab==='daily') return [
            'login'=>['Điểm danh','Đăng nhập GameMate',1,1,30,10],
            'post'=>['Mở chủ đề','Đăng bài trong cộng đồng game',$posts,1,20,15],
            'talk'=>['Bắt chuyện','Trả lời bài trong cộng đồng',$replies,1,15,10],
            'lead'=>['Tập hợp đội hình','Đăng tin tuyển đồng đội',$team,1,25,15],
        ];
        return [
            'days'=>['Giữ nhịp','Nhận thưởng điểm danh 3 ngày',$count('rewards',"code LIKE 'daily:login:%'",'player'),3,100,50],
            'lead'=>['Đội trưởng','Đăng 2 tin tuyển đồng đội',$team,2,75,35],
            'post'=>['Góc chiến thuật','Đăng 3 bài trong cộng đồng game',$posts,3,80,40],
            'talk'=>['Sôi nổi','Trả lời 5 bài trong cộng đồng',$replies,5,90,45],
        ];
    }

    public static function change(string $op,string $tab,string $code,string $bio=''): void {
        $uid=elgg_get_logged_in_user_guid();
        $table=Hub::table('rewards');
        Hub::db()->transactional(function($db) use($uid,$table,$op,$tab,$code,$bio) {
            $db->fetchOne('SELECT guid FROM '._elgg_services()->db->prefix.'entities WHERE guid=? FOR UPDATE',[$uid]);
            $now=time();
            $inv=self::inventory($uid);
            $base=['player'=>$uid,'created_at'=>$now];
            if ($op==='claim' && isset(self::periods($now)[$tab])) {
                $start=self::periods($now)[$tab];
                foreach (self::tasks($uid,$tab,$start) as $key=>[,,$n,$goal,$coins,$xp]) {
                    if ($code!=="$tab:$key:$start") continue;
                    if (isset($inv['rows'][$code])) throw new \DomainException('Bạn đã nhận thưởng.');
                    if ($n<$goal) throw new \DomainException('Chưa đủ tiến độ.');
                    $db->insert($table,$base+compact('code','coins','xp'));
                    return;
                }
                throw new \DomainException('Nhiệm vụ đã đổi. Hãy tải lại trang.');
            }
            if ($op==='bio') {
                if (mb_strlen($bio)>140) throw new \DomainException('Giới thiệu tối đa 140 ký tự.');
                $db->executeStatement("INSERT INTO $table (player,code,bio,created_at) VALUES (?,'bio',?,?) ON DUPLICATE KEY UPDATE bio=VALUES(bio)",[$uid,$bio,$now]);
                return;
            }
            if (!isset(self::ITEMS[$code])) throw new \DomainException('Vật phẩm không tồn tại.');
            [$type,,$price]=self::ITEMS[$code];
            $owned=isset($inv['rows'][$code]);
            if ($op==='buy') {
                if ($price===null || $owned || $inv['balance']<$price) throw new \DomainException('Đã sở hữu hoặc thiếu xu.');
                $db->insert($table,$base+['code'=>$code,'coins'=>-$price]);
                return;
            }
            if (!$owned || !in_array($op,['equip','remove'],true)) throw new \DomainException('Thao tác không hợp lệ.');
            if ($op==='equip') $db->update($table,['equipped'=>null],['player'=>$uid,'equipped'=>$type]);
            $db->update($table,['equipped'=>$op==='equip'?$type:null],['player'=>$uid,'code'=>$code]);
        });
    }
}
