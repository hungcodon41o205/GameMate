<?php
namespace GameMate;

final class Direct {
    public static function send(int $peer,string $text,int $reply,?array $copy=null): void {
        $uid=elgg_get_logged_in_user_guid();
        if ($text==='' && Media::attached()) $text='📷 Ảnh';
        if ($text==='' || mb_strlen($text)>2000+($copy===null?0:mb_strlen("↪ Đã chuyển tiếp\n"))) throw new \DomainException('Tin nhắn cần từ 1 đến 2.000 ký tự.');
        $quote='';
        if ($reply) {
            $m=get_entity($reply);
            if (!$m instanceof \ElggMessage || (int)$m->owner_guid!==$uid ||
                !in_array([(int)$m->fromId,(int)$m->toId],[[$uid,$peer],[$peer,$uid]],true)) {
                throw new \DomainException('Không tìm thấy tin trong cuộc trò chuyện này.');
            }
            $quote=mb_substr(get_user($m->fromId)?->getDisplayName().' · '.strip_tags($m->description),0,200);
        }
        Hub::db()->transactional(function() use($uid,$peer,$text,$quote,$copy){
            $inbox=0;
            foreach ([$peer,$uid] as $owner) {
                $m=new \ElggMessage();
                $m->owner_guid=$m->container_guid=$owner;
                $m->fromId=$uid;
                $m->toId=$peer;
                $m->title=elgg_get_excerpt($text,55);
                $m->description=$text;
                $m->readYet=(int)($owner===$uid);
                $m->hiddenFrom=$m->hiddenTo=0;
                if ($quote!=='') $m->gm_quote=$quote;
                if ($inbox) $m->gm_inbox=$inbox;
                if ($reply) {
                    $origin=get_entity($reply);
                    $m->gm_parent=(int)($origin->gm_inbox?:$origin->guid);
                }
                if (!elgg_call(ELGG_IGNORE_ACCESS,fn()=>$m->save())) throw new \DomainException('Không thể lưu tin nhắn.');
                $inbox=$m->guid;
                Media::store('dm',$m->guid,'media',$copy);
                if ($owner===$peer) Live::notify($peer,'dm',$m->guid,$m->guid);
            }
        });
    }

    public static function seen(\ElggMessage $sent): bool {
        if (!$sent->gm_inbox || (int)$sent->fromId!==elgg_get_logged_in_user_guid()) return false;
        return elgg_call(ELGG_IGNORE_ACCESS,function() use($sent){
            $copy=get_entity((int)$sent->gm_inbox);
            return $copy instanceof \ElggMessage && $copy->fromId==$sent->fromId && $copy->owner_guid==$sent->toId && $copy->readYet;
        });
    }
}
