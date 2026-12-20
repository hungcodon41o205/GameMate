<?php
namespace GameMate;

final class Threads {
    public static function roots($qb,$alias) {
        $table=_elgg_services()->db->prefix.'entity_relationships';
        return $qb->compare("(SELECT COUNT(*) FROM $table r WHERE r.guid_one=$alias.guid AND r.relationship='parent')",'=',0,ELGG_VALUE_INTEGER);
    }

    public static function river(\Elgg\Event $event) {
        $item=$event->getParam('vars')['item']??null;
        $wire=$item?->getObjectEntity();
        if (!$wire instanceof \ElggWire) return;
        if ($wire->reply && $wire->getParent()) return '';
        return $event->getValue().elgg_view('gamemate/reply',['entity'=>$wire]);
    }

    public static function listing(\Elgg\Event $event) {
        $vars=$event->getValue();
        if (trim(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/')==='thewire/all') {
            $vars['options']['wheres'][]=[self::class,'roots'];
        }
        return $vars;
    }
}
