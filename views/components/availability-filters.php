<?php
use HorseLane\View\CollectionFilters as Q;
$state=Q::query($input,['date','location','facility','contact']);$state['date']=$date;
$primary=[['name'=>'date','label'=>'Date','type'=>'date','criterion'=>false,'clearable'=>false],['name'=>'location','label'=>'Location','options'=>[''=>'All permitted locations']+$data['locations']]];
$fields=[['name'=>'facility','label'=>'Facility','options'=>[''=>'All facilities']+$facilityOptions]];
if($staff){$fields[]=['name'=>'contact','label'=>'Customer for this booking','options'=>[''=>'Choose a customer']+array_column($data['customers'],'name','id')];}
echo $this->render('components/collection-filters',['id'=>'availability-filter','path'=>$path,'fixed'=>['organisation'=>$org,'view'=>'availability'],'state'=>$state,'defaults'=>['date'=>$date],'primary'=>$primary,'fields'=>$fields,'fieldErrors'=>$fieldErrors]);
if($staff): ?><p><a href="/index.php/account/records?kind=contact&amp;view=new&amp;organisation=<?= (int)$org ?>">Add customer</a></p><?php endif; ?>