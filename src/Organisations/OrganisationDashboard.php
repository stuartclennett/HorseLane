<?php
declare(strict_types=1);
namespace HorseLane\Organisations;

use HorseLane\Identity\IdentityRuntime;
use HorseLane\Events\{EventService,EventQueries,TeachingService};
use HorseLane\Support\Format;

/** Bounded dashboard projection; existing domain projections retain record-level privacy. */
final readonly class OrganisationDashboard
{
    public function __construct(private IdentityRuntime $runtime){}

    public function load(string $reference,array $shell):array
    {
        {
            $shell=$this->runtime->organisations->workspace($reference,(int)$shell['organisation']['id'],false);
            $org=(int)$shell['organisation']['id'];$types=$shell['types'];$caps=$shell['capabilities'];$sections=[];$upcoming=[];$actions=[];
            $booking=$this->runtime->bookings??throw new \RuntimeException('Booking service required.');$now=$booking->stamp();$today=(new \DateTimeImmutable($now,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($shell['organisation']['timezone']))->format('Y-m-d');$month=(new \DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
            $base='/index.php/account/';$eventUrl=static fn($section,$id=null)=>$base.'events?'.http_build_query(array_filter(['organisation'=>$org,'section'=>$section,'view'=>$id?'detail':null,'id'=>$id],static fn($v)=>$v!==null));
            $metric=static function(string $section,string $label,int|string $value,string $href)use(&$sections){$sections[$section][]=compact('label','value','href');};
            $rows=static fn(string $sql,array $args=[])=>$booking->rows($sql,$args);
            $siteWhere=static function(string $cap,string $column)use($shell):array{$ids=$shell['sites'][$cap]??[];return [$ids?$column.' IN ('.implode(',',array_fill(0,count($ids),'?')).')':'1=0',$ids];};
            if($caps['contact.read']){$n=$rows('SELECT COUNT(*) AS n FROM contacts WHERE organisation_id=?',[$org])[0]['n'];$metric('People','Directory contacts',(int)$n,$base.'records?kind=contact&organisation='.$org);}
            if(in_array('livery',$types,true)&&!empty($shell['sites']['horse.read'])){
                $horses=$this->runtime->horses->organisation($reference,$org);$l=$base.'livery?organisation='.$org.'&view=';
                $metric('Livery yard','Horses',count($horses['horses']),$l.'horses');$metric('Livery yard','Customers with horse records',count(array_unique(array_column($horses['horses'],'contact_id'))),$base.'records?kind=contact&role=customer&organisation='.$org);
                $current=array_filter($horses['residencies'],static fn($r)=>$r['ends_at']===null);$metric('Livery yard','Current residents',count($current),$l.'admissions');$metric('Livery yard','Package places',array_sum(array_column($horses['packages'],'capacity')),$l.'packages');
                $metric('Livery yard','Arrivals in last 30 days',count(array_filter($horses['residencies'],static fn($r)=>$r['starts_at']>=gmdate('Y-m-d H:i:s',strtotime($now.' UTC')-30*86400))),$l.'admissions');$metric('Livery yard','Departures in last 30 days',count(array_filter($horses['residencies'],static fn($r)=>$r['ends_at']!==null&&$r['ends_at']>=gmdate('Y-m-d H:i:s',strtotime($now.' UTC')-30*86400))),$l.'admissions');
                [$where,$args]=$siteWhere('horse.manage','location_id');if($caps['organisation.manage']){$where='1=1';$args=[];}$pending=(int)$rows("SELECT COUNT(*) AS n FROM horse_admission_requests WHERE organisation_id=? AND state IN ('pending','consented') AND ($where)",[$org,...$args])[0]['n'];if($pending){$actions[]=['label'=>$pending.' arrival requests','href'=>$base.'records?kind=admission&organisation='.$org];}
                if($this->runtime->care){
                    $care=$this->runtime->care->workspace($reference,'app',$org,null);
                    $dues=array_values(array_filter($care['dues'],static fn($r)=>\HorseLane\Care\DueStatus::classify($r,$today)!==null));
                    usort($dues,static fn($a,$b)=>strcmp($a['due_date'],$b['due_date']));
                    $overdue=array_values(array_filter($dues,static fn($r)=>\HorseLane\Care\DueStatus::classify($r,$today)==='overdue'));
                    $futureDues=array_values(array_filter($dues,static fn($r)=>$r['due_date']>=$today&&$r['due_date']<=$month));
                    $careHref=$base.'care?organisation='.$org.'&section=due';
                    $metric('Horse care','Care due within 30 days',count($futureDues),$careHref);
                    if($overdue){$metric('Horse care','Overdue care',count($overdue),$careHref.'&status=overdue');}
                    foreach(array_slice($dues,0,5) as $due){
                        $state=\HorseLane\Care\DueStatus::classify($due,$today);$label=$due['title'].($due['horse_name']?' — '.$due['horse_name']:'');
                        $href=$base.'care?'.http_build_query(['organisation'=>$org,'section'=>'due','kind'=>'due','view'=>'detail','id'=>$due['id']]);
                        if(in_array($state,['overdue','today'],true)){$actions[]=['label'=>($state==='overdue'?'Overdue':'Due today').' · '.Format::date($due['due_date']).' — '.$label,'href'=>$href];}
                    }
                    foreach(array_slice($futureDues,0,5) as $due){$upcoming[]=['label'=>$due['title'].($due['horse_name']?' — '.$due['horse_name']:''),'when'=>($due['due_date']===$today?'Due today · ':'').Format::date($due['due_date']),'sort'=>$due['due_date'].' 00:00:00','href'=>$base.'care?'.http_build_query(['organisation'=>$org,'section'=>'due','kind'=>'due','view'=>'detail','id'=>$due['id']])];}
                }
            }
            $events=new EventService($booking);$q=new EventQueries($events);$auth=['reference'=>$reference,'surface'=>'app'];$workspace=[];
            if($caps['organisation.manage']||!empty($shell['sites']['location.manage'])||$shell['teams']){try{$workspace=$q->workspace($auth,$org);}catch(\DomainException){/* No applicable event/team projection in this scope. */}}
            if(in_array('club',$types,true)){
                if($caps['organisation.manage']){$members=$workspace['members']??[];$active=array_filter($members,static fn($m)=>$m['status']==='active'&&$m['starts_on']<=$today&&$m['ends_on']>=$today);$renewals=array_filter($active,static fn($m)=>$m['ends_on']<=$month);$metric('Riding club','Current memberships',count($active),$eventUrl('members'));$metric('Riding club','Renewals within 30 days',count($renewals),$eventUrl('members'));$pending=array_filter($members,static fn($m)=>$m['status']==='pending');if($pending){$actions[]=['label'=>count($pending).' membership applications','href'=>$eventUrl('members')];}foreach(array_slice(array_values($renewals),0,5) as $member){$upcoming[]=['label'=>'Renewal — '.$member['member_name'],'when'=>Format::date($member['ends_on']),'sort'=>$member['ends_on'].' 00:00:00','href'=>$eventUrl('members',$member['id'])];}}
                if($caps['organisation.manage']||$shell['teams']){$metric('Riding club','Your teams',count($workspace['teams']??[]),$eventUrl('teams'));}
            }
            $eventRows=$workspace['events']??[];$eventIds=array_column($eventRows,'id');
            if($eventIds){$marks=implode(',',array_fill(0,count($eventIds),'?'));$counts=$rows("SELECT x.status,COUNT(*) AS n FROM event_entries x JOIN event_items i ON i.id=x.item_id WHERE x.organisation_id=? AND i.event_id IN ($marks) AND x.status IN ('confirmed','pending') GROUP BY x.status",[$org,...$eventIds]);$n=0;foreach($counts as $count){$n+=(int)$count['n'];if($count['status']==='pending'){$actions[]=['label'=>$count['n'].' pending event / lesson entries','href'=>$eventUrl('events')];}}$metric('Events & competitions','Entries and places held',$n,$eventUrl('events'));}
            $future=array_values(array_filter($eventRows,static fn($e)=>in_array($e['status'],['published','draft'],true)&&$e['ends_at']>=$now));usort($future,static fn($a,$b)=>strcmp($a['starts_at'],$b['starts_at']));
            if($workspace){$metric('Events & competitions','Upcoming shows and events',count($future),$eventUrl('events'));}foreach(array_slice($future,0,6) as $e){$upcoming[]=['label'=>$e['title'],'when'=>Format::dateTime($e['starts_at'],$e['timezone']),'sort'=>$e['starts_at'],'href'=>$eventUrl('events',$e['id'])];}
            if(in_array('instructor',$types,true)&&$caps['organisation.manage']){
                $metric('Tuition','Clients',count($workspace['contacts']??[]),$base.'records?kind=contact&organisation='.$org);$metric('Tuition','Upcoming clinics',count(array_filter($future,static fn($e)=>$e['kind']==='clinic')),$eventUrl('events'));
                $appointments=[];$available=0;foreach($eventRows as $e){if(!in_array($e['kind'],['lesson','clinic','group'],true)||$e['ends_at']<$now){continue;}$detail=$q->detail($auth,$org,(int)$e['id']);foreach($detail['items'] as $item){if($item['starts_at']<$now||($item['status']??'')!=='open'){continue;}$appointments[]=['item'=>$item,'event'=>$e];if($e['status']==='published'&&$e['venue_confirmed']&&$item['opens_at']<=$now&&$item['closes_at']>=$now&&($item['remaining']===null||$item['remaining']>0)){$canBook=$events->context($auth,$org,function($c)use($events,$item,$e){if(!$item['instructor_id']){return true;}try{$events->teachingSite($c,(int)$item['instructor_id'],$e['location_id']===null?null:(int)$e['location_id']);return !$events->instructorConflict($c,(int)$item['instructor_id'],$item['starts_at'],$item['ends_at'],(int)$item['id']);}catch(\DomainException){return false;}});if($canBook){$available++;}}}}
                $metric('Tuition','Upcoming lesson / clinic sessions',count($appointments),$eventUrl('events'));$metric('Tuition','Sessions with available places',$available,$eventUrl('events'));usort($appointments,static fn($a,$b)=>strcmp($a['item']['starts_at'],$b['item']['starts_at']));foreach(array_slice($appointments,0,5) as $appointment){$i=$appointment['item'];$e=$appointment['event'];$upcoming[]=['label'=>$i['name'].' — '.$e['title'],'when'=>Format::dateTime($i['starts_at'],$e['timezone']),'sort'=>$i['starts_at'],'href'=>$eventUrl('events',$e['id'])];}
            }
            if($shell['teaching']){$teaching=(new TeachingService($events))->workspace($auth,$org);$assignments=array_values(array_filter($teaching['teaching_assignments'],static fn($r)=>$r['ends_at']>=$now));$metric('My teaching','Upcoming assigned sessions',count($assignments),$eventUrl('teaching'));foreach(($caps['organisation.manage']&&in_array('instructor',$types,true))?[]:array_slice($assignments,0,5) as $i){$upcoming[]=['label'=>$i['name'],'when'=>Format::dateTime($i['starts_at'],$shell['organisation']['timezone']),'sort'=>$i['starts_at'],'href'=>$eventUrl('teaching',$i['id'])];}}
            if((in_array('venue',$types,true)||in_array('livery',$types,true)||$shell['facilities'])&&!empty($shell['sites']['facility.read'])){
                $b=$base.'bookings?organisation='.$org;$metric('Facilities & hire','Accessible facilities',count($shell['facilities']),$base.'records?kind=facility&organisation='.$org);
                [$where,$args]=$siteWhere('facility.manage','location_id');$n=(int)$rows("SELECT COUNT(*) AS n FROM hire_bookings WHERE organisation_id=? AND ($where) AND status IN ('confirmed','pending') AND ends_at>=?",[$org,...$args,$now])[0]['n'];if(!empty($shell['sites']['facility.manage'])){$metric('Facilities & hire','Upcoming confirmed / pending bookings',$n,$b);$pending=(int)$rows("SELECT COUNT(*) AS n FROM hire_bookings WHERE organisation_id=? AND ($where) AND status='pending' AND ends_at>=?",[$org,...$args,$now])[0]['n'];if($pending){$actions[]=['label'=>$pending.' hire booking approvals','href'=>$b.'&status=pending'];}$next=$rows("SELECT id,starts_at,timezone FROM hire_bookings WHERE organisation_id=? AND ($where) AND status IN ('confirmed','pending') AND ends_at>=? ORDER BY starts_at LIMIT 5",[$org,...$args,$now]);foreach($next as $r){$upcoming[]=['label'=>'Facility booking #'.$r['id'],'when'=>Format::dateTime($r['starts_at'],$r['timezone']),'sort'=>$r['starts_at'],'href'=>$b.'&view=detail&id='.$r['id']];}}
            }
            $decisions=[];$agenda=[];$seen=[];
            foreach($care['appointments']??[] as $visit){if($visit['status']!=='scheduled'||$visit['ends_at']<$now){continue;}$local=\HorseLane\Events\EventFields::local($visit['starts_at'],$visit['timezone']);$href=$base.'care?'.http_build_query(['organisation'=>$org,'section'=>'appointments','kind'=>'appointment','view'=>'detail','id'=>$visit['id']]);$agenda[]=['date'=>substr($local,0,10),'title'=>$visit['title'],'summary'=>substr($local,11).' · '.($visit['horse_name']??'').' · Booked','href'=>$href];$seen[$href]=true;}
            if(!empty($shell['sites']['facility.manage'])){
                $hire=$booking->workspace($auth,$org);
                foreach($hire['pending_bookings']??[] as $pending){if($pending['expires_at']<=$now){continue;}$snap=$pending['snapshot'];$decisions[]=['name'=>$snap['name'],'facility'=>$snap['facility']['name'],'when'=>Format::dateTime($pending['starts_at'],$pending['timezone']).'–'.substr(\HorseLane\Events\EventFields::local($pending['ends_at'],$pending['timezone']),11),'expiry'=>Format::dateTime($pending['expires_at'],$pending['timezone']),'amount'=>Format::gbp((int)$pending['total_pence']),'sort'=>$pending['expires_at'],'href'=>$base.'bookings?organisation='.$org.'&view=detail&id='.$pending['id']];}
                foreach($hire['bookings']??[] as $b){if(!in_array($b['status'],['confirmed','pending'],true)||$b['ends_at']<$now){continue;}$local=\HorseLane\Events\EventFields::local($b['starts_at'],$b['timezone']);$href=$base.'bookings?organisation='.$org.'&view=detail&id='.$b['id'];$agenda[]=['date'=>substr($local,0,10),'title'=>$b['snapshot']['facility']['name'],'summary'=>substr($local,11).' · '.$b['snapshot']['name'].' · '.($b['status']==='pending'?'Awaiting approval':'Confirmed'),'href'=>$href];$seen[$href]=true;}
            }
            usort($decisions,static fn($a,$b)=>strcmp($a['sort'],$b['sort']));
            usort($upcoming,static fn($a,$b)=>strcmp($a['sort'],$b['sort']));foreach($upcoming as $item){if(isset($seen[$item['href']])){continue;}$agenda[]=['date'=>substr($item['sort'],0,10),'title'=>$item['label'],'summary'=>$item['when'],'href'=>$item['href']];$seen[$item['href']]=true;}
            usort($agenda,static fn($a,$b)=>[$a['date'],$a['summary']]<=>[$b['date'],$b['summary']]);return compact('sections','upcoming','actions','decisions','agenda','today');
        }
    }
}
