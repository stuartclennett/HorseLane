<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Organiser-only read view; never fabricates a running order from registration order. */
final class ShowWorkspace
{
    public static function build(array $detail,array $input):array
    {
        if(empty($detail['can_manage'])||($detail['event']['kind']??'')!=='competition'){throw new \DomainException('Show workspace unavailable.');}
        $items=$detail['items'];usort($items,static fn($a,$b)=>[$a['starts_at'],$a['area']??'',$a['id']]<=>[$b['starts_at'],$b['area']??'',$b['id']]);
        $selected=empty($input['class'])?($items[0]['id']??null):filter_var($input['class'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($selected!==null&&!in_array((int)$selected,array_map('intval',array_column($items,'id')),true)){throw new \DomainException('This class is not part of this show.');}
        $query=is_string($input['q']??null)?trim(mb_substr($input['q'],0,120)):'';$running=($input['entry_view']??'entries')==='running';$entries=array_values(array_filter($detail['entries'],static fn($x)=>(int)$x['item_id']===(int)$selected&&(!$running||(($x['status']??'')==='confirmed'&&($x['start_at']!==null||$x['position']!==null)))&&($query===''||mb_stripos($x['rider_name'].' '.$x['horse_name'].' '.($x['registered_name']??'').' '.($x['booker_name']??''),$query)!==false)));
        usort($entries,static fn($a,$b)=>[$a['start_at']??'9999',$a['position']??PHP_INT_MAX,$a['id']]<=>[$b['start_at']??'9999',$b['position']??PHP_INT_MAX,$b['id']]);
        $total=count($entries);$page=max(1,(int)($input['page']??1));if(($page-1)*50>=$total){$page=1;}$entries=array_slice($entries,($page-1)*50,50);$class=null;foreach($items as $i){if((int)$i['id']===(int)$selected){$class=$i;}}
        return compact('items','selected','query','running','entries','total','page','class');
    }
}