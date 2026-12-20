<?php
use GameMate\Arena;
use GameMate\Recruitment;
try {
    $input=fn($k)=>Recruitment::input($k);
    $op=$input('op');
    $entry=(int)get_input('entry');
    $args=['tab'=>'cups'];
    if ($op==='claim') {
        Arena::claim($input('season'),(int)get_input('level'));
        $args=['tab'=>'pass'];
    } elseif ($op==='publish'||$op==='clip') {
        $clip=$op==='clip';
        $starts=0;
        if (!$clip) {
            $raw=$input('starts');
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Asia/Ho_Chi_Minh'));
            if (!$date || $date->format('Y-m-d\TH:i')!==$raw) throw new DomainException('Ngày giờ không hợp lệ.');
            $starts=$date->getTimestamp();
        }
        $entry=Arena::publish($input('game'),$input('body'),$clip,(int)get_input('slots'),$starts,$input('rules'));
        $args=$clip?['tab'=>'clips','game'=>$input('game')]:['tab'=>'cups','cup'=>$entry];
    } elseif ($op==='remove') {
        Arena::removeClip($entry);
        $args=['tab'=>'clips'];
    } elseif ($op==='vote'||$op==='undo') {
        Arena::vote($entry,$op==='vote');
        $args=['tab'=>'clips','game'=>$input('game'),'sort'=>$input('sort'),'offset'=>max(0,(int)get_input('offset'))];
    } else {
        $v=['name'=>$input('name'),'roster'=>$input('roster')];
        foreach (['round','match','left','right'] as $k) $v[$k]=ctype_digit($input($k))?(int)$input($k):-1;
        Arena::change($entry,$op,$v);
        $args['cup']=$entry;
    }
    return elgg_ok_response('',$op==='claim'?'Đã nhận thưởng mùa giải':'',elgg_generate_url('gamemate:arena',$args).($args['tab']==='clips'?'#clip-'.$entry:''));
} catch (Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
    return elgg_error_response('Tên đội đã được đăng ký.');
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
