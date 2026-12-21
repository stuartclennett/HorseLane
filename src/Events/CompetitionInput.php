<?php
declare(strict_types=1);
namespace HorseLane\Events;

use HorseLane\Booking\BookingFields;
use HorseLane\Http\FormError;
use HorseLane\Records\BusinessLookups;

/** Competition-specific forms over the common reservation/entry model. */
final readonly class CompetitionInput
{
    public function __construct(private EventService $events){}
    public function show(array $input,?array $old,string $zone):array
    {
        if(!array_key_exists('start_date',$input)){return $input;}
        $start=BookingFields::date($input,'start_date');$end=BookingFields::date($input,'end_date');$opens=BookingFields::date($input,'entries_open_date');$closes=empty($input['entries_close_date'])?$start:BookingFields::date($input,'entries_close_date');
        if($end<$start){throw new FormError('end_date','End Date must not precede Start Date.');}if($opens>$closes||$closes>$end){throw new FormError('entries_close_date','Entries Close Date must follow Entries Open Date and must not follow End Date.');}
        $sameStart=$old&&substr(EventFields::local($old['starts_at'],$zone),0,10)===$start;$oldEnd=$old?(new \DateTimeImmutable($old['ends_at'],new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($zone)):null;$endDay=$oldEnd?($oldEnd->format('H:i:s')==='00:00:00'?$oldEnd->modify('-1 second'):$oldEnd)->format('Y-m-d'):null;
        $input['kind']='competition';$input['starts_at']=$sameStart?EventFields::local($old['starts_at'],$zone):$start.'T00:00';$input['ends_at']=$endDay===$end?EventFields::local($old['ends_at'],$zone):(new \DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d').'T00:00';
        foreach(['start_time','end_time'] as $key){if(array_key_exists($key,$input)){$time=EventFields::text($input,$key,5);if($time!==''&&!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/D',$time)){throw new FormError($key,'Enter a valid 24-hour time or leave blank for an all-day event.');}if($key==='start_time'){$input['starts_at']=$start.'T'.($time?:'00:00');}else{$input['ends_at']=$time!==''?$end.'T'.$time:(new \DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d').'T00:00';}}}
        foreach(['opens_at'=>[$opens,'00:00'],'closes_at'=>[$closes,'23:59']] as $key=>[$date,$time]){$input[$key]=$old&&substr(EventFields::local($old[$key],$zone),0,10)===$date?EventFields::local($old[$key],$zone):$date.'T'.$time;}
        if($closes===$end&&$input['closes_at']>$input['ends_at']){$input['closes_at']=$input['ends_at'];}$input['eligibility']=EventFields::choice($input,'eligibility',['open','members'],'open');$operation=EventFields::choice($input,'operational_status',['active','cancelled','completed'],'active');$published=($input['is_published']??'')==='1';$input['status']=$operation==='active'?($published?'published':'draft'):$operation;
        return $input;
    }
    public function item(array $input,array $event,?array $old):array
    {
        if(!array_key_exists('class_type_code',$input)){return $input;}
        $zone=$event['timezone'];$type=EventFields::text($input,'class_type_code',40,true);$lookup=new BusinessLookups($this->events->bookings->pdo);$lookup->requireValue('class_type',$type,$old['class_type_code']??null,'class_type_code');
        $first=substr(EventFields::local($event['starts_at'],$zone),0,10);$last=new \DateTimeImmutable(EventFields::local($event['ends_at'],$zone));if($last->format('H:i:s')==='00:00:00'){$last=$last->modify('-1 second');}$day=empty($input['class_date'])?$first:BookingFields::date($input,'class_date');if($day<$first||$day>$last->format('Y-m-d')){throw new FormError('class_date','Choose a day within this show.');}
        $time=EventFields::text($input,'start_time',5,true);if(!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/D',$time)){throw new FormError('start_time','Enter a valid 24-hour Start Time.');}$start=$day.'T'.$time;$unchanged=$old&&EventFields::local($old['starts_at'],$zone)===$start;$utc=$unchanged?$old['starts_at']:EventFields::instant(['starts_at'=>$start],'starts_at',$zone);$duration=$old?strtotime($old['ends_at'].' UTC')-strtotime($old['starts_at'].' UTC'):3600;$end=$unchanged?$old['ends_at']:gmdate('Y-m-d H:i:s',strtotime($utc.' UTC')+$duration);if($end>$event['ends_at']){throw new FormError('start_time','Choose a start time that leaves enough time for this class before the show ends.');}if($end<=$utc){throw new FormError('start_time','Start Time must be within this show.');}
        $height=EventFields::text($input,'jump_height_cm',3);if($height!==''&&($type!=='show-jumping'||!ctype_digit($height)||(int)$height>250)){throw new FormError('jump_height_cm','Use a jump height from 0 to 250 cm for Show Jumping, or leave it blank.');}
        $input=array_replace($input,['starts_at'=>$start,'ends_at'=>EventFields::local($end,$zone),'discipline'=>match($type){'show-jumping'=>'show-jumping','dressage'=>'dressage',default=>'showing'},'facility_id'=>$old['facility_id']??null,'instructor_id'=>null,'horse_required'=>'1','eligibility'=>$event['eligibility'],'status'=>$old['status']??'open','reference'=>$old['reference']??'','level_text'=>$old['level_text']??'','opens_at'=>EventFields::local($event['opens_at'],$zone),'closes_at'=>EventFields::local(min($event['closes_at'],$end),$zone)]);
        return $input;
    }
}
