<?php
use GameMate\Activity;
use GameMate\Recruitment;
try {
    $op=Recruitment::input('op');
    if ($op==='event' || $op==='poll') {
        $game=Recruitment::input('game');
        $raw=Recruitment::input('when');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Asia/Ho_Chi_Minh'));
        if (!$date || $date->format('Y-m-d\TH:i')!==$raw) throw new DomainException('Ngày giờ không hợp lệ.');
        $choices=[];
        for ($i=1;$i<=5;$i++) $choices[]=Recruitment::input('option'.$i);
        $entry=Activity::create($game,$op,Recruitment::input('body'),$date->getTimestamp(),$choices,(int)get_input('capacity'));
    } else {
        $entry=(int)get_input('entry');
        $value=Recruitment::input('selection');
        $game=Activity::change($entry,$op,ctype_digit($value)?(int)$value:-1);
    }
    return elgg_ok_response('','',GameMate\Social::url($game,['thread'=>$entry,'focus'=>1]).'#thread-'.$entry);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
