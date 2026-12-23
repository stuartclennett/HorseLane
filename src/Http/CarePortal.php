<?php
declare(strict_types=1);
namespace HorseLane\Http;
use HorseLane\Core\Config;
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Care\PrivateDocuments;
use HorseLane\View\Renderer;

/** Entry is after AccountPortal authentication, CSRF, strict Origin and rate limiting. */
final readonly class CarePortal
{
    public function __construct(private Config $config,private Renderer $view,private IdentityRuntime $runtime){}
    public function handle(Request $request,string $surface,string $reference,array $actor,array &$session,string $csrf):Response
    {
        $input=$request->method==='POST'?$request->input:$request->query;
        $num=static fn($v):?int=>filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null;
        $org=$surface==='app'?($num($input['organisation']??null)??$num($session['organisation_id']??null)):null;$site=$num($input['location']??null);$horse=$num($input['horse']??null);$id=$num($input['id']??null);
        $section=$input['section']??'overview';if(!in_array($section,['overview','history','documents','cases','due','appointments','calendar','rota','notifications'],true)){$section='overview';}
        $kind=$input['kind']??match($section){'documents'=>'document','cases'=>'case','due'=>'due','appointments'=>'appointment','rota'=>'shift',default=>'record'};if(!in_array($kind,['record','document','case','due','appointment','shift'],true)){$kind='record';}
        $mode=$input['view']??'list';if(!in_array($mode,['list','detail','new','edit','complete','download'],true)){$mode='list';}
        $filterHorse=$horse;
        $url=static function(array $q=[])use($org,&$site,$filterHorse,$section,$kind,$input):string{return '/index.php/account/care?'.http_build_query(array_filter(array_replace(['organisation'=>$org,'location'=>$site,'horse'=>$filterHorse,'section'=>$section,'kind'=>$kind,'return'=>is_string($input['return']??null)?mb_substr($input['return'],0,2000):null],$q),static fn($v)=>$v!==null&&$v!==''));};
        $care=$this->runtime->care??throw new \RuntimeException('Care service unavailable.');$error=null;$status=200;$row=null;$data=[];$stored=null;
        $files=new PrivateDocuments($this->config->privateRoot.'/care-documents/'.$this->config->environment);
        try{
            if($request->method!=='POST'){\HorseLane\View\CollectionFilters::validate($input,\HorseLane\View\CalendarAgenda::KEYS);foreach(['date','from','to'] as $dateFilter){if(!empty($input[$dateFilter])){try{\HorseLane\Care\CareFields::date($input[$dateFilter],'Filter date');}catch(\InvalidArgumentException $e){throw new FormError($dateFilter,$e->getMessage());}}}}foreach(['q','category','provider','customer','status','arranger'] as $filter){if(isset($input[$filter])&&(!is_string($input[$filter])||strlen($input[$filter])>400)){throw new \InvalidArgumentException('Invalid care filter.');}}
            if($request->method==='POST'&&($input['action']??'')!=='change-category'){
                $action=$input['action']??'save';
                if($action==='notification'){$care->notification($reference,$surface,$org,$site,$input);return new Response('',303,['Location'=>$url(['section'=>'notifications','view'=>null,'id'=>null])]);}
                if($action==='complete'){$appointment=$num($input['appointment']??null);$participant=$num($input['participant']??null);if(!$appointment||!$participant){throw new \InvalidArgumentException('Choose an appointment participant.');}$care->completeParticipant($reference,$surface,$org,$site,$appointment,$participant,$input);return new Response('',303,['Location'=>$url(['section'=>'appointments','kind'=>'appointment','view'=>'detail','id'=>$appointment])]);}
                $revision=(int)($input['revision']??0);if(isset($input['venue_ref'])){if($input['venue_ref']==='text'){$input['venue_kind']='text';unset($input['venue_id']);}elseif(is_string($input['venue_ref'])&&preg_match('/\A(personal|location|external):([1-9][0-9]*)\z/D',$input['venue_ref'],$venueRef)){$input['venue_kind']=$venueRef[1];$input['venue_id']=$venueRef[2];}else{throw new \InvalidArgumentException('Choose a permitted venue or descriptive external place.');}}
                if(in_array($kind,['record','document','case','due'],true)&&$horse===null){throw new \InvalidArgumentException('Choose an authorised horse.');}
                if($kind==='document'&&($request->files['attachment']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){try{$stored=$files->upload($request->files['attachment']);}catch(\InvalidArgumentException $e){throw new FormError('attachment',$e->getMessage());}}
                $id=match($kind){
                    'record'=>$care->saveRecord($reference,$surface,$org,$site,$horse,$id,$revision,$input),
                    'case'=>$care->saveCase($reference,$surface,$org,$site,$horse,$id,$revision,$input),
                    'due'=>$care->saveDue($reference,$surface,$org,$site,$horse,$id,$revision,$input),
                    'document'=>$care->saveDocument($reference,$surface,$org,$site,$horse,$id,$revision,$input,$stored),
                    'appointment'=>$care->saveAppointment($reference,$surface,$org,$site,$id,$revision,$input),
                    'shift'=>$surface==='app'&&$org!==null?$care->saveShift($reference,$org,$site,$id,$revision,$input):throw new \DomainException('Organisation rota required.'),
                };
                $session['account_notice']='Saved.';return new Response('',303,['Location'=>$url(['view'=>'detail','id'=>$id])]);
            }
            if($id!==null){$row=$care->detail($reference,$surface,$org,$site,$kind,$id);if(($revisionView=$num($input['revision_view']??null))!==null){$row=$care->revision($reference,$surface,$org,$site,$kind,$id,$revisionView);}}
            if($mode==='download'&&$kind==='document'&&$row){$path=$files->path($row['storage_id']);if(!is_file($path)||filesize($path)!==(int)$row['byte_size']||!hash_equals($row['sha256'],hash_file('sha256',$path))){throw new \DomainException('Document unavailable.');}$extension=match($row['mime']){'application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png',default=>'webp'};return new Response(file_get_contents($path),200,['Content-Type'=>$row['mime'],'Content-Disposition'=>'attachment; filename="horselane-document-'.$id.'.'.$extension.'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"sandbox; default-src 'none'"]);}
            $data=$care->workspace($reference,$surface,$org,$site,$horse);if($horse===null&&isset($row['identity_root'])){foreach($data['horses'] as $h){if($h['root']===(int)$row['identity_root']){$horse=(int)$h['id'];$data=$care->workspace($reference,$surface,$org,$site,$horse);break;}}}
            if(($mode==='edit'&&(!$row||($row['read_only']??true)))||($mode==='complete'&&(!$row||!array_filter($row['participants']??[],fn($p)=>(int)$p['id']===(int)($input['participant']??0)&&($p['can_complete']??false))))){throw new \DomainException('Editing unavailable in this context.');}
            if($mode==='new'&&!$data['can_write']&&$kind!=='shift'){throw new \DomainException('Choose a permitted horse or location before creating this record.');}
            if($org!==null){$session['organisation_id']=$org;}
        }catch(\InvalidArgumentException $e){$error=$e->getMessage();$fieldErrors=$e instanceof FormError?[$e->field=>$error]:[];$status=422;foreach(['q','category','provider','customer','status','arranger'] as $filter){if(isset($input[$filter])&&!is_string($input[$filter])){unset($input[$filter]);}}}catch(\DomainException $e){$error=$e->getMessage();$status=403;}
        catch(\Throwable $e){if($stored!==null){$files->discard($stored['storage_id']);}throw $e;}
        if($stored!==null&&$error!==null){$files->discard($stored['storage_id']);}
        if($request->method==='POST'&&$error!==null){$mode=($input['action']??'')==='complete'?'complete':($id===null?'new':'edit');if($mode==='complete'){$id=$num($input['appointment']??null);}try{$data=$care->workspace($reference,$surface,$org,$site,$horse);if($id){$row=$care->detail($reference,$surface,$org,$site,$kind,$id);}}catch(\DomainException){}}
        if($this->runtime->bookings&&$surface!=='book'&&$section==='calendar'){try{$safeDate=\HorseLane\Care\CareFields::date($input['date']??\HorseLane\Care\CareFields::today());}catch(\Throwable){$safeDate=\HorseLane\Care\CareFields::today();}$anchor=new \DateTimeImmutable($safeDate);$view=$input['calendar_view']??'month';$from=$view==='month'?$anchor->modify('first day of this month')->modify('monday this week'):($view==='week'?$anchor->modify('monday this week'):$anchor);$to=$from->modify($view==='month'?'+41 days':($view==='week'?'+6 days':'+365 days'));$data['bookings']=$this->runtime->bookings->calendar(['reference'=>$reference,'surface'=>$surface],$org,$site,$from->format('Y-m-d'),$to->format('Y-m-d'),$bookingTruncated);$data['booking_calendar_truncated']=$bookingTruncated;$data['event_calendar']=(new \HorseLane\Events\EventQueries(new \HorseLane\Events\EventService($this->runtime->bookings)))->calendar(['reference'=>$reference,'surface'=>$surface],$org,$site,$from->format('Y-m-d'),$to->format('Y-m-d'));if($surface==='app'&&$org!==null){$hire=$this->runtime->bookings->workspace(['reference'=>$reference,'surface'=>$surface],$org);$data['hire_blocks']=array_values(array_filter($hire['blocks'],fn($b)=>empty($b['participation_order_id'])&&!$this->runtime->bookings->rows('SELECT id FROM organised_events WHERE block_id=?',[$b['id']])));}}
        if($surface==='my'&&$section==='calendar'&&$horse!==null&&$this->runtime->bookings){
            $data['bookings']=[]; // Account facility hires have no horse association in the accepted model.
            $mine=(new \HorseLane\Events\EventQueries(new \HorseLane\Events\EventService($this->runtime->bookings)))->personal(['reference'=>$reference,'surface'=>'my']);$entries=array_column($mine['entries'],null,'id');
            $data['event_calendar']=array_values(array_filter($data['event_calendar']??[],static fn($item)=>$item['kind']==='participation'&&isset($entries[$item['id']])&&(int)($entries[$item['id']]['horse_id']??0)===$horse));
        }
        $notice=$session['account_notice']??null;unset($session['account_notice']);
        return new Response($this->view->render('care',compact('surface','actor','org','site','horse','id','section','kind','mode','row','data','input','url','error','notice','csrf')+['fieldErrors'=>$fieldErrors??[],'values'=>$request->method==='POST'?$input:null]),$status);
    }
}
