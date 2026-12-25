<?php
use HorseLane\Support\Html as H;
use HorseLane\View\{CollectionFilters as Q,CustomerCollection};
$path='/index.php/account/livery';$fixed=['organisation'=>$orgId,'view'=>'customers'];$raw=$collectionInput??[];$filterErrors=$collectionErrors??[];
try{$collection=CustomerCollection::build($records,$raw);}catch(\HorseLane\Http\FormError $e){$filterErrors[$e->field]=$e->getMessage();$collection=['rows'=>[],'total'=>0,'page'=>1,'has_next'=>false,'state'=>Q::query($raw,CustomerCollection::KEYS),'unfiltered_total'=>count($contacts)];}
$state=$collection['state'];$filters=[['name'=>'account','label'=>'HorseLane account','options'=>[''=>'All accounts','linked'=>'Account linked','unlinked'=>'No current account link']]];
if($sites){$filters[]=['name'=>'location','label'=>'Location','options'=>[''=>'All permitted locations']+$sites];}
echo $this->render('components/collection-filters',['id'=>'customers-filter','path'=>$path,'defaults'=>['sort'=>'name'],'fixed'=>$fixed+['sort'=>$state['sort']??'name'],'state'=>$state,'primary'=>[['name'=>'q','label'=>'Find a customer','type'=>'search','placeholder'=>'Name, horse or email']],'fields'=>$filters,'fieldErrors'=>$filterErrors]);
echo $this->render('components/collection-results',['id'=>'customers','path'=>$path,'state'=>$fixed+$state,'total'=>$collection['total'],'singular'=>'customer','plural'=>'customers','sorts'=>['name'=>'Name A–Z','name-desc'=>'Name Z–A'],'page'=>$collection['page'],'hasNext'=>$collection['has_next']]);
$display=[];
foreach($collection['rows'] as $c){
    $identity=trim($c['name'])!==''?$c['name']:(trim($c['email']??'')!==''?$c['email']:(!empty($c['collection_horses'])?'Customer for '.implode(', ',array_column($c['collection_horses'],'name')):'Customer record'));
    $description=$identity.(!empty($c['collection_horses'])?' — '.implode(', ',array_column($c['collection_horses'],'name')):(!empty($c['email'])?' — '.$c['email']:''));
    $row=['customer'=>'<strong><a class="hl-record-primary" href="'.H::escape($url('customer',(int)$c['id'])).'" aria-label="'.H::escape('Open customer '.$description).'">'.H::escape($identity).'</a></strong>'];
    $email=$c['email']??$c['profile']['email']??'';$phone=$c['profile']['telephone']??'';
    $row['customer'].=$email!==''?'<small>'.H::escape($email).'</small>':'<small>Contact details not shared or not recorded</small>';
    if($phone!==''){$row['customer'].='<small>'.H::escape($phone).'</small>';}
    $horseNames=[];
    foreach($c['collection_horses'] as $h){$horseNames[]='<a href="'.H::escape($url('horse',(int)$h['id'])).'">'.H::escape($h['name']).'</a>';}
    if(!$horseNames){foreach($c['eligible_horses']??[] as $h){$horseNames[]=H::escape($h['name']);}}
    $row['horses']=$horseNames?implode(', ',$horseNames):'<span class="hl-muted">No horses recorded in this view</span>';
    $locationNames=[];foreach($c['collection_locations'] as $locationId){if(isset($sites[$locationId])){$locationNames[]=H::escape($sites[$locationId]);}}
    $row['location']=$locationNames?implode(', ',$locationNames):'<span class="hl-muted">No yard location recorded</span>';
    $row['account']=$this->render('components/status',['status'=>$c['collection_linked']?'linked':(($c['contact_source']??'')==='historical'?'historical':'unlinked')]);
    $display[]=$row;
}
if($display){echo $this->render('components/responsive-records',['caption'=>'Customers','columns'=>[['key'=>'customer','label'=>'Customer','primary'=>true,'size'=>'primary'],['key'=>'horses','label'=>'Horses','size'=>'detail'],['key'=>'location','label'=>'Location'],['key'=>'account','label'=>'HorseLane account','size'=>'compact']],'rows'=>$display]);}
else{$filtered=$collection['unfiltered_total']>0||$filterErrors;$action=$filtered?['label'=>'Reset view','href'=>Q::url($path,$fixed)]:($records['can_link']?['label'=>'Add customer','href'=>$url('customer-new')]:null);echo $this->render('components/collection-empty',['title'=>$filtered?'No matching customers':'No customer records available','message'=>$filtered?'Try a different name, horse or email, or reset the filters.':'Customers without a HorseLane account can be recorded here. Only records within your permissions are shown.','action'=>$action]);}
?>
