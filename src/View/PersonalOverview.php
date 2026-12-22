<?php
declare(strict_types=1);
namespace HorseLane\View;

use HorseLane\Care\Calendar;
use HorseLane\Events\{EventQueries,EventService};
use HorseLane\Identity\IdentityRuntime;

/** Request-local read model over existing authorised sources; never a second diary/calendar. */
final readonly class PersonalOverview
{
    public function __construct(private IdentityRuntime $runtime){}
    public function load(string $reference,?int $horse=null):array
    {
        $owned=$this->runtime->horses->personal($reference);$horses=[];
        foreach([...$owned['horses'],...$owned['shared']] as $h){$horses[(int)$h['id']]=$h;}
        if($horse!==null&&!isset($horses[$horse])){throw new \DomainException('This horse is not available.');}
        $at=(new \DateTimeImmutable('@'.($this->runtime->bookings?->now()??time())))->setTimezone(new \DateTimeZone('Europe/London'));$today=$at->format('Y-m-d');$week=$at->modify('+7 days')->format('Y-m-d');
        $auth=['reference'=>$reference,'surface'=>'my'];$care=$this->runtime->care?->workspace($reference,'my',null,null)??[];
        $careHorses=array_column($care['horses']??[],null,'id');$selected=$horse!==null?($careHorses[$horse]??null):null;
        if($horse!==null){
            foreach(['dues','records','cases','documents'] as $key){$care[$key]=array_values(array_filter($care[$key]??[],static fn($r)=>$selected&&($r['identity_root']??$r['identity_id']??null)===$selected['root']));}
            // Use the service's own per-horse projection, rather than infer participants by their names.
            if($selected!==null){$care=$this->runtime->care->workspace($reference,'my',null,null,$horse);}else{$care=[];}
        }
        $attention=[];foreach($care['dues']??[] as $due){$state=\HorseLane\Care\DueStatus::classify($due,$today);if(!in_array($state,['overdue','today'],true)){continue;}$attention[]=['title'=>($due['horse_name']!==''?$due['horse_name'].' · ':'').$due['title'],'summary'=>($state==='overdue'?'Overdue':'Due today').' · '.\HorseLane\Support\Format::date($due['due_date']),'href'=>'/index.php/account/care?'.http_build_query(['section'=>'due','kind'=>'due','view'=>'detail','id'=>$due['id'],'horse'=>$horse])];}
        $queries=$this->runtime->bookings?new EventQueries(new EventService($this->runtime->bookings)):null;
        $participation=$queries?->personal($auth)??['entries'=>[]];$byEntry=array_column($participation['entries'],null,'id');
        $care['event_calendar']=$queries?->calendar($auth,null,null,$today,$week)??[];
        if($horse!==null){$care['event_calendar']=array_values(array_filter($care['event_calendar'],static fn($r)=>$r['kind']==='participation'&&isset($byEntry[$r['id']])&&(int)($byEntry[$r['id']]['horse_id']??0)===$horse));}
        // Existing facility hire has no horse association: it remains an account commitment.
        $care['bookings']=$horse===null?($this->runtime->bookings?->calendar($auth,null,null,$today,$week)??[]):[];
        $agenda=[];$seen=[];foreach(Calendar::entries($care) as $item){if($item['date']<$today||$item['date']>$week){continue;}$key=$item['kind'].':'.$item['id'];if(isset($seen[$key])){continue;}$seen[$key]=true;$source=$item['source']??[];
            $href=$item['url']??match($item['kind']){'booking','hire-booking'=>'/index.php/account/bookings?'.http_build_query(['organisation'=>$source['organisation_id'],'view'=>'detail','id'=>$item['id']]),default=>'/index.php/account/care?'.http_build_query(['section'=>$item['kind']==='due'?'due':'appointments','kind'=>$item['kind'],'view'=>'detail','id'=>$item['id'],'horse'=>$horse])};
            $agenda[]=['date'=>$item['date'],'title'=>$item['title'],'summary'=>implode(' · ',array_filter([$item['time'],$item['label'],$source['horse_name']??''])),'href'=>$href];
        }
        $diary=[];if($this->runtime->diary){$choices=$this->runtime->diary->horses($reference);if($horse===null||in_array($horse,array_map('intval',array_column($choices,'id')),true)){$diary=array_slice($this->runtime->diary->entries($reference,$horse===null?[]:['horse'=>$horse],1)['rows'],0,3);}}
        $results=[];foreach($participation['entries'] as $entry){if($horse!==null&&(int)($entry['horse_id']??0)!==$horse){continue;}$result=json_decode($entry['result_json']??'{}',true);if(($result['status']??'unrecorded')==='unrecorded'){continue;}$results[]=['entry'=>$entry,'result'=>$result,'href'=>'/index.php/account/events?'.http_build_query(['organisation'=>$entry['organisation_id'],'section'=>'participation','view'=>'detail','id'=>$entry['id']])];}
        usort($results,static fn($a,$b)=>strcmp($b['entry']['starts_at'],$a['entry']['starts_at']));
        return ['horses'=>array_values($horses),'agenda'=>$agenda,'attention'=>$attention,'diary'=>$diary,'results'=>$results,'week_count'=>count($agenda),'today'=>$today];
    }
}
