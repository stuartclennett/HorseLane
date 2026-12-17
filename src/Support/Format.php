<?php
declare(strict_types=1);
namespace HorseLane\Support;

use DateTimeImmutable;
use DateTimeZone;

/** Presentation only. Persistence/API dates remain ISO/UTC; money remains integer pence. */
final class Format
{
    public static function date(?string $value):string
    {
        if($value===null||$value===''){return '—';}
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('UTC'));
        return $date&&$date->format('Y-m-d')===$value?$date->format('j M Y'):'—';
    }
    public static function dateTime(?string $value,string $timezone='Europe/London'):string
    {
        if($value===null||!preg_match('/\A\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?\z/D',$value)){return '—';}
        $date=new DateTimeImmutable($value,new DateTimeZone('UTC'));
        return $date->setTimezone(new DateTimeZone($timezone))->format('j M Y, H:i');
    }
    public static function gbp(int $pence):string
    {
        $digits=str_pad(ltrim((string)$pence,'-'),3,'0',STR_PAD_LEFT);
        $pounds=ltrim(substr($digits,0,-2),'0')?:'0';
        return ($pence<0?'-':'').'£'.preg_replace('/\B(?=(\d{3})+(?!\d))/u',',',$pounds).'.'.substr($digits,-2);
    }
    public static function arrangement(string $kind):string{return $kind==='co_owner'?'Shared ownership':'Loan';}
    public static function state(string $state):string{return ['issued'=>'Invitation sent','recorded'=>'Recorded without account access','accepted'=>'Accepted','consented'=>'Awaiting yard confirmation','confirmed'=>'Connected','ended'=>'Ended','declined'=>'Declined','revoked'=>'Withdrawn'][$state]??ucfirst($state);}
    public static function matchesHorse(array $horse,string $query):bool
    {
        $query=trim($query);return $query===''||mb_stripos($horse['name'],$query)!==false||mb_stripos($horse['registered_name']??'',$query)!==false;
    }
}
