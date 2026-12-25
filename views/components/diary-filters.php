<?php
use HorseLane\View\CollectionFilters as Q;use HorseLane\Diary\DiaryService as D;
if($graphMode??false){
 $state=Q::query($input,['graph_horse','period','graph_from','graph_to']);if($graphHorse!==null){$state['graph_horse']=(string)$graphHorse;}
 $primary=[['name'=>'graph_horse','label'=>'Graph horse','options'=>[''=>'Choose one horse']+array_column($horses,'name','id'),'criterion'=>false,'clearable'=>false]];
 $fields=[['name'=>'period','label'=>'Graph period','default'=>'all','options'=>['all'=>'All time','7'=>'Last 7 days','30'=>'Last 30 days','3m'=>'Last 3 months','12m'=>'Last 12 months','custom'=>'Custom dates']],['name'=>'graph_from','label'=>'Graph from','type'=>'date'],['name'=>'graph_to','label'=>'Graph to','type'=>'date']];
 echo $this->render('components/collection-filters',['id'=>'diary-graph-filter','filterLabel'=>'Graph filters','path'=>'/index.php/account/diary','fixed'=>$filter,'state'=>$state,'primary'=>$primary,'fields'=>$fields,'defaults'=>['period'=>'all'],'fieldErrors'=>$fieldErrors]);
}else{
 $state=Q::query($filter,['horse','activity','from','to','order']);$state['horse']=$state['horse']??'all';
 echo $this->render('components/collection-filters',['id'=>'diary-filter','filterLabel'=>'Diary filters','path'=>'/index.php/account/diary','state'=>$state,'defaults'=>['horse'=>'all','order'=>'newest'],'primary'=>[['name'=>'horse','label'=>'Horse','options'=>['all'=>'All horses']+array_column($horses,'name','id'),'default'=>'all']],'fields'=>[['name'=>'activity','label'=>'Activity','options'=>[''=>'All activities']+array_combine(D::ACTIVITIES,D::ACTIVITIES)],['name'=>'from','label'=>'From date','type'=>'date'],['name'=>'to','label'=>'To date','type'=>'date'],['name'=>'order','label'=>'Reading order','default'=>'newest','criterion'=>false,'clearable'=>false,'options'=>['newest'=>'Newest first','oldest'=>'Oldest first']]],'fieldErrors'=>$fieldErrors]);
}
