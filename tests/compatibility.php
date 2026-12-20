<?php
require __DIR__.'/../site/mod/gamemate/classes/GameMate/Hub.php';

$cases = [
    ['18:00','21:00','18:30',120,'Mid',['Mid'],'Gold',[50,30,20]],
    ['18:00','21:00','20:45',120,'Mid',['Flex'],'Silver',[6,20,15]],
    ['22:00','02:00','23:30',120,'Flex',['Top'],'Bronze',[50,20,10]],
    ['22:00','02:00','01:00',120,'Mid',['Top'],null,[25,0,0]],
    ['22:00','02:00','02:00',60,'Mid',['Mid'],'Gold',[0,30,20]],
    ['00:00','03:00','23:00',120,'Mid',['Top'],'Unranked',[25,0,0]],
    ['18:00','21:00','17:00',300,'Mid',['Top'],'Gold',[30,0,20]],
    ['10:00','13:59','10:00',240,'Mid',['Mid'],'Gold',[49,30,20]],
];
foreach ($cases as $i=>[$a,$b,$at,$length,$role,$positions,$captain,$expected]) {
    $parts=GameMate\Hub::compatibility($a,$b,$at,$length,$role,$positions,['Bronze','Silver','Gold'],'Gold',$captain);
    if (array_column($parts,1)!==$expected) throw new RuntimeException("Failed case $i");
}
echo count($cases)." cases passed\n";
