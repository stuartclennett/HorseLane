<?php
declare(strict_types=1);
namespace HorseLane\View;

use DateTimeImmutable;
use DateTimeZone;

/** Presentation only. Page keys and artwork never come from a submitted path. */
final class Experience
{
    public const SCENES=['home','my-horses','horse-profile','diary','health-care','calendar','bookings','events-results','account'];
    public static function now():DateTimeImmutable{return new DateTimeImmutable('now',new DateTimeZone('Europe/London'));}
    public static function season(?DateTimeImmutable $at=null):string
    {
        $month=(int)($at??self::now())->setTimezone(new DateTimeZone('Europe/London'))->format('n');
        return match(true){$month>=3&&$month<=5=>'spring',$month>=6&&$month<=8=>'summer',$month>=9&&$month<=11=>'autumn',default=>'winter'};
    }
    public static function scene(string $page,?DateTimeImmutable $at=null):?string
    {
        if(!in_array($page,self::SCENES,true)){return null;}$path='/assets/banners/'.$page.'/'.self::season($at).'.webp';
        return $path; // Published public assets may be deployed without the handover source directory.
    }
    public static function greeting(string $name,int $count,?string $horse=null,?DateTimeImmutable $at=null):string
    {
        if($count===1&&$horse!==null){return 'Your day with '.$horse;}
        $hour=(int)($at??self::now())->setTimezone(new DateTimeZone('Europe/London'))->format('G');
        return ($hour<12?'Good morning':($hour<18?'Good afternoon':'Good evening')).($name!==''?', '.$name:'');
    }
    /** Rendered choices have already passed the source's current authorisation checks. */
    public static function selection(array &$session,array $query,array $horses):array
    {
        $ids=array_map('intval',array_column($horses,'id'));$explicit=array_key_exists('horse',$query);$raw=$explicit?$query['horse']:($session['personal_horse']??null);
        if($explicit&&in_array($raw,['all','',null],true)){unset($session['personal_horse']);return ['id'=>null,'stale'=>false];}
        $id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null;
        if($id!==null&&!in_array($id,$ids,true)){
            if($explicit){throw new \DomainException('This horse is not available for this page.');}
            unset($session['personal_horse']);return ['id'=>null,'stale'=>true];
        }
        if($explicit&&$id!==null){$session['personal_horse']=$id;}
        return ['id'=>$id,'stale'=>false];
    }
    public static function photo(int $id,string $size='card'):string
    {return '/index.php/account/records?'.http_build_query(['kind'=>'horse','view'=>'media','id'=>$id,'size'=>$size]);}
}
