<?php
declare(strict_types=1);
namespace HorseLane\Care;
use DateTimeImmutable;
use DateTimeZone;

/** One source projection for both portals; inputs have already passed source-level authorisation. */
final class Calendar
{
    public static function entries(array $data):array
    {
        $out=[];
        foreach($data['appointments']??[] as $a){if($a['status']!=='scheduled'){continue;}$local=(new DateTimeImmutable($a['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($a['timezone']));$out[]=['kind'=>'appointment','id'=>$a['id'],'date'=>$local->format('Y-m-d'),'end_date'=>(new DateTimeImmutable($a['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($a['timezone']))->format('Y-m-d'),'time'=>$a['all_day']?'All day':$local->format('H:i').'–'.(new DateTimeImmutable($a['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($a['timezone']))->format('H:i'),'title'=>$a['title'],'category'=>$a['category'],'label'=>$a['kind']==='event'?'External / manual event':'Care appointment','source'=>$a];}
        foreach($data['dues']??[] as $d){if($d['status']!=='open'){continue;}$out[]=['kind'=>'due','id'=>$d['id'],'date'=>$d['due_date'],'time'=>'Due','title'=>$d['title'],'category'=>$d['category'],'label'=>'Care requirement','source'=>$d];}
        foreach($data['shifts']??[] as $s){if($s['status']!=='scheduled'){continue;}$local=(new DateTimeImmutable($s['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($s['timezone']));$out[]=['kind'=>'shift','id'=>$s['id'],'date'=>$local->format('Y-m-d'),'end_date'=>(new DateTimeImmutable($s['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($s['timezone']))->format('Y-m-d'),'time'=>$local->format('H:i').'–'.(new DateTimeImmutable($s['ends_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($s['timezone']))->format('H:i'),'title'=>$s['title'],'category'=>'shift','label'=>'Staff shift','source'=>$s];}
        usort($out,static fn($a,$b)=>[$a['date'],$a['time'],$a['kind'],$a['id']]<=>[$b['date'],$b['time'],$b['kind'],$b['id']]);return $out;
    }
}
