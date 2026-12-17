<?php
declare(strict_types=1);
namespace HorseLane\Care;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class CareFields
{
    public const CATEGORIES=['vaccination'=>'Vaccination','farrier'=>'Farrier','dental'=>'Dental','veterinary'=>'Veterinary','worming'=>'Worming treatment','worm-test'=>'Worm egg count / test','other'=>'Other care','weight'=>'Weight / body condition'];
    public const DISEASES=['Equine influenza','Tetanus','Equine herpesvirus','Strangles','Other'];
    public const DOCUMENTS=['dental'=>'Dental chart','veterinary'=>'Veterinary report','vaccination'=>'Vaccination record','laboratory'=>'Laboratory results','receipt'=>'Invoice / receipt','other'=>'Other'];
    public static function today(?int $timestamp=null):string{return (new DateTimeImmutable('@'.($timestamp??time())))->setTimezone(new DateTimeZone('Europe/London'))->format('Y-m-d');}
    public static function specialist(string $category):array
    {
        return match($category){
            'vaccination'=>['place'=>'Place','country'=>'Country','vaccine_name'=>'Vaccine name','batch_number'=>'Vaccine batch number','other_disease'=>'Other disease','practitioner'=>'Name of vet','stamp_information'=>'Practice stamp information (historical attribution)'],
            'farrier'=>['work'=>['Work undertaken',['Trim','Shoeing','Reshoeing','Remedial work','Other']],'feet'=>'Feet treated (e.g. all four, left fore)','shoe_type'=>'Shoe type','observations'=>'Hoof condition / observations'],
            'dental'=>['practitioner'=>'Practitioner','reason'=>['Reason',['Routine examination','Problem','Follow-up','Other']],'findings'=>'Findings','treatment'=>'Treatment undertaken','sedation'=>['Sedation administered',['Unknown','Yes','No']],'recommendations'=>'Recommendations'],
            'veterinary'=>['practitioner'=>'Named vet','visit_type'=>['Visit type',['Routine','Injury','Illness','Emergency','Follow-up','Other']],'reason'=>'Reason for visit','findings'=>'Findings / diagnosis as supplied','treatment'=>'Treatment undertaken','medication'=>'Prescribed medication as supplied','aftercare'=>'Aftercare instructions','outcome'=>['Outcome',['Ongoing','Resolved','Other']]],
            'worming'=>['product'=>'Product name','ingredient'=>'Active ingredient','dose'=>'Dose administered (including units)','batch_number'=>'Batch number','reason'=>'Reason for treatment'],
            'worm-test'=>['report_date'=>'Report date','result'=>'Reported result','units'=>'Reported units','interpretation'=>'Laboratory interpretation','recommendations'=>'Recommendations as supplied'],
            'weight'=>['weight_kg'=>'Weight (kg)','method'=>['Method',['Weighbridge','Weight tape','Estimated']],'condition_scale'=>['Body condition scale',['','0–5','1–9']],'condition_score'=>'Body condition score'],
            default=>[],
        };
    }
    private static function field(string $label):string
    {
        $fields=['Date'=>'date','Date of care'=>'care_date','Care date'=>'care_date','Description'=>'title','Care description'=>'title','Document title'=>'title','Case title'=>'title','Shift title'=>'title','Title'=>'title','Time zone'=>'timezone','Start time'=>'start_time','End time'=>'end_time','End date'=>'end_date','Report date'=>'report_date','Requirement'=>'title','Document date'=>'document_date','Closed on'=>'closed_on','Due date'=>'due_date','Opened on'=>'opened_on'];
        foreach(array_keys(self::CATEGORIES) as $category){foreach(self::specialist($category) as $key=>$spec){$fields[is_array($spec)?$spec[0]:$spec]=$key;}}
        return $fields[$label]??strtolower(str_replace(' ','_',$label));
    }
    public static function text(mixed $value,string $label,int $max=4000,bool $required=false):string
    {
        if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$value)){throw new \HorseLane\Http\FormError(self::field($label),$label.': enter valid text (maximum '.$max.' characters).');}
        $value=trim($value);if($required&&$value===''){throw new \HorseLane\Http\FormError(self::field($label),$label.' is required.');}return $value;
    }
    public static function date(mixed $value,string $label='Date'):string
    {
        $value=self::text($value,$label,10,true);$date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if(!$date||$date->format('Y-m-d')!==$value){throw new \HorseLane\Http\FormError(self::field($label),$label.': enter a valid date.');}return $value;
    }
    public static function category(mixed $value):string
    {if(!is_string($value)||!isset(self::CATEGORIES[$value])){throw new \HorseLane\Http\FormError('category','Choose a care category.');}return $value;}
    public static function money(mixed $value):?int
    {$value=self::text($value,'Cost',14);if($value===''){return null;}if(!preg_match('/\A(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,2}))?\z/D',$value,$m)){throw new \HorseLane\Http\FormError('cost','Cost: enter GBP with at most two decimal places.');}return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');}
    public static function details(string $category,array $input):array
    {
        $data=[];foreach(self::specialist($category) as $key=>$field){$data[$key]=self::text($input[$key]??'',is_array($field)?$field[0]:$field);if(is_array($field)&&$data[$key]!==''&&!in_array($data[$key],$field[1],true)){throw new \HorseLane\Http\FormError($key,$field[0].': choose a listed value.');}}
        if($category==='vaccination'){$diseases=$input['diseases']??[];if(!is_array($diseases)||count($diseases)>count(self::DISEASES)||count(array_filter($diseases,'is_string'))!==count($diseases)||array_diff($diseases,self::DISEASES)){throw new InvalidArgumentException('Choose listed vaccine diseases.');}$data['diseases']=array_values(array_unique($diseases));if(in_array('Other',$diseases,true)&&$data['other_disease']===''){throw new \HorseLane\Http\FormError('other_disease','Describe the other vaccine disease.');}}
        if(!empty($data['report_date'])){self::date($data['report_date'],'Report date');}
        if($category==='weight'){
            if($data['weight_kg']!==''&&(!preg_match('/\A[0-9]{1,4}(?:\.[0-9]{1,2})?\z/D',$data['weight_kg'])||(float)$data['weight_kg']<=0)){throw new \HorseLane\Http\FormError('weight_kg','Weight must be positive kilograms.');}
            if($data['condition_score']!==''){$min=$data['condition_scale']==='0–5'?0:1;$max=$data['condition_scale']==='0–5'?5:9;if($data['condition_scale']===''||!is_numeric($data['condition_score'])||(float)$data['condition_score']<$min||(float)$data['condition_score']>$max){throw new \HorseLane\Http\FormError('condition_score','Body condition score must be within its selected scale.');}}
        }return $data;
    }
    /** Reject nonexistent/ambiguous wall times instead of silently moving an appointment at DST. */
    public static function time(string $day,string $time,string $zone):DateTimeImmutable
    {
        self::date($day);if(!in_array($zone,DateTimeZone::listIdentifiers(),true)||!preg_match('/\A[0-2][0-9]:[0-5][0-9]\z/D',$time)){throw new InvalidArgumentException('Choose a valid time and time zone.');}
        $tz=new DateTimeZone($zone);$stamp=$day.' '.$time;$date=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$stamp,$tz);
        if(!$date||$date->format('Y-m-d H:i')!==$stamp){throw new InvalidArgumentException('This local time does not exist; choose another time.');}
        foreach($tz->getTransitions($date->getTimestamp()-86400,$date->getTimestamp()+86400)?:[] as $transition){$alternate=$date->getTimestamp()+$date->getOffset()-(int)$transition['offset'];if($alternate!==$date->getTimestamp()&&(new DateTimeImmutable('@'.$alternate))->setTimezone($tz)->format('Y-m-d H:i')===$stamp){throw new InvalidArgumentException('This clock-change time is ambiguous; choose an unambiguous time.');}}
        return $date->setTimezone(new DateTimeZone('UTC'));
    }
    public static function period(array $input):array
    {
        $zone=self::text($input['timezone']??'Europe/London','Time zone',64,true);$day=self::date($input['date']??'');$all=($input['all_day']??'')==='1';$endDay=self::date($input['end_date']??$day,'End date');
        if(!in_array($zone,DateTimeZone::listIdentifiers(),true)){throw new \HorseLane\Http\FormError('timezone','Choose a valid time zone.');}
        try{$start=self::time($day,$all?'00:00':self::text($input['start_time']??'','Start time',5,true),$zone);}catch(InvalidArgumentException $e){throw new \HorseLane\Http\FormError('start_time',$e->getMessage());}
        try{$end=self::time($endDay,$all?'23:59':self::text($input['end_time']??'','End time',5,true),$zone);}catch(InvalidArgumentException $e){throw new \HorseLane\Http\FormError('end_time',$e->getMessage());}
        if($end<$start){throw new \HorseLane\Http\FormError('end_date','End must not be before start; specify the following date for an overnight shift.');}
        return [$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$zone,$all];
    }
}
