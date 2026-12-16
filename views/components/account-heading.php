<?php
use HorseLane\Support\Html as H;
$heading=$titles[$page];
if($page==='organisation'&&isset($data['tenant']['organisation'])){$heading='Organisation setup — '.$data['tenant']['organisation']['name'];}
if($page==='horses'){
    $heading=match($screen){'new'=>'Add horse','edit'=>'Edit horse','locations'=>'My locations','location-new'=>'Add location','placement'=>'Manage placement','placement-end'=>'End personal placement','sharing'=>'Ownership & loans','share-new'=>'Add arrangement','arrangement'=>'Sharing arrangement','arrangement-end'=>'End shared access','shared'=>'Shared with me','invitations'=>'Horse invitations',default=>'My horses'};
    if(in_array($screen,['detail','edit','placement','placement-end','sharing','share-new'],true)){foreach([...($data['horses']['horses']??[]),...($data['horses']['shared']??[])] as $record){if((int)$record['id']===$entity){$heading=$screen==='detail'?$record['name']:$heading.' — '.$record['name'];break;}}}
}
if($page==='livery'){
    $heading=match($screen){'horses'=>'Horse records','horse-new'=>'Add horse','horse-edit'=>'Edit horse','horse'=>'Horse record','packages'=>'Livery packages','package'=>'Livery package','package-new'=>'Add package','package-edit'=>'New package version','admissions'=>'Admissions & history','admit'=>'Confirm admission','residency'=>'Residency period','transfer'=>'Transfer / amend terms','depart'=>'Confirm departure','customers'=>'Customers','customer'=>'Customer record','customer-new'=>'Add customer','customer-edit'=>'Edit customer','customer-invite'=>'Invite customer account','associations'=>'Horse associations','association'=>'Horse association','association-new'=>'Add association invitation','association-confirm'=>'Confirm association','location-new'=>'Add location',default=>'Organisation overview'};
    $collection=match($screen){'horse','horse-edit','admit'=>'horses','package','package-edit'=>'packages','customer','customer-edit','customer-invite'=>'contacts','residency','transfer','depart'=>'residencies','association','association-confirm'=>'links',default=>null};
    if($collection!==null){foreach($data['livery'][$collection]??[] as $record){if((int)$record['id']===$entity){$name=$record['name']??$record['horse_name'];$heading=in_array($screen,['horse','package','customer'],true)?$name:$heading.' — '.$name;break;}}}
}
?>
<h1 class="mb-4"><?= H::escape($heading) ?></h1>
