<?php
declare(strict_types=1);
namespace HorseLane\Booking;
use HorseLane\Care\CareFields;
use HorseLane\Http\FormError;

final class BookingFields
{
    public static function text(array $input,string $key,int $max=4000,bool $required=false):string
    {try{return CareFields::text($input[$key]??'',ucfirst(str_replace('_',' ',$key)),$max,$required);}catch(\InvalidArgumentException $e){throw new FormError($key,$e->getMessage());}}
    public static function date(array $input,string $key):string
    {try{return CareFields::date($input[$key]??'',ucfirst(str_replace('_',' ',$key)));}catch(\InvalidArgumentException $e){throw new FormError($key,$e->getMessage());}}
    public static function rule(array $input):array
    {
        $from=self::date($input,'from_date');$until=empty($input['until_date'])?null:self::date($input,'until_date');if($until!==null&&$until<$from){throw new FormError('until_date','End date must be on or after the first date.');}
        $days=$input['weekdays']??[];if(!is_array($days)||!$days||count($days)>7){throw new FormError('weekdays','Select at least one weekday.');}$days=array_unique(array_map(static function($v){if(!is_scalar($v)||!in_array((string)$v,['1','2','3','4','5','6','7'],true)){throw new FormError('weekdays','Choose listed weekdays.');}return (int)$v;},$days));sort($days);
        $minutes=static function(string $key)use($input):int{$v=$input[$key]??'';if(!is_string($v)||!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/D',$v)){throw new FormError($key,'Enter a valid 24-hour time.');}return (int)substr($v,0,2)*60+(int)substr($v,3,2);};$open=$minutes('opens');$close=$minutes('closes');$duration=(int)($input['duration']??0);
        if(!in_array($duration,[30,60],true)){throw new FormError('duration','Choose 30 or 60 minutes.');}if($close<=$open||($close-$open)%$duration!==0){throw new FormError('closes','Closing must be later than opening, with a whole number of slots.');}
        $access=$input['access']??'';if(!in_array($access,['public','internal'],true)){throw new FormError('access','Choose public or internal access.');}
        try{$price=CareFields::money($input['price']??'');}catch(\InvalidArgumentException $e){throw new FormError('price',$e->getMessage());}if($price===null){throw new FormError('price','Enter a GBP price; zero is allowed.');}
        return ['name'=>self::text($input,'name',120),'from_date'=>$from,'until_date'=>$until,'weekdays'=>implode(',',$days),'opens'=>$input['opens'].':00','closes'=>$input['closes'].':00','duration'=>$duration,'access'=>$access,'price_pence'=>$price,'active'=>($input['active']??'')==='1'?1:0];
    }
    public static function overlaps(array $a,array $b):bool
    {
        if(!$a['active']||!$b['active']||$a['opens']>=$b['closes']||$b['opens']>=$a['closes']){return false;}$from=max($a['from_date'],$b['from_date']);$until=min($a['until_date']??'9999-12-31',$b['until_date']??'9999-12-31');if($from>$until){return false;}$days=array_intersect(explode(',',$a['weekdays']),explode(',',$b['weekdays']));for($i=0;$i<7;$i++){$date=(new \DateTimeImmutable($from))->modify('+'.$i.' days');if($date->format('Y-m-d')>$until){break;}if(in_array($date->format('N'),$days,true)){return true;}}return false;
    }
    /** Skip an entire ambiguous/nonexistent slot; never move or duplicate its wall time. */
    public static function slots(array $rule,string $date,string $zone):array
    {
        if(!$rule['active']||$date<$rule['from_date']||($rule['until_date']!==null&&$date>$rule['until_date'])||!in_array((new \DateTimeImmutable($date))->format('N'),explode(',',$rule['weekdays']),true)){return [];}
        $open=(int)substr($rule['opens'],0,2)*60+(int)substr($rule['opens'],3,2);$close=(int)substr($rule['closes'],0,2)*60+(int)substr($rule['closes'],3,2);$out=[];
        for($m=$open;$m+(int)$rule['duration']<=$close;$m+=(int)$rule['duration']){try{$start=CareFields::time($date,sprintf('%02d:%02d',intdiv($m,60),$m%60),$zone);$endMinute=$m+(int)$rule['duration'];$end=CareFields::time($date,sprintf('%02d:%02d',intdiv($endMinute,60),$endMinute%60),$zone);if($end->getTimestamp()-$start->getTimestamp()!==(int)$rule['duration']*60){continue;}$out[]=['key'=>$rule['id'].':'.$start->getTimestamp(),'rule_id'=>(int)$rule['id'],'rule_revision'=>(int)$rule['revision'],'starts_at'=>$start->format('Y-m-d H:i:s'),'ends_at'=>$end->format('Y-m-d H:i:s'),'label'=>sprintf('%02d:%02d',intdiv($m,60),$m%60),'end_label'=>sprintf('%02d:%02d',intdiv($endMinute,60),$endMinute%60),'price_pence'=>(int)$rule['price_pence'],'access'=>$rule['access'],'duration'=>(int)$rule['duration']];}catch(\InvalidArgumentException){continue;}}
        return $out;
    }
}
