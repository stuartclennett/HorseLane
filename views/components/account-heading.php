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
if($page==='livery'&&in_array($screen,['horses','horse'],true)){
    $org=$data['tenant']['organisation'];$orgId=(int)$org['id'];$sites=array_column($data['livery']['locations'],'name','id');$record=null;
    foreach($data['livery']['horses'] as $h){if((int)$h['id']===$entity){$record=$h;break;}}
    $base='/index.php/account/livery?organisation='.$orgId;$isDetail=$screen==='horse';
    if(!$isDetail||$record){$actions=[];$action=$isDetail?'Edit horse':($sites?'Add horse':null);if($action){$actions[]=['label'=>$action,'href'=>$base.'&view='.($isDetail?'horse-edit&id='.$entity:'horse-new').($siteFilter!==null?'&location='.$siteFilter:'')];}
        echo $this->render('components/scenic-heading',['title'=>$isDetail?$record['name']:'Horses','scene'=>$isDetail?'horse-profile':'my-horses','eyebrow'=>$org['name'],'summary'=>$isDetail?($sites[$record['location_id']]??''):($siteFilter!==null?($sites[$siteFilter]??''):'All authorised locations'),'actions'=>$actions,'recordAction'=>$action,'portrait'=>$isDetail?['name'=>$record['name'],'src'=>!empty($record['media_id'])?'/index.php/account/records?kind=yard-horse&view=media&size=detail&organisation='.$orgId.'&location='.$record['location_id'].'&id='.$entity:null]:null]);return;
    }
}
if($page==='livery'&&$screen==='customers'){
    $orgId=(int)($data['tenant']['organisation']['id']??0);$actions=!empty($data['livery']['can_link'])?[['label'=>'Add customer','short'=>'Add','href'=>'/index.php/account/livery?organisation='.$orgId.'&view=customer-new']]:[];
    echo $this->render('components/collection-banner',['title'=>'Customers','scene'=>'my-horses','eyebrow'=>$data['tenant']['organisation']['name']??'Organisation','actions'=>$actions]);return;
}
if($page==='dashboard'&&isset($organisationShell['organisation'])){
    $actions=!empty($organisationShell['switch'])?[['label'=>'Switch Organisation','short'=>'Switch','href'=>'/index.php/account/organisations']]:[];
    $types=$organisationShell['types'];$scene=in_array('livery',$types,true)?'health-care':(in_array('club',$types,true)?'events-results':'bookings');$site=$data['business_dashboard']['site']??null;$knownLocations=$data['business_dashboard']['locations']??[];$siteLabel=count($knownLocations)===1?$knownLocations[0]['name']:(in_array('club',$types,true)?'Club overview':'');foreach($data['business_dashboard']['locations']??[] as $l){if((int)$l['id']===$site){$siteLabel=$l['name'];}}
    echo '<div class="hl-business-heading">'.$this->render('components/scenic-heading',['title'=>$heading,'scene'=>$scene,'eyebrow'=>\HorseLane\View\Experience::now()->setTimezone(new DateTimeZone($organisationShell['organisation']['timezone']))->format('l, j F Y'),'summary'=>$siteLabel,'titleActions'=>$actions]).'</div>';return;
}
if(($surface??null)==='my'&&($page==='home'||$page==='settings'||($page==='horses'&&in_array($screen,['list','detail'],true)))){
    $overview=$data['personal_overview']??[];$horses=$overview['horses']??[...($data['horses']['horses']??[]),...($data['horses']['shared']??[])];$count=count($horses);$scene=$page==='home'?'home':($page==='settings'?'account':'my-horses');$portrait=null;$actions=[];$summary='';$deep=$page==='home';$profileCanEdit=false;
    if($page==='home'){$heading=\HorseLane\View\Experience::greeting($actor['display_name']??'',$count,$count===1?$horses[0]['name']:null);$summary=$count.' '.($count===1?'horse':'horses').' · '.($overview['week_count']??0).' items in the next seven days';}
    elseif($page==='settings'){$summary='Your profile, sign-in and account preferences.';}
    elseif($screen==='list'){$summary=$count.' '.($count===1?'horse':'horses').' · At home, at a yard or shared with you';$actions=[['label'=>'Add horse','href'=>'/index.php/account/horses?view=new']];}
    else{foreach($horses as $h){if((int)$h['id']!==$entity){continue;}$scene='horse-profile';$deep=true;$owned=in_array($entity,array_map('intval',array_column($data['horses']['horses']??[],'id')),true);$profileCanEdit=$owned||($h['editable']??false);$facts=array_filter([$h['registered_name']??'',($h['breed']??'')?:null,($h['sex']??'unknown')!=='unknown'?ucfirst($h['sex']):null,!empty($h['birth_year'])?max(0,(int)date('Y')-(int)$h['birth_year']).' years':null]);if($owned){foreach([...($h['stays']??[]),...($h['yard_history']??[])] as $stay){if($stay['ends_at']===null){$facts[]=$stay['name']??(($stay['location']??'').' · '.($stay['organisation']??''));}}}$summary=implode(' · ',$facts);$portrait=['name'=>$h['name'],'src'=>$owned&&!empty($h['media_id'])?\HorseLane\View\Experience::photo($entity,'detail'):null,'edit'=>$owned?'/index.php/account/records?kind=horse&view=edit&id='.$entity:null];if($owned||($h['care_record']??false)){$actions[]=['label'=>'Add diary entry','href'=>'/index.php/account/diary?view=new&horse='.$entity];}if($owned||($h['care_read']??false)){$actions[]=['label'=>'Health & care','href'=>'/index.php/account/care?horse='.$entity];}break;}}
    $recordAction=null;
    if($page==='horses'&&$screen==='list'){$heading='Horses';$recordAction='Add horse';}
    if($page==='horses'&&$screen==='detail'&&$profileCanEdit){$recordAction='Edit horse';array_unshift($actions,['label'=>'Edit horse','href'=>'/index.php/account/horses?view=edit&id='.$entity]);}
    echo $this->render('components/scenic-heading',['title'=>$heading,'scene'=>$scene,'deep'=>$deep,'summary'=>$summary,'actions'=>$actions,'portrait'=>$portrait,'recordAction'=>$recordAction,'eyebrow'=>$page==='home'?\HorseLane\View\Experience::now()->format('l, j F Y'):($screen==='detail'?'Horse profile':'My Horse')]);return;
}
?>
<div class="d-flex flex-wrap align-items-center gap-3 mb-4"><h1 class="mb-0"><?= H::escape($heading) ?></h1><?php if($page==='dashboard'&&!empty($organisationShell['switch'])): ?><a class="btn btn-outline-primary" href="/index.php/account/organisations">Switch Organisation</a><?php endif; ?></div>
