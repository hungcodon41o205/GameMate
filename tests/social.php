<?php
require __DIR__.'/../site/mod/gamemate/classes/GameMate/Hub.php';
use GameMate\Hub;
$tz=new DateTimeZone('Asia/Ho_Chi_Minh');
$base=['recipient'=>1,'actor'=>2,'kind'=>'wall_react','context_id'=>77,'created_at'=>1700000000];
$rows=[];
foreach ([[],['actor'=>3],['kind'=>'dm'],['kind'=>'dm','context_id'=>90],['kind'=>'dm','actor'=>4],['context_id'=>99],['recipient'=>5],['created_at'=>1700086400],['kind'=>'buddy'],['kind'=>'buddy']] as $i=>$row) {
    $rows[]=$row+['id'=>$i,'post_guid'=>$i]+$base;
}
if (array_map('count',Hub::bundles($rows,$tz))!==[2,2,1,1,1,1,1,1]) throw new RuntimeException('groups');
foreach ([[0,0,0,false],[2,2,5,false],[3,3,4,true],[5,4,4,true],[5,4,3.9,false],[6,4,4.5,false]] as [$n,$good,$avg,$trusted]) {
    if ((Hub::standing($n,$good,$avg)['label']==='Đồng đội uy tín')!==$trusted) throw new RuntimeException('standing');
}
echo "Grouping and reputation OK\n";
