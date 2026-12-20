<?php
use GameMate\Recruitment as R;
try {
    $scope=R::input('scope');
    $id=(int)get_input('mid');
    $data=GameMate\ChatMarks::set($scope,$id,R::input('emoji'),R::input('set')==='yes');
    $writable=GameMate\Forum::context($scope,0,'all',$id)['write'];
    return elgg_ok_response(['html'=>elgg_view('gamemate/chatmarks',compact('scope','id','data','writable'))]);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
