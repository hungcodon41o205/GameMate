<?php
use GameMate\Rewards;
use GameMate\Recruitment;
try {
    $op=Recruitment::input('op');
    $tab=Recruitment::input('tab');
    Rewards::change($op,$tab,Recruitment::input('code'),Recruitment::input('bio'));
    $messages=['claim'=>'Đã cộng xu và EXP','buy'=>'Đã thêm vào tủ đồ','equip'=>'Đã trang bị','remove'=>'Đã tháo','bio'=>'Đã lưu giới thiệu'];
    return elgg_ok_response('',$messages[$op],elgg_generate_url('gamemate:rewards',['tab'=>$tab]));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
