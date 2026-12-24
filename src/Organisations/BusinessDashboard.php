<?php
declare(strict_types=1);
namespace HorseLane\Organisations;

use HorseLane\Identity\IdentityRuntime;
use HorseLane\Support\Format;
use HorseLane\Events\{EventService,EventQueries,EventFields};
use HorseLane\Care\DueStatus;

/** Presentation over existing permission-bounded workspaces; no new authority or onboarding state. */
final readonly class BusinessDashboard
{
    public function __construct(private IdentityRuntime $runtime){}
    public function load(string $reference,array $shell,?int $site=null,array $legacy=[]):array
    {
        $shell=$this->runtime->organisations->workspace($reference,(int)$shell['organisation']['id'],false);$org=(int)$shell['organisation']['id'];$owner=$shell['capabilities']['organisation.manage'];
        $locations=array_values(array_filter($shell['locations'],fn($l)=>$owner||in_array((int)$l['id'],array_unique(array_merge(...array_values($shell['sites']?:[[]]))),true)));
        if($site!==null&&!in_array($site,array_map('intval',array_column($locations,'id')),true)){throw new \DomainException('Location unavailable.');}
        $base='/index.php/account/';$link=static fn($page,array $q=[])=>$base.$page.'?'.http_build_query(array_filter(['organisation'=>$org,'location'=>$site]+$q,static fn($v)=>$v!==null));
        $booking=$this->runtime->bookings;$now=$booking->stamp();$today=(new \DateTimeImmutable($now,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($shell['organisation']['timezone']))->format('Y-m-d');
        $attention=[];$agenda=[];$summaries=[];$starts=[];$nextShow=null;$facilities=[];$hire=null;$club=null;
        $add=static function(string $title,string $summary,string $href,string $kind='neutral',?string $date=null)use(&$attention){$attention[]=compact('title','summary','href','kind','date');};
        if(in_array('livery',$shell['types'],true)&&($owner||!empty($shell['sites']['horse.read']))){
            $horses=$this->runtime->horses->organisation($reference,$org);
            $scope=static fn($r)=>$site===null||(int)($r['location_id']??0)===$site;
            $horseRows=array_values(array_filter($horses['horses'],$scope));$packages=array_values(array_filter($horses['packages'],$scope));$stays=array_values(array_filter($horses['residencies'],$scope));
            $contacts=$site===null?$horses['contacts']:array_filter($horses['contacts'],fn($c)=>in_array((int)$c['id'],array_map('intval',array_column($horseRows,'contact_id')),true));
            $current=array_filter($stays,static fn($r)=>$r['ends_at']===null);
            $summaries['Livery yard']=[['Horses',count($horseRows),$link('livery',['view'=>'horses'])],['Current residents',count($current),$link('livery',['view'=>'admissions'])],['Customers',count($contacts),$link('livery',['view'=>'customers'])],['Package places',array_sum(array_column($packages,'capacity')),$link('livery',['view'=>'packages'])]];
            if($owner&&!$current){$starts[]=['title'=>'Set up your yard','intro'=>'Start with one horse. You can return to the rest when you are ready.','steps'=>[
                ['Add your yard',!empty($locations),$link('records',['kind'=>'location','view'=>empty($locations)?'new':'list'])],['Create a livery package',!empty($packages),$link('livery',['view'=>empty($packages)?'package-new':'packages'])],['Add your first customer',!empty($contacts),$link('livery',['view'=>empty($contacts)?'customer-new':'customers'])],['Add their horse',!empty($horseRows),$link('livery',['view'=>empty($horseRows)?'horse-new':'horses'])],['Record an arrival',!empty($current),$link('livery',['view'=>'horses'])]]];}
            if($this->runtime->care){$care=$this->runtime->care->workspace($reference,'app',$org,$site);
                foreach($care['dues'] as $due){$state=DueStatus::classify($due,$today);if($state===null){continue;}if($state!=='overdue'&&$state!=='today'){$agenda[]=['date'=>$due['due_date'],'sort'=>$due['due_date'].' 00:00:00','title'=>($due['horse_name']??'Horse').' · '.$due['title'],'summary'=>'Care due · '.Format::date($due['due_date']),'href'=>$link('care',['section'=>'due','kind'=>'due','view'=>'detail','id'=>$due['id']])];continue;}$add(($due['horse_name']??'Horse').' · '.$due['title'],($state==='overdue'?'Overdue · ':'Due today · ').Format::date($due['due_date']).' · '.ucfirst($due['arranger']??'owner').' arranging',$link('care',['section'=>'due','kind'=>'due','view'=>'detail','id'=>$due['id']]),$state==='overdue'?'danger':'warning',$due['due_date']);}
                foreach($care['appointments'] as $a){if($a['status']!=='scheduled'||$a['ends_at']<$now){continue;}$local=EventFields::local($a['starts_at'],$a['timezone']);$agenda[]=['date'=>substr($local,0,10),'sort'=>$a['starts_at'],'title'=>$a['title'],'summary'=>substr($local,11,5).' · '.($a['horse_name']??'').' · Appointment','href'=>$link('care',['section'=>'appointments','kind'=>'appointment','view'=>'detail','id'=>$a['id']])];}
                foreach($care['shifts']??[] as $shift){if(($shift['status']??'')!=='scheduled'||$shift['ends_at']<$now){continue;}$local=EventFields::local($shift['starts_at'],$shift['timezone']);$agenda[]=['date'=>substr($local,0,10),'sort'=>$shift['starts_at'],'title'=>$shift['title'],'summary'=>substr($local,11,5).' · Staff rota','href'=>$link('care',['section'=>'rota','kind'=>'shift','view'=>'detail','id'=>$shift['id']])];}
            }
            if($this->runtime->records&&$owner){try{$requests=$this->runtime->records->admissionChoices($reference,'app',$org);foreach($requests['requests']??[] as $request){if(!in_array($request['state']??'', ['pending','consented'],true)||($site!==null&&(int)($request['location_id']??0)!==$site)){continue;}$add('Arrival request',$request['horse']??'Review the requested arrival',$link('records',['kind'=>'admission','view'=>'detail','request'=>$request['id']]),'warning');}}catch(\DomainException){}}
        }
        $events=new EventQueries(new EventService($booking));$auth=['reference'=>$reference,'surface'=>'app'];$eventRows=[];
        try{$club=$events->workspace($auth,$org,['location'=>$site]);$eventRows=$club['events'];}catch(\DomainException){}
        $future=array_values(array_filter($eventRows,static fn($e)=>in_array($e['status'],['draft','published'],true)&&($e['operational_status']??'active')==='active'&&$e['ends_at']>=$now));usort($future,static fn($a,$b)=>[$a['starts_at'],$a['id']]<=>[$b['starts_at'],$b['id']]);
        foreach($future as $e){$local=EventFields::local($e['starts_at'],$e['timezone']);$href=$link('events',['section'=>'events','view'=>$e['kind']==='competition'?'workspace':'detail','id'=>$e['id']]);$agenda[]=['date'=>substr($local,0,10),'sort'=>$e['starts_at'],'title'=>$e['title'],'summary'=>substr($local,11,5).' · '.$e['venue_name'],'href'=>$href];if($nextShow===null&&$e['kind']==='competition'){$nextShow=$e+['href'=>$href];}}
        if(in_array('club',$shell['types'],true)&&$club){
            if($owner){$active=array_values(array_filter($club['members'],static fn($m)=>($m['status']??'')==='active'&&$m['starts_on']<=$today&&$m['ends_on']>=$today));$end=(new \DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');$renewals=array_values(array_filter($active,static fn($m)=>$m['ends_on']<=$end));
                $summaries['Membership']=[['Members',count($active),$link('events',['section'=>'members'])],['Renewals within 30 days',count($renewals),$link('events',['section'=>'members','renewals'=>'1'])],['Teams',count($club['teams']),$link('events',['section'=>'teams'])]];
                foreach($club['members'] as $m){if(($m['status']??'')==='pending'){$add($m['member_name'],'Membership application',$link('events',['section'=>'members','view'=>'detail','id'=>$m['id']]),'warning');}}
                foreach($renewals as $m){$add($m['member_name'],'Membership renewal · '.Format::date($m['ends_on']),$link('events',['section'=>'members','view'=>'detail','id'=>$m['id']]),'neutral',$m['ends_on']);}
                if(!$club['members']&&!$eventRows){$starts[]=['title'=>'Start your riding club','intro'=>'Begin with members or plan an event. A club can use a different hired venue for each activity.','steps'=>[['Create a membership type',!empty($club['types']),$link('events',['section'=>'types','view'=>'new'])],['Add your first member',false,$link('events',['section'=>'members','view'=>'new'])],['Plan your first event',false,$link('events',['section'=>'events','view'=>'new'])]]];}
            }
        }
        if($owner||!empty($shell['sites']['facility.manage'])){
            $hire=$booking->workspace($auth,$org,null,['location'=>$site,'from'=>$today]);$facilities=array_values(array_filter($hire['facilities'],fn($f)=>in_array((int)$f['location_id'],$shell['sites']['facility.manage'],true)&&($site===null||(int)$f['location_id']===$site)));
            $requests=$booking->workspace($auth,$org,null,['location'=>$site,'status'=>'pending','from'=>$today]);foreach($requests['bookings'] as $r){if($r['ends_at']<$now){continue;}$add($r['snapshot']['facility']['name'].' · '.$r['snapshot']['name'],Format::dateTime($r['starts_at'],$r['timezone']).' · '.Format::gbp((int)$r['total_pence']).' · Awaiting approval',$link('bookings',['view'=>'detail','id'=>$r['id']]),'warning');}
            foreach($hire['bookings'] as $r){if($r['status']!=='confirmed'||$r['ends_at']<$now){continue;}$local=EventFields::local($r['starts_at'],$r['timezone']);$agenda[]=['date'=>substr($local,0,10),'sort'=>$r['starts_at'],'title'=>$r['snapshot']['facility']['name'],'summary'=>substr($local,11,5).' · '.$r['snapshot']['name'].' · Confirmed','href'=>$link('bookings',['view'=>'detail','id'=>$r['id']])];}
            $configuredRules=array_filter($hire['rules'],fn($r)=>$r['active']&&($r['until_date']===null||$r['until_date']>=$today)&&in_array((int)$r['facility_id'],array_map('intval',array_column($facilities,'id')),true));if(in_array('venue',$shell['types'],true)&&$owner&&!$configuredRules){$starts[]=['title'=>'Set up your venue','intro'=>'Start with one facility. It stays private until you choose to open for hire.','steps'=>[['Confirm your location',!empty($locations),$link('records',['kind'=>'location','view'=>empty($locations)?'new':'list'])],['Add a facility',!empty($facilities),$link('records',['kind'=>'facility','view'=>empty($facilities)?'new':'list'])],['Set availability',!empty($configuredRules),$link('bookings',['view'=>'rule'])],['Set a hire price',!empty($hire['rules']),$link('bookings',['view'=>'rules'])]]];}
        }
        usort($attention,static fn($a,$b)=>[match($a['kind']){'danger'=>0,'warning'=>1,default=>2},$a['date']??'', $a['title']]<=>[match($b['kind']){'danger'=>0,'warning'=>1,default=>2},$b['date']??'',$b['title']]);
        if($site===null){$key=static function(string $href):string{$q=[];parse_str(parse_url($href,PHP_URL_QUERY)??'',$q);return (parse_url($href,PHP_URL_PATH)??'').'|'.($q['section']??'').'|'.($q['kind']??'').'|'.($q['id']??'');};$seen=[];foreach([...$attention,...$agenda] as $r){$seen[$key($r['href'])]=true;}foreach($legacy['upcoming']??[] as $r){if(isset($seen[$key($r['href'])])){continue;}$agenda[]=['date'=>substr($r['sort'],0,10),'sort'=>$r['sort'],'title'=>$r['label'],'summary'=>$r['when'],'href'=>$r['href']];$seen[$key($r['href'])]=true;}}
        usort($agenda,static fn($a,$b)=>[$a['sort'],$a['title']]<=>[$b['sort'],$b['title']]);
        return compact('now','locations','site','owner','today','attention','agenda','summaries','starts','nextShow','facilities','hire','club');
    }
}