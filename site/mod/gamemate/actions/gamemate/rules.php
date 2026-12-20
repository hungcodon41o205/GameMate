<?php
use GameMate\Rules;
use GameMate\Recruitment as R;
try {
    $game=R::input('game');
    $op=R::input('op');
    $values=[];
    foreach(['rules','ranked_access','casual_access','ranked_rank','casual_rank','casual_mic','ranked_mic','agree'] as $field) $values[$field]=R::input($field);
    Rules::update($game,(int)get_input('revision'),$op,$values);
    return elgg_ok_response('',$op==='accept'?'Đã xác nhận nội quy':'Đã cập nhật quy tắc',Rules::url($game));
} catch (DomainException|InvalidArgumentException $ex) {
    return elgg_error_response($ex->getMessage());
}
