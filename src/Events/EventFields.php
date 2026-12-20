<?php
declare(strict_types=1);
namespace HorseLane\Events;
use HorseLane\Booking\BookingFields as B;
use HorseLane\Http\FormError;

final class EventFields
{
    public const DISCIPLINES=['show-jumping'=>'Show jumping','dressage'=>'Dressage','eventing'=>'Eventing','showing'=>'Showing / in-hand','flatwork'=>'Flatwork','polework'=>'Polework','hacking'=>'Hacking','other'=>'Other'];
    public static function text(array $i,string $key,int $max=4000,bool $required=false):string{return B::text($i,$key,$max,$required);}
    public static function choice(array $i,string $key,array $values,string $default=''):string{$v=$i[$key]??$default;if(!is_string($v)||!in_array($v,$values,true)){throw new FormError($key,'Choose a listed option.');}return $v;}
    public static function id(array $i,string $key,bool $required=false):?int{$v=$i[$key]??null;if($v===null||$v===''){if($required){throw new FormError($key,'Choose a record.');}return null;}$id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id===false){throw new FormError($key,'Choose a valid record.');}return $id;}
    public static function number(array $i,string $key,int $min,int $max,int $default=0):int{$v=filter_var($i[$key]??$default,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);if($v===false){throw new FormError($key,"Enter a whole number between $min and $max.");}return $v;}
    public static function money(array $i,string $key='price'):int{try{return \HorseLane\Care\CareFields::money(self::text($i,$key,14,true))??throw new FormError($key,'Enter a price, including zero where applicable.');}catch(\InvalidArgumentException $e){throw new FormError($key,$e->getMessage());}}
    public static function instant(array $i,string $key,string $zone='Europe/London',?string $default=null):string{$v=self::text($i,$key,30)?:$default;if(!$v||!preg_match('/\A\d{4}-\d\d-\d\d[T ]\d\d:\d\d(?:\:\d\d)?\z/D',$v)){throw new FormError($key,'Enter a date and 24-hour time.');}try{$d=\HorseLane\Care\CareFields::time(substr($v,0,10),substr($v,11,5),$zone);return $d->format('Y-m-d H:i:s');}catch(\InvalidArgumentException $e){throw new FormError($key,$e->getMessage());}}
    public static function operation(array $i):string{$key=self::text($i,'operation',32,true);if(!preg_match('/\A[a-f0-9]{32}\z/D',$key)){throw new FormError('operation','Reload this form before submitting.');}return $key;}
    public static function local(string $utc,string $zone='Europe/London'):string{return (new \DateTimeImmutable($utc,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($zone))->format('Y-m-d\TH:i');}
}
