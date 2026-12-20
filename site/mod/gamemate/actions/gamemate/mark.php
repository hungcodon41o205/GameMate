<?php
use GameMate\WallMarks;
try {
    $id=(int)get_input('entry');
    $entry=WallMarks::change($id,GameMate\Recruitment::input('kind'),get_input('set')==='yes');
    return elgg_ok_response(['html'=>elgg_view('gamemate/marks',['refresh'=>true,'entry'=>$entry,'marks'=>WallMarks::read([$id])[$id]??[]])]);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
