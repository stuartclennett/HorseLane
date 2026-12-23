<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Operates only on an existing permission-filtered livery projection. */
final class CustomerCollection
{
    public const KEYS=['q','account','location','sort','page'];
    public static function build(array $records,array $input):array
    {
        CollectionFilters::validate($input,self::KEYS);$state=CollectionFilters::query($input,self::KEYS);$rows=[];
        foreach($records['contacts']??[] as $contact){
            $horses=[];$locations=[];
            foreach($records['horses']??[] as $horse){if((int)$horse['contact_id']!==(int)$contact['id']){continue;}$horses[]=$horse;$locations[(int)$horse['location_id']]=true;}
            $linked=($contact['contact_source']??'')==='live'||(!empty($contact['active_link_id'])&&($contact['contact_source']??'')!=='historical');
            if(!empty($state['account'])&&($state['account']==='linked')!==$linked){continue;}
            if(!empty($state['location'])&&!isset($locations[(int)$state['location']])){continue;}
            $names=[...array_column($horses,'name'),...array_column($horses,'registered_name'),...array_column($contact['eligible_horses']??[],'name'),...array_column($contact['eligible_horses']??[],'registered_name')];
            if(!empty($state['q'])&&mb_stripos($contact['name'].' '.($contact['email']??'').' '.implode(' ',$names),$state['q'])===false){continue;}
            $contact['collection_horses']=$horses;$contact['collection_locations']=array_keys($locations);$contact['collection_linked']=$linked;$rows[]=$contact;
        }
        usort($rows,static function($a,$b)use($state){$names=strnatcasecmp($a['name'],$b['name']);return ($names!==0?$names:((int)$a['id']<=>(int)$b['id']))*(($state['sort']??'name')==='name-desc'?-1:1);});
        $total=count($rows);$page=max(1,(int)($state['page']??1));if(($page-1)*30>=$total){$page=1;}
        return ['rows'=>array_slice($rows,($page-1)*30,30),'total'=>$total,'page'=>$page,'has_next'=>$page*30<$total,'state'=>$state,'unfiltered_total'=>count($records['contacts']??[])];
    }
}
