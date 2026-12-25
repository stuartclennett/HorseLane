<?php
declare(strict_types=1);

namespace HorseLane\Http;

use DomainException;
use HorseLane\Core\Config;
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Security\{Csrf,RateLimiter,Session};
use HorseLane\View\Renderer;
use InvalidArgumentException;

final readonly class AccountPortal
{
    public function __construct(private Config $config,private Renderer $view,private IdentityRuntime $runtime) {}

    public function handle(Request $request,string $surface,string $host,array &$session): Response
    {
        $pages=['getting-started','register','verify','login','home','recovery','reset','settings','password','email','email-confirm','logout','organisations','organisation','dashboard','invitation','horses','livery','records','care','bookings','diary','events'];
        $page=substr($request->path,strlen('/account/'));$view=$this->view->with(['developmentPages'=>$this->config->allowsDevelopment($request->peer)]);
        if(!in_array($page,$pages,true)){return new Response('Page unavailable',404);}
        if($page==='dashboard'&&$surface!=='app'){return new Response('Page unavailable',404);}
        if(!in_array($request->method,['GET','HEAD','POST'],true)){return new Response('Method unavailable',405,['Allow'=>'GET, HEAD, POST']);}
        $identity=$this->runtime->identity;$organisations=$this->runtime->organisations;$csrf=new Csrf();$error=null;$status=200;$fieldErrors=[];
        $postedAction=is_string($request->input['action']??null)?$request->input['action']:'';
        $screens=['list','detail','new','edit','locations','location-new','placement','placement-end','sharing','share-new','arrangement','arrangement-end','shared','invitations','overview','horses','horse-new','horse','horse-edit','packages','package','package-new','package-edit','admissions','admit','residency','transfer','depart','customers','customer','customer-new','customer-edit','customer-invite','associations','association-new','association','association-confirm'];
        $screen=$request->method==='POST'?($request->input['_screen']??'') :($request->query['view']??'');
        $screen=is_string($screen)&&in_array($screen,$screens,true)?$screen:($page==='horses'?'list':'overview');
        $entity=filter_var(($request->method==='POST'?$request->input['_entity']??null:$request->query['id']??null),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$entity=$entity===false?null:$entity;
        $siteFilter=filter_var(($request->method==='POST'?$request->input['_location']??null:$request->query['location']??null),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$siteFilter=$siteFilter===false?null:$siteFilter;
        $packageFilter=filter_var($request->query['package']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$packageFilter=$packageFilter===false?null:$packageFilter;
        if(in_array($postedAction,['rename','rename-facility','confirm','revoke'],true)){
            $recordKey=['rename'=>'location_id','rename-facility'=>'facility_id','confirm'=>'invitation_id','revoke'=>'assignment_id'][$postedAction];
            $record=filter_var($request->input[$recordKey]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($record!==false){$postedAction.='-'.$record;}
        }
        $formRecord=['horse-edit'=>'horse_id','org-horse-edit'=>'horse_id','contact-edit'=>'contact_id','customer-edit'=>'contact_id','customer-invite'=>'contact_id','customer-confirm'=>'invitation_id','place'=>'horse_id','end-place'=>'horse_id','share'=>'horse_id','end-share'=>'share_id','package-update'=>'package_id','depart'=>'residency_id','transfer'=>'residency_id','confirm-horse'=>'link_id'];
        if(isset($formRecord[$postedAction])){$record=filter_var($request->input[$formRecord[$postedAction]]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($record!==false){$postedAction.='-'.$record;}}
        if($request->method==='POST'){
            if(!(new RateLimiter($this->config->privateRoot.'/logs'))->allow('account:'.$this->config->environment.':'.$surface.':'.$request->peer,time(),30,60)){return new Response('Please try again later.',429,['Retry-After'=>'60']);}
            if(!$csrf->valid($session,$request->input['_csrf']??null,time(),$request->origin,$host)){return new Response('Request could not be verified.',403);}
        }
        $reference=is_string($session['identity_reference']??null)?$session['identity_reference']:'';
        $actor=$reference===''?null:$identity->accountForSession($reference,$surface);
        $view=$view->with(['collectionInput'=>$request->query,'theme'=>\HorseLane\Identity\ThemePreference::resolve($actor['theme']??null),'sidebarSessionScope'=>\HorseLane\View\SidebarNavigation::sessionScope($session,$actor)]);
        if($actor!==null&&in_array($page,['register','verify','login'],true)){return new Response('',303,['Location'=>'/index.php/account/'.'home']);}
        $public=in_array($page,['register','verify','login','recovery','reset'],true);
        if(!$public&&$actor===null){
            if($request->method==='GET'&&$page==='bookings'){$return=[];foreach(['organisation','facility','location','id','contact'] as $key){$n=filter_var($request->query[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n!==false){$return[$key]=$n;}}if(in_array($request->query['view']??'', ['list','detail','availability'],true)){$return['view']=$request->query['view'];}if(is_string($request->query['date']??null)&&preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/D',$request->query['date'])){$return['date']=$request->query['date'];}if(is_array($request->query['slots']??null)&&count($request->query['slots'])<=48){$return['slots']=array_values(array_filter($request->query['slots'],static fn($v)=>is_string($v)&&preg_match('/\A[0-9]+:[0-9]+\z/D',$v)));}$session['after_login']=['page'=>'bookings','query'=>$return];}
            if($request->method==='GET'&&$page==='events'){$return=[];foreach(['organisation','id','event'] as $key){$v=filter_var($request->query[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($v!==false){$return[$key]=$v;}}foreach(['section'=>['events','personal','order','teaching','teaching-attendance'],'view'=>['list','detail','enter','edit']] as $key=>$choices){if(in_array($request->query[$key]??null,$choices,true)){$return[$key]=$request->query[$key];}}$session['after_login']=['page'=>'events','query'=>$return];}
            if($request->method==='GET'&&$page==='diary'&&$surface==='my'){$return=[];foreach(['id','horse'] as $key){$n=filter_var($request->query[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n!==false){$return[$key]=$n;}}if(in_array($request->query['view']??'', ['list','detail','new','edit'],true)){$return['view']=$request->query['view'];}$session['after_login']=['page'=>'diary','query'=>$return];}
            if($request->method==='GET'&&$page==='care'){
                $return=[];foreach(['id','organisation','location','horse','participant'] as $key){$n=filter_var($request->query[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n!==false){$return[$key]=$n;}}
                foreach(['kind'=>['record','case','document','due','appointment','shift'],'section'=>['overview','history','documents','cases','due','appointments','calendar','rota','notifications'],'view'=>['list','detail','new','edit','complete']] as $key=>$allowed){if(in_array($request->query[$key]??null,$allowed,true)){$return[$key]=$request->query[$key];}}$session['after_login']=['page'=>'care','query'=>$return];
            }
            if($request->method==='GET'&&$page==='records'){
                $return=[];foreach(['id','organisation','location','request','horse'] as $key){$n=filter_var($request->query[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n!==false){$return[$key]=$n;}}
                foreach(['kind'=>['horse','yard-horse','person','contact','organisation','activity','location','facility','personal-location','provider','venue','admission'],'view'=>['list','detail','new','edit','photo','categories','category-new']] as $key=>$allowed){if(in_array($request->query[$key]??null,$allowed,true)){$return[$key]=$request->query[$key];}}$session['after_login']=['page'=>'records','query'=>$return];
            }
            if($request->method==='GET'&&in_array($page,['horses','livery'],true)){$return=['view'=>$screen];if($entity!==null){$return['id']=$entity;}if($siteFilter!==null){$return['location']=$siteFilter;}if($packageFilter!==null){$return['package']=$packageFilter;}$org=filter_var($request->query['organisation']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($org!==false){$return['organisation']=$org;}if(($request->query['kind']??'')==='link'){$return['kind']='link';}$session['after_login']=['page'=>$page,'query'=>$return];}
            return new Response('',303,['Location'=>'/index.php/account/login']);
        }
        $organisationShell=null;
        if($surface==='app'&&$actor!==null){
            if($page==='home'&&$request->method!=='POST'){$landing=$organisations->landing($reference);return new Response('',303,['Location'=>$landing!==null?'/index.php/account/dashboard?organisation='.$landing:'/index.php/account/organisations']);}
            $requested=$request->method==='POST'?($request->input['organisation']??$request->input['organisation_id']??null):($request->query['organisation']??null);
            $explicit=$requested!==null;$context=filter_var($requested??$session['organisation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($explicit&&$context===false){return new Response('Organisation unavailable.',403);}
            if($context!==false){try{$organisationShell=$organisations->workspace($reference,$context);if((int)($session['organisation_id']??0)!==$context){unset($session['hire_selection'],$session['hire_rule_preview'],$session['event_quote'],$session['event_return'],$session['booking_notice'],$session['event_notice']);}$session['organisation_id']=$context;}catch(DomainException){unset($session['organisation_id']);if($explicit){return new Response('Organisation access is no longer available.',403);}}}
            if($page==='dashboard'&&$organisationShell===null){$landing=$organisations->landing($reference);return new Response('',303,['Location'=>$landing!==null?'/index.php/account/dashboard?organisation='.$landing:'/index.php/account/organisations']);}
            if($organisationShell!==null&&$siteFilter!==null){$allowedSites=array_unique(array_merge(...array_values($organisationShell['sites']?:[[]])));if(in_array($siteFilter,$allowedSites,true)){$organisationShell['selected_location']=$siteFilter;}}$view=$view->with(['organisationShell'=>$organisationShell]);
        }
        if($surface==='my'&&$actor!==null&&!in_array($request->query['view']??'',['media','download','export'],true)){
            $personalRecords=$this->runtime->horses->personal($reference);$choices=array_values(array_column([...$personalRecords['horses'],...$personalRecords['shared']],null,'id'));
            if($page==='diary'&&$this->runtime->diary){$choices=$this->runtime->diary->horses($reference);$ownedMedia=array_column($personalRecords['horses'],'media_id','id');foreach($choices as &$diaryHorse){if(!empty($ownedMedia[$diaryHorse['id']])){$diaryHorse['photo']=\HorseLane\View\Experience::photo((int)$diaryHorse['id']);}}unset($diaryHorse);}
            elseif($page==='care'&&$this->runtime->care){$choices=$this->runtime->care->access()->horses(['surface'=>'my','actor'=>$actor,'org'=>null,'site'=>null]);}
            $selection=['id'=>null,'stale'=>false];$viewMode=$request->query['view']??'list';
            if($request->method==='GET'&&in_array($page,['diary','care','events','bookings'],true)&&in_array($viewMode,['list','new'],true)){
                try{$selection=\HorseLane\View\Experience::selection($session,$viewMode==='list'&&!array_key_exists('horse',$request->query)?['horse'=>'all']+$request->query:$request->query,$choices);}catch(DomainException){return new Response('This horse is not available for this page.',403);}
                $query=$request->query;if(($query['horse']??null)==='all'){unset($query['horse']);}elseif($selection['id']!==null){$query['horse']=$selection['id'];}
                if($page==='diary'&&$viewMode==='new'&&!isset($query['horse'])){$writable=array_values(array_filter($choices,static fn($h)=>$h['can_write']??false));if(count($writable)===1){$query['horse']=$writable[0]['id'];}}
                $request=new Request($request->method,$request->host,$request->path,$request->https,$request->peer,$request->input,$request->origin,$request->contentLength,$query,$request->files);
            }
            $view=$view->with(['personalShell'=>['horses'=>$choices,'selected'=>$selection['id'],'stale'=>$selection['stale']],'developmentPages'=>$this->config->allowsDevelopment($request->peer)]);
        }
        if($page==='getting-started'){if(!in_array($surface,['my','app'],true)){return new Response('Page unavailable',404);}if($request->method==='POST'){return new Response('Method unavailable',405,['Allow'=>'GET, HEAD']);}try{$guide=(new \HorseLane\View\GettingStarted($this->runtime))->load($reference,$surface,$organisationShell?(int)$organisationShell['organisation']['id']:null);}catch(DomainException){return new Response('Getting started is unavailable in this context.',403);}return new Response($view->render('onboarding',['guide'=>$guide,'surface'=>$surface,'actor'=>$actor,'csrf'=>$csrf->token($session,time())]));}
        if($page==='logout'&&$request->method!=='POST'){return new Response('',303,['Location'=>'/index.php/account/settings']);}
        if($page==='bookings'){return (new BookingPortal($this->config,$view,$this->runtime))->handle($request,$surface,$host,$session,$actor);}
        if($page==='events'){return (new EventPortal($this->config,$view,$this->runtime))->handle($request,$surface,$host,$session,$actor);}
        if($page==='diary'){return (new DiaryPortal($this->config,$view,$this->runtime))->handle($request,$surface,$reference,$actor,$session,$csrf->token($session,time()));}
        if($page==='care'){return (new CarePortal($this->config,$view,$this->runtime))->handle($request,$surface,$reference,$actor,$session,$csrf->token($session,time()));}
        if($page==='records'){return (new RecordPortal($this->config,$view,$this->runtime))->handle($request,$surface,$reference,$actor,$session,$csrf->token($session,time()));}
        if($request->method==='GET'&&$surface==='app'&&$page==='livery'&&$screen==='customer-edit'&&$entity!==null){
            $query=['kind'=>'contact','view'=>'edit','id'=>$entity,'organisation'=>$request->query['organisation']??$session['organisation_id']??null];
            $forward=new Request('GET',$request->host,'/account/records',$request->https,$request->peer,[],null,0,$query);
            return (new RecordPortal($this->config,$view,$this->runtime))->handle($forward,$surface,$reference,$actor,$session,$csrf->token($session,time()));
        }
        if($request->method==='GET'&&(($page==='horses'&&in_array($screen,['new','edit'],true))||($page==='livery'&&$screen==='horse-edit'))){
            $query=null;
            if($surface==='my'&&$page==='horses'){if($screen==='new'){$query=['kind'=>'horse','view'=>'new'];}else{foreach($this->runtime->horses->personal($reference)['horses'] as $h){if((int)$h['id']===$entity){$query=['kind'=>'horse','view'=>'edit','id'=>$entity];break;}}}}
            if($surface==='app'&&$page==='livery'){$org=filter_var($request->query['organisation']??$session['organisation_id']??null,FILTER_VALIDATE_INT);if($org){foreach($this->runtime->horses->organisation($reference,$org)['horses'] as $h){if((int)$h['id']===$entity){$query=['kind'=>'yard-horse','view'=>'edit','id'=>$entity,'organisation'=>$org,'location'=>$h['location_id']];break;}}}}
            if($query!==null){$forward=new Request('GET',$request->host,'/account/records',$request->https,$request->peer,[],null,0,$query);return (new RecordPortal($this->config,$view,$this->runtime))->handle($forward,$surface,$reference,$actor,$session,$csrf->token($session,time()));}
        }
        if($request->method==='POST'){
            try{
                $input=$request->input;
                if(in_array($page,['horses','livery'],true)&&in_array($input['action']??null,['horse-add','horse-edit','org-horse','org-horse-edit'],true)){
                    foreach(['name'=>'Stable name','registered_name'=>'Registered name'] as $field=>$label){$raw=$input[$field]??($field==='registered_name'?'':null);if(!is_string($raw)||!mb_check_encoding($raw,'UTF-8')||mb_strlen(trim($raw))>120||($field==='name'&&trim($raw)==='')||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$raw)){throw new FormError($field,$label.($field==='name'?' is required and must be at most 120 characters.':' must be at most 120 valid characters.'));}}
                }
                $value=static function(string $key)use($input,$page,$postedAction):string {
                    if(!is_string($input[$key]??null)){throw new FormError($key,'Complete this field.');}
                    $text=$input[$key];$optional=($page==='organisation'&&($postedAction==='contact'||str_starts_with($postedAction,'contact-edit-'))&&$key==='email')||($page==='horses'&&str_starts_with($postedAction,'share-')&&$key==='email');
                    if($text===''&&!$optional){throw new FormError($key,'Complete this field.');}
                    if($key==='email'&&$text!==''){
                        try{$address=new \HorseLane\Identity\LoginEmail($text);}catch(InvalidArgumentException){throw new FormError($key,'Enter a valid email address.');}
                        if(!str_ends_with($address->key,'.example')){throw new FormError($key,'Use a fictional .example email address for local testing.');}
                    }
                    if($key==='password'&&in_array($page,['register','reset','password'],true)){
                        try{\HorseLane\Identity\Passwords::validate($text);}catch(InvalidArgumentException $e){throw new FormError($key,$e->getMessage());}
                    }
                    return $text;
                };
                $number=static function(string $key)use($input):int {$n=filter_var($input[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n===false){throw new InvalidArgumentException('Choose a valid record.');}return $n;};
                $optional=static fn(string $key):string=>is_string($input[$key]??null)?$input[$key]:'';
                $destination='home';$message='Saved.';$nextScreen=null;$nextEntity=null;$nextOrg=null;$nextKind=null;
                switch($page){
                    case 'settings':
                        if($postedAction!=='theme'){throw new InvalidArgumentException('Choose a settings action.');}
                        $identity->saveThemePreference($reference,$surface,$input['theme']??null);$destination='settings';$message='Theme saved to your account.';break;
                    case 'horses':
                        if($surface!=='my'){throw new DomainException('Use the personal portal for private horses.');}$horses=$this->runtime->horses;$op=$value('action');$destination='horses';
                        switch($op){
                            case 'review-share':case 'review-link':$purpose=$op==='review-share'?'share':'link';$code=$value('code');if($horses->offer($reference,$purpose,$code)===null){throw new FormError('code','Offer unavailable for this verified account.');}$session['horse_offer_'.$purpose]=$code;$nextScreen='invitations';$nextKind=$purpose;$nextEntity=$entity;break;
                            case 'horse-add':$nextEntity=$horses->createPersonal($reference,$value('name'),$value('operation'),$optional('registered_name'));$nextScreen='detail';break;
                            case 'horse-edit':$year=$optional('birth_year');if($year!==''&&!preg_match('/\A[0-9]{4}\z/D',$year)){throw new FormError('birth_year','Enter a four-digit year or leave blank.');}$horses->editPersonal($reference,$number('horse_id'),$value('name'),$optional('breed'),$value('sex'),$year===''?null:(int)$year,$number('version'),$optional('registered_name'));break;
                            case 'location-add':$horses->addPersonalLocation($reference,$value('name'),$value('kind'),$value('operation'));break;
                            case 'place':case 'end-place':$horses->placePersonal($reference,$number('horse_id'),$op==='place'?$number('location_id'):null,$value('operation'));break;
                            case 'share':$horses->share($reference,$number('horse_id'),$value('kind'),$value('party_name'),$value('email'),($input['can_edit']??'')==='1',$value('starts_on'),$optional('ends_on'),$optional('responsibilities'),$request->peer,($input['can_read_care']??'')==='1',($input['can_record_care']??'')==='1');break;
                            case 'accept-share':$code=$optional('code');if($code===''){$code=$session['horse_offer_share']??null;$offer=$horses->offer($reference,'share',$code);if(!$offer||(int)$offer['id']!==$number('offer_id')){throw new InvalidArgumentException('Offer changed or expired; review again.');}}if(($input['consent']??'')!=='1'||!$horses->acceptShare($reference,$code)){throw new InvalidArgumentException('Sharing code unavailable or consent missing.');}unset($session['horse_offer_share']);break;
                            case 'end-share':$horses->endShare($reference,$number('share_id'));break;
                            case 'link-consent':$code=$optional('code');if($code===''){$code=$session['horse_offer_link']??null;$offer=$horses->offer($reference,'link',$code);if(!$offer||(int)$offer['id']!==$number('offer_id')){throw new InvalidArgumentException('Offer changed or expired; review again.');}}if(($input['consent']??'')!=='1'||!$horses->consentLink($reference,$number('horse_id'),$code)){throw new InvalidArgumentException('Association code unavailable or consent missing.');}unset($session['horse_offer_link']);$message='Consent recorded. The organisation owner must confirm; no placement or private access is granted.';break;
                            default:throw new InvalidArgumentException('Choose an available horse action.');
                        }
                        if($nextScreen===null){$nextScreen=match($op){'location-add'=>'locations','share'=>'detail','end-share'=>'sharing','accept-share'=>'shared','link-consent'=>'invitations',default=>'detail'};$nextEntity=isset($input['horse_id'])?$number('horse_id'):$entity;}
                        if($op==='end-share'&&(($input['_screen']??'')==='shared'||($input['_return_shared']??'')==='1')){$nextScreen='shared';$nextEntity=null;}
                        break;
                    case 'livery':
                        if($surface!=='app'){throw new DomainException('Use the organisation portal for livery.');}$horses=$this->runtime->horses;$org=$number('organisation_id');$op=$value('action');$destination='livery';
                        switch($op){
                            case 'org-horse':$contact=filter_var($input['contact_id']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($contact===false){throw new InvalidArgumentException('Choose a customer.');}$nextEntity=$horses->createOrganisationHorse($reference,$org,$number('location_id'),$contact,$optional('customer_name'),$value('name'),$value('operation'),$optional('registered_name'));break;
                            case 'org-horse-edit':$horses->editOrganisationHorse($reference,$org,$number('location_id'),$number('horse_id'),$value('name'),$number('version'),$optional('registered_name'));break;
                            case 'site-add':$organisations->addLocation($reference,$org,$value('name'),$value('timezone'),$value('operation'));break;
                            case 'customer-add':$nextEntity=$organisations->contact($reference,$org,$value('name'),$optional('email'),($input['independent']??'')==='1',$value('operation'));break;
                            case 'customer-edit':$organisations->editContact($reference,$org,$number('contact_id'),$value('name'),$optional('email'),($input['independent']??'')==='1',$value('revision'));break;
                            case 'customer-invite':$organisations->invite($reference,$org,$number('contact_id'),$value('email'),null,null,$request->peer);break;
                            case 'customer-confirm':if(($input['evidence']??'')!=='1'){throw new InvalidArgumentException('Confirm you know this customer.');}$allowed=false;foreach($organisations->view($reference,$org)['invitations'] as $invitation){if((int)$invitation['id']===$number('invitation_id')&&(int)$invitation['contact_id']===$number('contact_id')&&$invitation['role_code']===null){$allowed=true;break;}}if(!$allowed){throw new DomainException('You do not have access to this page.');}$organisations->confirm($reference,$org,$number('invitation_id'));break;
                            case 'package':case 'package-update':$capacity=filter_var($input['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10000]]);if($capacity===false){throw new FormError('capacity','Enter 0 to 10000 places.');}$nextEntity=$horses->package($reference,$org,$number('location_id'),$op==='package'?null:$number('package_id'),$value('name'),$value('price'),$value('frequency'),$optional('included_services'),$capacity,$value('operation'));break;
                            case 'admit':$horses->admit($reference,$org,$number('location_id'),$number('horse_id'),$number('package_id'),$value('operation'));break;
                            case 'depart':foreach($horses->organisation($reference,$org)['residencies'] as $period){if((int)$period['id']===$number('residency_id')){$nextEntity=(int)$period['horse_id'];break;}}$horses->depart($reference,$org,$number('location_id'),$number('residency_id'));break;
                            case 'transfer':if(($input['consent']??'')!=='1'){throw new InvalidArgumentException('Confirm the move and agreed livery terms.');}$scope=$horses->organisation($reference,$org);$target=null;foreach($scope['packages'] as $choice){if((int)$choice['id']===$number('package_id')){$target=(int)$choice['location_id'];break;}}if($target===null){throw new DomainException('You do not have access to this page.');}if(isset($input['target_location_id'])&&$number('target_location_id')!==$target){throw new DomainException('You do not have access to this page.');}foreach($scope['residencies'] as $period){if((int)$period['id']===$number('residency_id')){$nextEntity=(int)$period['horse_id'];break;}}$horses->transfer($reference,$org,$number('location_id'),$number('residency_id'),$target,$number('package_id'),$value('operation'));break;
                            case 'invite-horse':$horses->inviteLink($reference,$org,$number('horse_id'),$value('email'),$request->peer);break;
                            case 'confirm-horse':if(($input['consent']??'')!=='1'){throw new InvalidArgumentException('Confirm that you checked the horse identities and authority.');}$horses->confirmLink($reference,$org,$number('link_id'));break;
                            default:throw new InvalidArgumentException('Choose an available livery action.');
                        }$session['organisation_id']=$org;$nextOrg=$org;
                        $nextScreen=match($op){'org-horse'=>'horse','org-horse-edit'=>'horse','site-add'=>'overview','customer-add','customer-edit','customer-invite','customer-confirm'=>'customer','package'=>'package','package-update'=>'package','admit','depart','transfer'=>'horse','invite-horse','confirm-horse'=>'associations',default=>'overview'};
                        $nextEntity??=match($op){'org-horse-edit','admit'=>$number('horse_id'),'package-update'=>$number('package_id'),'customer-edit','customer-invite','customer-confirm'=>$number('contact_id'),default=>null};break;
                    case 'register':
                        if(($input['age']??'')!=='1'){throw new FormError('age','Confirm that you are at least 16 and registering your own account.');}
                        $session['registration_flow']=$identity->requestRegistration($value('email'),$value('password'),$value('name'),($input['age']??'')==='1',$request->peer);
                        $session['verification_email']=$value('email');
                        $destination='verify';$message='If eligible, a verification code is in the private synthetic mailbox. Continue in this browser.';break;
                    case 'verify':
                        if(!$identity->verifyRegistration($value('email'),$value('code'),$session['registration_flow']??null,$request->peer)){throw new InvalidArgumentException('The code or verification request is unavailable. Request a new code.');}
                        $session['login_email']=$value('email');unset($session['registration_flow'],$session['verification_email']);$destination='login';$message='Email verified. Sign in to your personal account.';break;
                    case 'login':
                        $token=$identity->authenticate($value('email'),$value('password'),$surface,$request->peer);
                        if($token===null){throw new FormError('email','Sign-in unsuccessful. Check your details or try again later.');}
                        $session['identity_reference']=$token;unset($session['login_email']);Session::rotate($session);$destination=$surface==='app'?'organisations':'home';$message=null;
                        $return=$session['after_login']??null;unset($session['after_login']);if($surface!=='app'&&is_array($return)&&in_array($return['page']??null,['horses','livery','records','care','bookings','diary','events'],true)&&is_array($return['query']??null)){$session['account_notice']=$message;return new Response('',303,['Location'=>'/index.php/account/'.$return['page'].'?'.http_build_query($return['query'],'','&',PHP_QUERY_RFC3986)]);}if($surface==='app'){$landing=$organisations->landing($token);unset($session['organisation_id']);if($landing!==null){$session['organisation_id']=$landing;$destination='dashboard';$nextOrg=$landing;}} break;
                    case 'logout':
                        $identity->logout($reference,$surface,($input['everywhere']??'')==='1');$session=[];Session::rotate($session);$destination='login';$message='Signed out as requested.';break;
                    case 'recovery':$identity->requestRecovery($value('email'),$request->peer);$destination='reset';$message='If eligible, a recovery code is in the private synthetic mailbox.';break;
                    case 'reset':
                        if(!$identity->resetPassword($value('email'),$value('code'),$value('password'),$request->peer)){throw new InvalidArgumentException('Recovery code unavailable. Request a new code.');}
                        $session=[];Session::rotate($session);$destination='login';$message='Password reset. Sign in again; previous sessions are revoked.';break;
                    case 'password':
                        if(!$identity->changePassword($reference,$surface,$value('current_password'),$value('password'),$request->peer)){throw new InvalidArgumentException('Credential change could not be verified.');}
                        $session=[];Session::rotate($session);$destination='login';$message='Password changed. Sign in again.';break;
                    case 'email':
                        if(!$identity->requestEmailChange($reference,$surface,$value('email'),$value('current_password'),$request->peer)){throw new InvalidArgumentException('Credential change could not be verified.');}
                        $destination='email-confirm';$message='Check the private synthetic mailbox for the new-address code. Your old login remains current.';break;
                    case 'email-confirm':
                        if(!$identity->confirmEmailChange($reference,$surface,$value('code'),$request->peer,$value('current_password'))){throw new InvalidArgumentException('Email change unavailable. Request a new code.');}
                        $session=[];Session::rotate($session);$destination='login';$message='Email changed. Sign in with the verified address.';break;
                    case 'organisations':
                        if($surface!=='app'){throw new DomainException('Use the organisation portal for this action.');}
                        $session['organisation_id']=$organisations->create($reference,$value('name'),$value('timezone'),$value('type'),$value('operation'));$organisations->workspace($reference,$session['organisation_id']);$destination='dashboard';$nextOrg=$session['organisation_id'];break;
                    case 'organisation':
                        if($surface!=='app'){throw new DomainException('Use the organisation portal for this action.');}
                        $org=$number('organisation_id');$op=$value('action');$destination='organisation';
                        switch($op){
                            case 'select':$organisations->workspace($reference,$org);$destination='dashboard';$nextOrg=$org;break;
                            case 'location':$organisations->addLocation($reference,$org,$value('name'),$value('timezone'),$value('operation'));break;
                            case 'rename':$organisations->renameLocation($reference,$org,$number('location_id'),$value('name'),$number('version'));break;
                            case 'rename-facility':$organisations->renameFacility($reference,$org,$number('facility_id'),$value('name'),$number('version'));break;
                            case 'activity':$organisations->addActivity($reference,$org,$value('type'),$value('name'),$value('operation'));break;
                            case 'facilities':$qty=filter_var($input['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>50]]);if($qty===false){throw new InvalidArgumentException('Choose 0 to 50 facilities.');}$organisations->facilities($reference,$org,$number('location_id'),$value('type'),$qty,$value('operation'));break;
                            case 'associate':$organisations->associate($reference,$org,$number('activity_id'),$number('location_id'));break;
                            case 'contact':$organisations->contact($reference,$org,$value('name'),$value('email'),($input['independent']??'')==='1',$value('operation'));break;
                            case 'contact-edit':$organisations->editContact($reference,$org,$number('contact_id'),$value('name'),$value('email'),($input['independent']??'')==='1',$value('revision'));break;
                            case 'invite':$role=is_string($input['role']??null)?$input['role']:throw new FormError('role','Choose a scope.');$organisations->invite($reference,$org,$number('contact_id'),$value('email'),$role===''?null:$role,$role==='location_manager'?$number('location_id'):null,$request->peer);break;
                            case 'leave':$organisations->leaveStaffAccess($reference,$surface,$org);$destination='organisations';unset($session['organisation_id']);break;
                            case 'confirm':if(($input['evidence']??'')!=='1'){throw new InvalidArgumentException('Confirm the individual through your existing relationship.');}$organisations->confirm($reference,$org,$number('invitation_id'));break;
                            case 'revoke':$organisations->revoke($reference,$org,$number('assignment_id'));break;
                            case 'enable':$organisations->enableActivity($reference,$org,$number('activity_id'));break;
                            default:throw new InvalidArgumentException('Choose an available action.');
                        }
                        if($op!=='leave'){$session['organisation_id']=$org;}break;
                    case 'invitation':
                        if(($input['action']??'')==='review'){
                            $code=$value('code');if($organisations->invitationOffer($reference,$surface,$code)===null){throw new FormError('code','Invitation unavailable or needs review.');}
                            $session['invitation_offer_code']=$code;$destination='invitation';$message='Review the organisation and scope before consenting.';break;
                        }
                        $code=$input['code']??($session['invitation_offer_code']??null);
                        if(($input['action']??'')==='consent'){
                            $offer=$organisations->invitationOffer($reference,$surface,$code);
                            if($offer===null||(int)$offer['id']!==$number('invitation_id')){throw new InvalidArgumentException('Invitation changed or expired. Review its code again.');}
                        }
                        if(!$organisations->consent($reference,$surface,$code,($input['link_consent']??'')==='1',($input['grant_consent']??'')==='1')){throw new InvalidArgumentException('Invitation unavailable or needs review.');}
                        unset($session['invitation_offer_code']);$message='Consent recorded. The organisation must confirm before access is granted.';break;
                    default:throw new InvalidArgumentException('No action is available on this page.');
                }
                $session['account_notice']=$message;$query=[];if($nextScreen!==null){$query['view']=$nextScreen;}if($nextEntity!==null){$query['id']=$nextEntity;}if($nextOrg!==null){$query['organisation']=$nextOrg;}
                if($nextKind!==null){$query['kind']=$nextKind;}
                return new Response('',303,['Location'=>'/index.php/account/'.$destination.($query?'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):'')]);
            }catch(InvalidArgumentException $e){$error=$e->getMessage();if($e instanceof FormError){$fieldErrors[$e->field]=$error;}$status=422;}catch(DomainException $e){$error=(in_array($page,['horses','livery'],true)&&!in_array($e->getMessage(),['Record unavailable.','You do not have access to this page.','Authentication required.'],true))||in_array($e->getMessage(),['Location changed or is unavailable. Reload before retrying.','Facility changed or is unavailable. Reload before retrying.','This activity is not enabled. You can still complete its setup.'],true)?$e->getMessage():'This action is unavailable for your current permissions or record state.';$status=403;}
        }
        $notice=$session['account_notice']??null;unset($session['account_notice']);$data=[];if($page==='organisations'&&$surface==='app'&&$actor!==null){$data['creation_allowance']=$organisations->creationAllowance($reference);}if($page==='dashboard'&&$organisationShell!==null){$data['dashboard']=(new \HorseLane\Organisations\OrganisationDashboard($this->runtime))->load($reference,$organisationShell);$data['tenant']=['organisation'=>$organisationShell['organisation']];try{$data['business_dashboard']=(new \HorseLane\Organisations\BusinessDashboard($this->runtime))->load($reference,$organisationShell,$siteFilter,$data['dashboard']);}catch(DomainException){return new Response('Dashboard unavailable in this location.',403);}}
        if($actor!==null){
            if($surface==='app'||in_array($page,['home','organisations','organisation','livery'],true)){$data['organisations']=$organisations->organisations($reference,$surface);}
            foreach($data['organisations']??[] as $navigationOrganisation){if((int)$navigationOrganisation['id']===(int)($session['organisation_id']??0)){$data['navigation_organisation']=$navigationOrganisation;break;}}
            if($page==='home'){$data['links']=$organisations->personalLinks($reference,$surface);}if($surface==='my'&&($page==='home'||($page==='horses'&&$screen==='detail'&&$entity!==null))){try{$data['personal_overview']=(new \HorseLane\View\PersonalOverview($this->runtime))->load($reference,$page==='horses'?$entity:null);if($page==='horses'){$session['personal_horse']=$entity;}}catch(DomainException){return new Response('<p>You do not have access to this horse.</p><a href="/index.php/account/horses">Back to my horses</a>',403);}}
            if($page==='horses'&&$surface==='my'){$data['horses']=$this->runtime->horses->personal($reference);foreach(['share','link'] as $purpose){if(isset($session['horse_offer_'.$purpose])){$data['horse_offers'][$purpose]=$this->runtime->horses->offer($reference,$purpose,$session['horse_offer_'.$purpose]);}}}
            $contextOrg=filter_var($request->method==='POST'&&$page==='livery'?($request->input['organisation_id']??null):($request->query['organisation']??($session['organisation_id']??null)),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($page==='livery'&&$surface==='app'&&$contextOrg!==false){try{$data['tenant']=$organisations->view($reference,$contextOrg);$data['livery']=$this->runtime->horses->organisation($reference,$contextOrg);}catch(DomainException){$error='Organisation access unavailable.';$status=403;}}
            if($page==='invitation'&&isset($session['invitation_offer_code'])){$data['offer']=$organisations->invitationOffer($reference,$surface,$session['invitation_offer_code']);}
            if($page==='organisation'&&$surface==='app'&&isset($session['organisation_id'])){
                try{$data['tenant']=$organisations->view($reference,(int)$session['organisation_id']);}catch(DomainException){$error='Organisation access is no longer available.';$status=403;}
            }
        }
        if($actor!==null&&$this->runtime->records!==null){
            if($surface==='app'&&$page==='dashboard'&&$organisationShell!==null){try{$orgId=(int)$organisationShell['organisation']['id'];$data['organisation_logo']=$this->runtime->records->detail($reference,'app','organisation',$orgId,$orgId)['media_id'];}catch(DomainException){/* No organisation-profile access: keep the text-only heading. */}}
            if($surface==='my'&&$page==='horses'&&$screen==='detail'){
                foreach($data['horses']['horses']??[] as $horse){if((int)$horse['id']===$entity){$data['horse_providers']=$this->runtime->records->detail($reference,'my','horse',$entity)['provider_contacts'];break;}}
            }
            if($surface==='app'&&$page==='livery'&&isset($data['tenant'])){
                $orgId=(int)$data['tenant']['organisation']['id'];
                try{$data['organisation_logo']=$this->runtime->records->detail($reference,'app','organisation',$orgId,$orgId)['media_id'];}catch(DomainException){/* A scoped operational reader has no organisation-profile authority. */}
                if($screen==='horse'){foreach($data['livery']['horses']??[] as $horse){if((int)$horse['id']===$entity){$data['horse_providers']=$this->runtime->records->detail($reference,'app','yard-horse',$entity,$orgId,(int)$horse['location_id'])['provider_contacts'];break;}}}
            }
        }
        if($request->method==='GET'&&$page==='livery'&&$screen==='customers'){
            try{\HorseLane\View\CollectionFilters::validate($request->query,\HorseLane\View\CustomerCollection::KEYS);}catch(FormError $e){$error=$e->getMessage();$fieldErrors[$e->field]=$error;$status=422;}
        }
        $values=[];foreach(['name','registered_name','email','timezone','type','quantity','location_id','activity_id','contact_id','organisation_id','role','breed','sex','birth_year','kind','party_name','starts_on','ends_on','price','capacity','frequency'] as $key){if(is_string($request->input[$key]??null)&&strlen($request->input[$key])<=512){$values[$key]=$request->input[$key];}}
        if($request->method!=='POST'){$values['email']=$page==='verify'?($session['verification_email']??''):($page==='login'?($session['login_email']??''):'');}
        $kind=$request->method==='POST'?($request->input['_kind']??'share'):($request->query['kind']??'share');$kind=$kind==='link'?'link':'share';
        return new Response($view->render('account',['page'=>$page,'surface'=>$surface,'environment'=>$this->config->environment,'actor'=>$actor,'data'=>$data,'screen'=>$screen,'entity'=>$entity,'siteFilter'=>$siteFilter,'packageFilter'=>$packageFilter,'selectedCustomer'=>filter_var($request->query['customer']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null,'search'=>is_string($request->query['q']??null)?mb_substr(trim($request->query['q']),0,120):'','invitationKind'=>$kind,'error'=>$error,'fieldErrors'=>$fieldErrors,'postedAction'=>$postedAction,'values'=>$values,'notice'=>$notice,'csrf'=>$csrf->token($session,time()),'operation'=>bin2hex(random_bytes(16))]),$status);
    }
}
