<?php
use HorseLane\Support\{Html as H,Format as F};
use HorseLane\View\CollectionFilters as Q;
$keys=['q','from','to','location','facility','customer','status','access','sort','page'];$state=Q::query($input,$keys);$state['sort']=$state['sort']??'earliest';$fixed=['organisation'=>$org];$collectionPath=$path;$reset=Q::url($path,$fixed);
$fields=[['name'=>'status','label'=>'Status','options'=>[''=>'All statuses','pending'=>'Awaiting approval','confirmed'=>'Confirmed','cancelled'=>'Cancelled','expired'=>'Expired','declined'=>'Declined']],['name'=>'from','label'=>'From date','type'=>'date'],['name'=>'to','label'=>'To date','type'=>'date']];
if($data['locations']){$fields[]=['name'=>'location','label'=>'Location','options'=>[''=>'All permitted locations']+$data['locations']];}
$facilities=[];foreach($data['facilities'] as $f){$facilities[$f['id']]=$f['location_name'].' — '.$f['name'];}if($facilities){$fields[]=['name'=>'facility','label'=>'Facility','options'=>[''=>'All facilities']+$facilities];}
if($staff&&!empty($data['customers'])){$fields[]=['name'=>'customer','label'=>'Customer','options'=>[''=>'All customers']+array_column($data['customers'],'name','id')];}
$fields[]=['name'=>'access','label'=>'Access','options'=>[''=>'All access','public'=>'Public','internal'=>'Organisation only','mixed'=>'Mixed access']];
echo $this->render('components/collection-filters',['id'=>'bookings-filter','path'=>$path,'defaults'=>['sort'=>'earliest'],'fixed'=>$fixed+['sort'=>$state['sort']],'state'=>$state,'primary'=>[['name'=>'q','label'=>'Find a booking','type'=>'search','placeholder'=>'Customer or facility']],'fields'=>$fields,'fieldErrors'=>$fieldErrors,'quick'=>$staff?['label'=>'Awaiting approval','values'=>['status'=>'pending']]:null]);
$rows=$data['bookings'];$display=[];$total=$data['booking_total']??count($rows);
echo $this->render('components/collection-results',['id'=>'bookings','path'=>$path,'state'=>$fixed+$state,'total'=>$total,'singular'=>'booking','plural'=>'bookings','sorts'=>['earliest'=>'Earliest first','latest'=>'Latest first','approval'=>'Approvals first'],'page'=>$data['booking_page']??1,'hasNext'=>$data['booking_has_next']??false]);
foreach($rows as $b){$s=$b['snapshot'];$link=$url(['organisation'=>$b['organisation_id'],'view'=>'detail','id'=>$b['id'],'return'=>http_build_query($state,'','&',PHP_QUERY_RFC3986)]);$from=(new DateTimeImmutable($b['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($b['timezone']));$to=(new DateTimeImmutable($b['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($b['timezone']));
    $record=['facility'=>'<strong>'.H::escape($s['facility']['name']).'</strong><small>'.H::escape($s['facility']['location_name']).'</small>',
        'customer'=>H::escape($s['name']),
        'when'=>'<strong>'.H::escape(F::date($from->format('Y-m-d'))).'</strong><small>'.H::escape($from->format('H:i').'–'.($to->format('Y-m-d')!==$from->format('Y-m-d')?F::date($to->format('Y-m-d')).' ':'').$to->format('H:i')).'</small>',
        'price'=>F::gbp((int)$b['total_pence']),
        'status'=>$this->render('components/status',['status'=>$b['status']])];
    $action=$staff&&$b['status']==='pending'&&$b['expires_at']>gmdate('Y-m-d H:i:s')?'Review':'View';$record['action']='<a class="'.($action==='Review'?'btn btn-primary':'').'" href="'.H::escape($link).'" aria-label="'.H::escape($action.' booking for '.$s['name'].' at '.$s['facility']['name']).'">'.$action.'</a>';$display[]=$record;
}
if($display){echo $this->render('components/responsive-records',['caption'=>'Bookings','columns'=>[['key'=>'facility','label'=>'Facility'],['key'=>'customer','label'=>$staff?'Customer':'Booked by'],['key'=>'when','label'=>'When'],['key'=>'price','label'=>'Price'],['key'=>'status','label'=>'Status'],['key'=>'action','label'=>'Action']],'rows'=>$display]);}
else{$filtered=count(array_diff_key($state,['sort'=>1,'page'=>1]))>0||$error!==null;echo $this->render('components/collection-empty',['title'=>$filtered?'No matching bookings':'No bookings yet','message'=>$filtered?'Try a different search or reset the filters.':'Bookings you are allowed to view will appear here.','action'=>$filtered?['label'=>'Reset view','href'=>$reset]:($org?['label'=>'Book a facility','href'=>$url(['view'=>'availability'])]:null)]);}
?>