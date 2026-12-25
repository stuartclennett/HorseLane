<?php
declare(strict_types=1);
namespace HorseLane\View;
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Events\{EventQueries,EventService};

/** Optional guidance derived from authoritative records; never grants or completes an action. */
final readonly class GettingStarted
{
    public function __construct(private IdentityRuntime $runtime){}
    public function load(string $reference,string $surface,?int $org=null):array
    {
        if($surface==='my'){return $this->personal($reference);}
        if($surface!=='app'){throw new \DomainException('Getting started is unavailable here.');}
        $orgs=$this->runtime->organisations;$allowance=$orgs->creationAllowance($reference);
        if($org===null){return ['title'=>'Welcome to HorseLane','summary'=>'Choose an organisation, or create your own. Your personal account stays separate from its day-to-day work.','steps'=>[],'suggestions'=>[],'organisation'=>null,'allowance'=>$allowance,'dashboard'=>'/index.php/account/organisations'];}
        $shell=$orgs->workspace($reference,$org,false);$owner=$shell['capabilities']['organisation.manage'];
        $base='/index.php/account/';$link=static fn($page,array $q=[])=>$base.$page.'?'.http_build_query(['organisation'=>$org]+$q);$steps=[];$suggestions=[];
        if(!$owner){return ['title'=>'Welcome to '.$shell['organisation']['name'],'summary'=>'Your dashboard and navigation show the work available to you. Ask your organisation owner if you need different access.','steps'=>[],'suggestions'=>[['title'=>'Open your dashboard','text'=>'See upcoming work and actions in your permitted view.','href'=>$link('dashboard')]],'organisation'=>$shell['organisation'],'allowance'=>null,'dashboard'=>$link('dashboard')];}
        $tenant=$orgs->view($reference,$org);$step=static function(string $title,bool $complete,string $href,string $text)use(&$steps){$steps[]=compact('title','complete','href','text');};
        $step('Your organisation',true,$link('records',['kind'=>'organisation','view'=>'edit','id'=>$org]),'Review its name, contact details and optional logo.');
        $step('Choose business activities',(bool)$shell['activities'],$link('records',['kind'=>'activity','view'=>'list']),'Combine livery, a riding club, venue hire and teaching as needed. You can add another activity later.');
        $premises=(bool)array_intersect($shell['types'],['livery','venue']);
        if($premises){$step('Add your location',(bool)$shell['locations'],$link('records',['kind'=>'location','view'=>$shell['locations']?'list':'new']),'Record where you operate. Adding a location does not create a subscription.');$step('Add facilities',(bool)$shell['facilities'],$link('records',['kind'=>'facility','view'=>$shell['locations']?($shell['facilities']?'list':'new'):'list']),'Add a school, stable or other facility at a location. You can return to this later.');}
        $events=null;if(array_intersect($shell['types'],['club','instructor','venue'])){$events=(new EventQueries(new EventService($this->runtime->bookings)))->workspace(['reference'=>$reference,'surface'=>'app'],$org);}
        if(in_array('livery',$shell['types'],true)){
            $horses=$this->runtime->horses->organisation($reference,$org);
            $customers=array_filter($tenant['contacts'],static fn($c)=>in_array('customer',array_map('trim',explode(',',json_decode($c['profile_json']??'{}',true)['roles']??'customer')),true));
            $step('Add your first customer',(bool)$customers,$link('livery',['view'=>$customers?'customers':'customer-new']),'Customers do not need a HorseLane account. Existing account relationships still require consent.');
            $step('Set up a livery package',(bool)$horses['packages'],$link('livery',['view'=>$horses['packages']?'packages':'package-new']),'Choose the location, included services, capacity and agreed price. A zero price is valid.');
            $suggestions[]=['title'=>'Arrange an arrival','text'=>'Reuse an existing HorseLane horse with consent, or add an independent customer’s horse.','href'=>$link('records',['kind'=>'admission'])];
        }
        if(in_array('club',$shell['types'],true)){
            $step('Create a membership type',!empty($events['types']),$link('events',['section'=>'types','view'=>empty($events['types'])?'new':'list']),'Set the membership period and price before adding members.');
            $step('Add your first member',!empty($events['members']),$link('events',['section'=>'members','view'=>empty($events['members'])?'new':'list']),'Use an existing local contact or enter a new member’s details. A club does not need its own premises.');
            $suggestions[]=['title'=>'Plan a show or club event','text'=>'Choose your venue and classes or sessions. Keep it private until you are ready.','href'=>$link('events',['section'=>'events','view'=>'new'])];
        }
        if(in_array('venue',$shell['types'],true)){
            $hire=$this->runtime->bookings->workspace(['reference'=>$reference,'surface'=>'app'],$org);
            $step('Set hire availability',!empty($hire['rules']),$link('bookings',['view'=>'rules']),'Choose a facility, dates, session times and price. Preview conflicts before saving.');
            $suggestions[]=['title'=>'Open for public hire','text'=>'Review your public facility information and booking approval policy before publishing. Guest email verification is separate.','href'=>$link('bookings',['view'=>'policy'])];
        }
        if(in_array('instructor',$shell['types'],true)){
            $step('Add an instructor',!empty($events['instructors']),$link('events',['section'=>'instructors','view'=>empty($events['instructors'])?'new':'list']),'Choose the instructor, disciplines, session length and price.');
            $teaching=array_filter($events['events']??[],static fn($e)=>in_array($e['kind'],['lesson','clinic','group'],true));
            $step('Plan lessons or a clinic',(bool)$teaching,$link('events',['section'=>'events','programme'=>'other','view'=>$teaching?'list':'new']),'Set dates and a venue, then preview available teaching sessions.');
        }
        $suggestions[]=['title'=>'Invite staff when needed','text'=>'Start with an organisation contact, then invite and confirm the right access. An invitation alone gives no access.','href'=>$link('organisation')];
        return ['title'=>'Getting started with '.$shell['organisation']['name'],'summary'=>'Start with the steps that matter to your business. Nothing here blocks your dashboard; saved records keep your place.','steps'=>$steps,'suggestions'=>$suggestions,'organisation'=>$shell['organisation'],'allowance'=>$allowance,'dashboard'=>$link('dashboard')];
    }
    private function personal(string $reference):array
    {
        $records=$this->runtime->records;$person=$records->listing($reference,'my','person')[0]??null;
        $personal=$this->runtime->horses->personal($reference);$horse=$personal['horses'][0]??null;$profile=$person['profile']??[];
        $atHome=false;if($horse){foreach([...($horse['stays']??[]),...($horse['yard_history']??[])] as $stay){if(($stay['ends_at']??null)===null){$atHome=true;}}}
        $horseId=$horse?(int)$horse['id']:null;$horseLink=$horseId?'/index.php/account/records?kind=horse&view=edit&id='.$horseId:'/index.php/account/horses?view=new';
        $steps=[
            ['title'=>'Complete your profile','complete'=>!empty($profile['first_name'])&&!empty($profile['surname']),'href'=>'/index.php/account/records?kind=person&view=edit'.($person?'&id='.(int)$person['id']:''),'text'=>'Add the name and contact details you want to use. Other personal details are optional.'],
            ['title'=>'Add your first horse','complete'=>$horse!==null,'href'=>$horseId?'/index.php/account/horses?view=detail&id='.$horseId:$horseLink,'text'=>'Use their stable name. Registered name and other profile details are optional.'],
            ['title'=>'Add a horse photograph','complete'=>!empty($horse['media_id']),'href'=>$horseLink,'text'=>'Choose a photograph in Edit horse. You can use the application without one.'],
            ['title'=>'Record where your horse is kept','complete'=>$atHome,'href'=>$horseId?'/index.php/account/horses?view=placement&id='.$horseId:'/index.php/account/horses?view=new','text'=>'A private location or non-HorseLane livery yard is welcome. No organisation account or subscription is required.'],
        ];
        $suggestions=[
            ['title'=>'Record care','text'=>'Keep completed care separate from care due. A booked visit does not mean care is complete.','href'=>$horseId?'/index.php/account/care?section=history&kind=record&view=new&horse='.$horseId:$horseLink],
            ['title'=>'Write in your diary','text'=>'Private notes, activities and your own condition and behaviour ratings.','href'=>$horseId?'/index.php/account/diary?view=new&horse='.$horseId:$horseLink],
            ['title'=>'Arrange an appointment','text'=>'Add a visit to your calendar, then record each horse’s outcome afterwards.','href'=>$horseId?'/index.php/account/care?section=appointments&kind=appointment&view=new&horse='.$horseId:$horseLink],
            ['title'=>'Connect with a yard or club','text'=>'Accept an invitation from an organisation you know. Connections and sharing stay optional and need the appropriate agreement.','href'=>'/index.php/account/invitation'],
        ];
        return ['title'=>'Make yourself at home','summary'=>'Your HorseLane account works on its own, wherever your horse lives. Follow any step now and return whenever you like.','steps'=>$steps,'suggestions'=>$suggestions,'organisation'=>null,'allowance'=>null,'dashboard'=>'/index.php/account/home'];
    }
}
