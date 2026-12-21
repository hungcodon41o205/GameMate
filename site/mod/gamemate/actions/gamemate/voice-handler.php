<?php
// Included only by the authenticated Elgg live action, after CSRF verification.
if (!isset($uid,$db) || !$uid) exit;
$table=\GameMate\Hub::table('voice');
$op=get_input('voice');
$id=(string)get_input('call');
$now=time();
$closed=['state'=>'closed'];
$start=$op==='start';
$sdp=(string)get_input('sdp','',false);
if (in_array($op,['start','answer'],true) && (strlen($sdp)>24000 ||
    !str_starts_with($sdp,'v=0') || preg_match_all('/^m=/m',$sdp)!==1 || !str_contains($sdp,'m=audio '))) {
    return ['state'=>'invalid'];
}
if ($sdp!=='') $sdp=rtrim($sdp)."\r\n";
return $db->transactional(function() use ($db,$op,$uid,$peer,$table,$id,$now,$start,$sdp,$closed) {
    if ($start) {
        if (!$peer || $peer===$uid) return $closed;
        // Serialize concurrent offers for either player, including crossed calls.
        $entities=_elgg_services()->db->prefix.'entities';
        $db->fetchFirstColumn("SELECT guid FROM $entities WHERE guid IN (?,?) ORDER BY guid FOR UPDATE",[$uid,$peer]);
        $db->executeStatement("DELETE FROM $table WHERE expires<=?",[$now]);
    } else {
        $row=$db->fetchAssociative("SELECT * FROM $table WHERE id=? AND (caller=? OR callee=?) FOR UPDATE",[$id,$uid,$uid]);
        if (!$row) return $closed;
        $incoming=(int)$row['callee']===$uid;
        $peer=(int)$row[$incoming?'caller':'callee'];
        if ($op==='end' || $row['expires']<=$now) {
            $db->delete($table,['id'=>$id]);
            return $closed;
        }
    }
    $other=get_entity($peer);
    if (!$other instanceof \ElggUser || $other->isBanned() || \GameMate\Friends::status(elgg_get_logged_in_user_entity(),$other)!=='friends') {
        if (!$start) $db->delete($table,['id'=>$id]);
        return ['state'=>'forbidden'];
    }
    $person=['name'=>$other->getDisplayName(),'avatar'=>$other->getIconURL('medium')];
    if ($start) {
        if ($db->fetchOne("SELECT 1 FROM $table WHERE caller IN (?,?) OR callee IN (?,?) LIMIT 1 FOR UPDATE",[$uid,$peer,$uid,$peer])) return ['state'=>'busy'];
        $id=bin2hex(random_bytes(16));
        $db->insert($table,['id'=>$id,'caller'=>$uid,'callee'=>$peer,'offer'=>$sdp,'expires'=>$now+40]);
        return $person+['id'=>$id,'state'=>'ring'];
    }
    if ($op==='answer') {
        if (!$incoming || $row['answer']!==null) return ['state'=>'taken'];
        $row['answer']=$sdp;
        $db->update($table,['answer'=>$sdp,'offer'=>'','expires'=>$now+30],['id'=>$id]);
    } elseif ($op!=='poll') return $closed;
    if ($row['answer']!==null) {
        if (!$incoming && get_input('linked') && $row['answer']!=='') $db->update($table,['answer'=>''],['id'=>$id]);
        $side=$incoming?'seen_b':'seen_a';
        if ($row[$incoming?'seen_a':'seen_b']<$now-25 && $row['expires']<$now+6) {
            $db->delete($table,['id'=>$id]);return $closed;
        }
        $db->update($table,[$side=>$now],['id'=>$id]);
        if ($row[$incoming?'seen_a':'seen_b']>$now-17) $db->update($table,['expires'=>$now+30],['id'=>$id]);
        return ['state'=>'active','answer'=>!$incoming && !get_input('linked')?$row['answer']:null];
    }
    return $person+['state'=>'ring','offer'=>$incoming&&!get_input('received')?$row['offer']:null];
});
