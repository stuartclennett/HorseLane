<?php
declare(strict_types=1);
namespace HorseLane\View;

use DateTimeImmutable;
use DateTimeZone;
use HorseLane\Care\{Calendar,CareFields};

/** Calendar read model over already-authorised source projections, never a second diary. */
final class CalendarAgenda
{
    public const KEYS=['horse','location','category','provider','customer','arranger','status','q','from','to','date','calendar_view','day','sort'];
    public static function build(array $data,array $input,?string $today=null):array
    {
        $today??=CareFields::today();
        try{$date=CareFields::date($input['date']??$today);}catch(\Throwable){$date=$today;}
        $view=in_array($input['calendar_view']??'', ['month','week','agenda'],true)?$input['calendar_view']:'month';$anchor=new DateTimeImmutable($date);
        $start=$view==='month'?$anchor->modify('first day of this month')->modify('monday this week'):($view==='week'?$anchor->modify('monday this week'):$anchor);
        $end=$start->modify($view==='month'?'+41 days':($view==='week'?'+6 days':'+365 days'));
        $selected=is_string($input['day']??null)&&$input['day']>=$start->format('Y-m-d')&&$input['day']<=$end->format('Y-m-d')?$input['day']:null;
        $events=[];$overdue=[];$groups=[];$counts=[];
        foreach(Calendar::entries($data) as $event){
            $source=$event['source']??[];$last=$event['end_date']??$event['date'];
            if(!empty($source['ends_at'])){$localEnd=(new DateTimeImmutable($source['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($source['timezone']));if($localEnd->format('H:i:s')==='00:00:00'&&($source['starts_at']??'')<$source['ends_at']){$last=$localEnd->modify('-1 second')->format('Y-m-d');}}
            $event['end_date']=$last;$event['horse']=$source['horse_name']??'';$event['provider']=$source['provider_snapshot']['name']??'';
            $event['display_status']=match($event['kind']){'due'=>$event['date']<$today?'overdue':'due','booking'=>$source['status'], 'appointment'=>($source['kind']??'')==='event'?'planned':'scheduled','shift'=>'scheduled',default=>$source['status']??null};
            $event['label']=$event['label']==='External / manual event'?'External event':$event['label'];
            if(!self::matches($event,$input,$today)){continue;}
            if($event['kind']==='due'&&$event['date']<$today){$overdue[]=$event;continue;}
            if($event['date']>$end->format('Y-m-d')||$last<$start->format('Y-m-d')){continue;}
            $events[]=$event;
            $first=max($event['date'],$start->format('Y-m-d'));$stop=min($last,$end->format('Y-m-d'));
            for($day=new DateTimeImmutable($first);$day->format('Y-m-d')<=$stop;$day=$day->modify('+1 day')){$stamp=$day->format('Y-m-d');$counts[$stamp]=($counts[$stamp]??0)+1;if($selected===null||$selected===$stamp){$groups[$stamp][]=$event;}}
        }
        $latest=($input['sort']??'earliest')==='latest';$compare=static fn($a,$b)=>[preg_match('/^\d{2}:\d{2}/',$a['time'])?$a['time']:'00:00',$a['kind'],$a['id']]<=>[preg_match('/^\d{2}:\d{2}/',$b['time'])?$b['time']:'00:00',$b['kind'],$b['id']];
        foreach($groups as &$group){usort($group,static fn($a,$b)=>$compare($a,$b)*($latest?-1:1));}unset($group);$latest?krsort($groups):ksort($groups);
        $nav=$view==='week'?$anchor:$anchor->modify('first day of this month');
        return compact('date','view','start','end','selected','events','overdue','groups','counts','today')+['previous'=>$nav->modify($view==='week'?'-1 week':'-1 month')->format('Y-m-d'),'next'=>$nav->modify($view==='week'?'+1 week':'+1 month')->format('Y-m-d')];
    }
    public static function rangeLabel(DateTimeImmutable $from,DateTimeImmutable $to):string
    {
        if($from->format('Y-m')===$to->format('Y-m')){return $from->format('j').'–'.$to->format('j M Y');}
        return $from->format($from->format('Y')===$to->format('Y')?'j M':'j M Y').' – '.$to->format('j M Y');
    }
    private static function matches(array $e,array $input,string $today):bool
    {
        $s=$e['source']??[];
        foreach(['category','provider','customer','arranger','status','q','from','to'] as $key){if(empty($input[$key])||!is_scalar($input[$key])){continue;}$value=(string)$input[$key];
            $matches=match($key){
                'category'=>($e['category']??'')===$value,
                'provider'=>(int)($s['provider_id']??0)===(int)$value,
                'customer'=>(int)($s['customer_id']??$s['contact_id']??0)===(int)$value||in_array((int)$value,$s['customer_ids']??[],true),
                'arranger'=>($s['arranger']??'')===$value,
                'status'=>($s['status']??'')===$value||$e['display_status']===$value||($value==='overdue'&&$e['kind']==='due'&&$e['date']<$today),
                'q'=>mb_stripos($e['title'].' '.$e['horse'].' '.$e['provider'].' '.$e['label'],$value)!==false,
                'from'=>$e['end_date']>=$value,'to'=>$e['date']<=$value,
            };if(!$matches){return false;}
        }
        return true;
    }
}
