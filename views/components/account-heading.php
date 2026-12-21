<?php
use HorseLane\Support\Html as H;
$heading=$titles[$page];
if($page==='organisation'&&isset($data['tenant']['organisation'])){$heading='Organisation setup — '.$data['tenant']['organisation']['name'];}
if($page==='horses'){
    $heading=match($screen){'new'=>'Add horse','edit'=>'Edit horse','locations'=>'My locations','location-new'=>'Add location','placement'=>'Change location','placement-end'=>'End stay','sharing'=>'Sharing and loans','share-new'=>'Add co-owner / loan','arrangement'=>'Sharing or loan','arrangement-end'=>'End shared access','shared'=>'Shared with me','invitations'=>'Horse invitations',default=>'My horses'};
    if(in_array($screen,['detail','edit','placement','placement-end','sharing','share-new'],true)){foreach([...($data['horses']['horses']??[]),...($data['horses']['shared']??[])] as $record){if((int)$record['id']===$entity){$heading=$screen==='detail'?$record['name']:$heading.' — '.$record['name'];break;}}}
}
if($page==='livery'){
    $heading=match($screen){'horses'=>'Horse records','horse-new'=>'Add horse','horse-edit'=>'Edit horse','horse'=>'Horse record','packages'=>'Livery packages','package'=>'Livery package','package-new'=>'Add package','package-edit'=>'New package version','admissions'=>'Arrivals & history','admit'=>'Record arrival','residency'=>'Livery stay','transfer'=>'Move / change livery','depart'=>'Confirm departure','customers'=>'Customers','customer'=>'Customer record','customer-new'=>'Add customer','customer-edit'=>'Edit customer','customer-invite'=>'Invite customer account','associations'=>'Owner connections','association'=>'Owner connection','association-new'=>'Invite horse owner','association-confirm'=>'Confirm owner connection','location-new'=>'Add location',default=>'Organisation overview'};
    $collection=match($screen){'horse','horse-edit','admit'=>'horses','package','package-edit'=>'packages','customer','customer-edit','customer-invite'=>'contacts','residency','transfer','depart'=>'residencies','association','association-confirm'=>'links',default=>null};
    if($collection!==null){foreach($data['livery'][$collection]??[] as $record){if((int)$record['id']===$entity){$name=$record['name']??$record['horse_name'];$heading=in_array($screen,['horse','package','customer'],true)?$name:$heading.' — '.$name;break;}}}
}
?>
<div class="d-flex flex-wrap align-items-center gap-3 mb-4"><h1 class="mb-0"><?= H::escape($heading) ?></h1><?php if($page==='dashboard'&&!empty($organisationShell['switch'])): ?><a class="btn btn-outline-primary" href="/index.php/account/organisations">Switch Organisation</a><?php endif; ?></div>
