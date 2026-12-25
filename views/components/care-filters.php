<?php
use HorseLane\View\CollectionFilters as Q;
$state=Q::query($input,['horse','location','category','q','provider','customer','arranger','status','from','to']);$state['horse']=$horse===null?'all':(string)$horse;
$primary=[];$fields=[];
if($section!=='rota'){$primary[]=['name'=>'horse','label'=>'Horse','options'=>['all'=>'All horses']+$horseOptions,'default'=>'all'];}
if($org){$primary[]=['name'=>'location','label'=>'Location','options'=>[''=>'All permitted locations']+array_column($data['locations']??[],'name','id')];}
$primary[]=['name'=>'q','label'=>'Search','type'=>'search'];
if(!in_array($section,['rota','cases'],true)){$fields[]=['name'=>'category','label'=>'Category','options'=>[''=>'All categories']+$filterCategories];$providers=[];foreach(array_merge($data['records']??[],$data['documents']??[],$data['appointments']??[]) as $r){if(!empty($r['provider_id'])){$providers[$r['provider_id']]=$r['provider_snapshot']['name']??'Service provider';}}$fields[]=['name'=>'provider','label'=>'Provider','options'=>[''=>'All providers']+$providers];if($org){$customers=[];foreach($data['horses']??[] as $h){$customers[$h['contact_id']]=$h['customer_name'];}$fields[]=['name'=>'customer','label'=>'Customer','options'=>[''=>'All permitted customers']+$customers];}$fields[]=['name'=>'arranger','label'=>'Arranged by','options'=>[''=>'Any responsibility','owner'=>'Owner','yard'=>'Yard','other'=>'Other']];}
$fields[]=['name'=>'status','label'=>'Status','options'=>$filterStatuses];$fields[]=['name'=>'from','label'=>'From date','type'=>'date'];$fields[]=['name'=>'to','label'=>'To date','type'=>'date'];
echo $this->render('components/collection-filters',['id'=>'care-filter','path'=>'/index.php/account/care','fixed'=>['section'=>$section,'organisation'=>$org],'state'=>$state,'defaults'=>['horse'=>'all'],'primary'=>$primary,'fields'=>$fields,'fieldErrors'=>$fieldErrors]);
