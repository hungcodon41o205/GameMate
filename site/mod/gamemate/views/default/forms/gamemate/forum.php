<?php
foreach ($vars['params'] as $key=>$value) {
    echo elgg_view('input/hidden',['name'=>$key,'value'=>$value]);
}
echo $vars['controls'];
