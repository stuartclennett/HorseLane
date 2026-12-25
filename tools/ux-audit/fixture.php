<?php
declare(strict_types=1);
// CLI only. Existing test-scoped credentials; never canonical UAT or development data.
require dirname(__DIR__,2).'/vendor/autoload.php';
use HorseLane\Database\TestTarget;
use HorseLane\Identity\{IdentityService,FileSyntheticDelivery,SyntheticDelivery,IdentityRuntime};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Horses\HorseService;
use HorseLane\Records\CoreRecords;
use HorseLane\Booking\BookingService;
use HorseLane\Care\CareService;
use HorseLane\Diary\DiaryService;
use HorseLane\Events\{EventService,EventQueries,TeachingService};
use HorseLane\Clubs\ClubService;

if(PHP_SAPI!=='cli'){exit(1);}
ini_set('zend.exception_ignore_args','1');
set_exception_handler(static function(Throwable $error):void{fwrite(STDERR,'Audit fixture command failed: '.get_class($error).': '.preg_replace('/[a-f0-9]{32,}/i','[redacted]',$error->getMessage()).PHP_EOL);exit(1);});
$root=dirname(__DIR__,2);$command=$argv[1]??'';
$private=getenv('HORSELANE_AUDIT_PRIVATE')?:getenv('LOCALAPPDATA').'/HorseLane/runtime/ux-audit';
if(!$private||str_contains($private,'://')||!preg_match('~\A[A-Za-z]:[/\\\\]~',$private)){throw new RuntimeException('Absolute private Windows runtime required.');}
if(!is_dir($private)){mkdir($private,0700,true);}
$private=str_replace('\\','/',realpath($private));
if(str_starts_with(strtolower($private).'/',strtolower(str_replace('\\','/',realpath($root))).'/')){throw new RuntimeException('Audit secrets must be outside checkout.');}
$write=static function(string $file,string $bytes):void {if(file_put_contents($file,$bytes,LOCK_EX)===false){throw new RuntimeException('Private write failed.');}};
$json=static fn($v)=>json_encode($v,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
$app=getenv('LOCALAPPDATA').'/HorseLane/application.php';
$stateFile=$private.'/fixtures.private.json';
if($command==='restore'){
    if(!is_file($private.'/routing-state.private.json')){echo "No audit routing active.\n";exit;}
    $s=json_decode(file_get_contents($private.'/routing-state.private.json'),true,16,JSON_THROW_ON_ERROR);
    if(hash_file('sha256',$app)===$s['originalHash']){unlink($private.'/routing-state.private.json');echo "Original routing already restored.\n";exit;}
    if(hash_file('sha256',$app)!==$s['activeHash']){throw new RuntimeException('Routing changed independently; refuse to overwrite. Private backup retained.');}
    $bytes=file_get_contents($private.'/application.original.private.php');
    if(hash('sha256',$bytes)!==$s['originalHash']){throw new RuntimeException('Routing backup mismatch.');}
    $write($app,$bytes);if(hash_file('sha256',$app)!==$s['originalHash']){throw new RuntimeException('Routing recovery verification failed.');}
    unlink($private.'/routing-state.private.json');echo "Original application routing restored and hash verified.\n";exit;
}
$testFile=require $root.'/config/test.local.php';$credentials=TestTarget::load($testFile);
$pdo=$credentials->connect('test');
if($credentials->database!=='horselane_test'||$credentials->port!==3307){throw new RuntimeException('Only designated isolated test database on 3307.');}
require_once __DIR__.'/FixtureStore.php';
if(in_array($command,['park','unpark'],true)){$state=json_decode(file_get_contents($stateFile),true,64,JSON_THROW_ON_ERROR);$store=new AuditFixtureStore($pdo,$private,$state['namespace']);echo $json($command==='park'?$store->park():$store->restore())."\n";exit;}
if($command==='status'){
    $state=json_decode(file_get_contents($stateFile),true,64,JSON_THROW_ON_ERROR);$q=$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key LIKE ?');$q->execute(['audit-'.$state['namespace'].'-%@ux-audit.example']);
    $original=$private.'/application.original.private.php';$result=['routingRestored'=>!is_file($private.'/routing-state.private.json')&&is_file($original)&&hash_file('sha256',$app)===hash_file('sha256',$original),'auditAccountsParked'=>(int)$q->fetchColumn()===0,'schema'=>'horselane_test','port'=>3307];echo $json($result)."\n";exit(in_array(false,$result,true)?1:0);
}
$hosts=['my.horselane.test'=>'my','app.horselane.test'=>'app','admin.horselane.test'=>'admin','book.horselane.test'=>'book'];
$config=['environment'=>'test','development_pages'=>true,'private_root'=>$private,'hosts'=>$hosts,'identity_enabled'=>true,'identity_config'=>$private.'/identity.private.json'];
foreach(['delivery','logs','images','sessions/my','sessions/app','sessions/book','sessions/admin'] as $d){if(!is_dir($private.'/'.$d)){mkdir($private.'/'.$d,0700,true);}}
if(!is_file($private.'/rate.private.key')){$write($private.'/rate.private.key',random_bytes(32));}
$write($private.'/identity.private.json',$json(['database_config'=>$testFile,'rate_key_file'=>$private.'/rate.private.key','delivery_directory'=>$private.'/delivery','organisation_creation_limit'=>100]));
if($command==='activate'){
    if(!is_file($stateFile)||!(json_decode(file_get_contents($stateFile),true)['complete']??false)){throw new RuntimeException('Complete isolated fixture seed required.');}
    if(is_file($private.'/routing-state.private.json')){throw new RuntimeException('Previous audit routing requires explicit recovery first.');}
    $original=file_get_contents($app);$current=require $app;
    if(($current['environment']??'')!=='local'){throw new RuntimeException('Expected original local routing.');}
    $active="<?php\nreturn ".var_export($config,true).";\n";
    $write($private.'/application.original.private.php',$original);
    $write($private.'/routing-state.private.json',$json(['originalHash'=>hash('sha256',$original),'activeHash'=>hash('sha256',$active)]));
    $write($app,$active);echo "Isolated test routing active; manual UAT database not used.\n";exit;
}
if($command==='context'){
    $s=json_decode(file_get_contents($stateFile),true,64,JSON_THROW_ON_ERROR);
    // Pipe to the capture process only. Caller must never log this payload.
    echo $json(['privateRoot'=>$private,'accounts'=>$s['accounts'],'refs'=>$s['refs'],'anchor'=>$s['anchor'],'hosts'=>$hosts,'guest'=>$s['guest']??null]);exit;
}
$transport=new FileSyntheticDelivery($private.'/delivery','test');
$mail=new class($transport) implements SyntheticDelivery {public string $code='';public function __construct(private SyntheticDelivery $inner){}public function send(string $purpose,#[SensitiveParameter]string $email,#[SensitiveParameter]string $code):void{$this->code=$code;$this->inner->send($purpose,$email,$code);}};
$identity=new IdentityService($pdo,$mail,file_get_contents($private.'/rate.private.key'));
if($command==='delivery-code'){
    $recipient=$argv[2]??'';if(!preg_match('/\Aaudit-[a-z0-9-]+@ux-audit\.example\z/D',$recipient)){throw new RuntimeException('Audit recipient only.');}
    $found=[];foreach(glob($private.'/delivery/*.json') as $file){$d=json_decode(file_get_contents($file),true);if(($d['recipient']??'')===$recipient&&($d['purpose']??'')==='booking-guest'){$found[]=$d;}}
    usort($found,static fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));if(!$found){throw new RuntimeException('No synthetic guest delivery.');}echo $found[0]['code'];exit;
}
if($command==='theme'){
    $s=json_decode(file_get_contents($stateFile),true,64,JSON_THROW_ON_ERROR);$a=$s['accounts']['owner'];
    $ref=$identity->authenticate($a['email'],$a['password'],'my','127.0.0.1');$identity->saveThemePreference($ref,'my',$argv[2]??'oak-gold');echo "Isolated audit account theme selected.\n";exit;
}
if($command!=='seed'){throw new RuntimeException('Use seed, context, activate, restore or theme.');}
$s=is_file($stateFile)?json_decode(file_get_contents($stateFile),true,64,JSON_THROW_ON_ERROR):['complete'=>false,'accounts'=>[],'refs'=>[],'anchor'=>date('Y-m-d'),'namespace'=>bin2hex(random_bytes(5))];
(new AuditFixtureStore($pdo,$private,$s['namespace']))->restore();
$save=static function()use(&$s,$write,$json,$stateFile){$write($stateFile,$json($s));};
$s['complete']=false;$save();
$step=static function(string $key,Closure $work)use(&$s,$save){if(!array_key_exists($key,$s['refs'])){$s['refs'][$key]=$work();$save();}return $s['refs'][$key];};
$key=static fn()=>bin2hex(random_bytes(16));$day=static fn(int $n=0)=>(new DateTimeImmutable($s['anchor']))->modify(($n<0?'':'+').$n.' days')->format('Y-m-d');
$orgs=new OrganisationService($pdo,$identity,$mail,null,100);$horses=new HorseService($pdo,$identity,$orgs);$records=new CoreRecords($pdo,$identity,$orgs,$horses);$booking=new BookingService($pdo,$identity);$care=new CareService($pdo,$identity,$orgs);$diary=new DiaryService($pdo,$identity,$orgs);$events=new EventService($booking);$clubs=new ClubService($events);$teaching=new TeachingService($events);$actors=[];
foreach(['owner'=>'Alex Meadow','personal'=>'Olivia Field','single'=>'Sophie Brook','empty'=>'Robin Vale','staff'=>'Jamie Cole','reader'=>'Morgan Reed','carer'=>'Harper Green','new-yard'=>'Taylor Moss','new-club'=>'Rowan Ash','new-venue'=>'Casey Birch',...(basename($private)==='ux-audit-m7-5efg'?['starter'=>'Maya Reed']:[])] as $role=>$name){
    if(!isset($s['accounts'][$role])){
        $email='audit-'.$s['namespace'].'-'.$role.'@ux-audit.example';$password='Audit-only '.bin2hex(random_bytes(12)).' fictional passphrase.';
        $flow=$identity->requestRegistration($email,$password,$name,true,'127.0.0.1');if(!$identity->verifyRegistration($email,$mail->code,$flow,'127.0.0.1')){throw new RuntimeException('Audit registration failed.');}
        $s['accounts'][$role]=['email'=>$email,'password'=>$password,'name'=>$name];$save();
    }
    $a=$s['accounts'][$role];$my=$identity->authenticate($a['email'],$a['password'],'my','127.0.0.1');$appRef=$identity->authenticate($a['email'],$a['password'],'app','127.0.0.1');
    if(!$my||!$appRef){throw new RuntimeException('Isolated audit sign-in failed.');}$actors[$role]=['my'=>$my,'app'=>$appRef,...$identity->accountForSession($my,'my')];
    $identity->saveThemePreference($my,'my','oak-gold');
}
$s['refs']['today']=$s['anchor'];$s['refs']['date']=$day(7);$save();
$owner=$actors['owner'];$personal=$actors['personal'];$auth=['reference'=>$owner['app'],'surface'=>'app'];
$yard=$step('yard',fn()=>$orgs->create($owner['app'],'Willowbrook Equestrian','Europe/London','livery',$key()));
$site=$step('site',fn()=>$orgs->addLocation($owner['app'],$yard,'Orchard Yard','Europe/London',$key()));
$step('site2',fn()=>$orgs->addLocation($owner['app'],$yard,'Meadow Fields','Europe/London',$key()));
$fac=$step('facilities',fn()=>$orgs->facilities($owner['app'],$yard,$site,'outdoor_school',3,$key()));$s['refs']['facility']=$fac[0];$save();
$step('venue-policy',function()use($pdo,$fac,$booking,$auth,$yard,$day){
    foreach($fac as $n=>$id){$pdo->prepare('UPDATE facilities SET name=?,profile_json=? WHERE id=?')->execute([['Outdoor School','Indoor School','Lunging Ring'][$n],json_encode(['access_policy'=>'visitors']),$id]);$booking->saveFacility($auth,$yard,$id,['revision'=>1,'enabled'=>'1','published'=>'1','capacity'=>'6','description'=>'A well-maintained fictional school for private hire.','surface'=>'Sand and fibre']);}
    $booking->savePolicy($auth,$yard,['revision'=>1,'approval'=>'first','hold_hours'=>24,'published'=>'1','terms'=>'Follow the venue instructions and close gates.','cancellation'=>'Contact the venue about cancellation. No online payment is taken.','description'=>'Independent fictional equestrian venue.']);
    foreach($fac as $id){$booking->saveRule($auth,$yard,$id,null,0,['name'=>'Daytime private hire','from_date'=>$day(),'weekdays'=>['1','2','3','4','5','6','7'],'opens'=>'08:00','closes'=>'18:00','duration'=>60,'access'=>'public','price'=>'18.00','active'=>'1']);}return true;
});
$s['refs']['rule']=(int)$pdo->query('SELECT id FROM hire_rules WHERE facility_id='.(int)$fac[0].' ORDER BY id LIMIT 1')->fetchColumn();
foreach(['DIY'=>['45','Feed supplied by the owner'],'Part'=>['95','Daily turnout and morning feed'],'Full'=>['165','Daily care, feed and bedding']] as $name=>[$price,$services]){$step('package-'.strtolower($name),fn()=>$horses->package($owner['app'],$yard,$site,null,$name.' livery',$price,'weekly',$services,12,$key()));}
$s['refs']['package']=$s['refs']['package-diy'];$save();
foreach(['owner'=>['Willow','Bluebell','Chester of the Yorkshire Meadows'],'personal'=>['Bramble','Hazel','Juniper'],'single'=>['Spirit']] as $role=>$names){foreach($names as $n=>$name){$h=$step($role.'-horse-'.$n,fn()=>$horses->createPersonal($actors[$role]['my'],$name,$key(),$n===2?'Chester of Bracken Vale':''));}}
$s['refs']['horse']=$s['refs']['personal-horse-0'];$s['refs']['ownerHorse']=$s['refs']['owner-horse-0'];$s['refs']['singleHorse']=$s['refs']['single-horse-0'];$save();
$step('personalLocation',fn()=>$horses->addPersonalLocation($personal['my'],'Rose Cottage Paddocks','private',$key()));
$step('placement',function()use($horses,$personal,&$s,$key){$horses->placePersonal($personal['my'],$s['refs']['horse'],$s['refs']['personalLocation'],$key());return true;});
$step('provider',fn()=>$records->save($personal['my'],'my','provider',null,null,null,['name'=>'Meadow Equine Vets','roles'=>'vet','contact_email'=>'care@meadow.example'],0));
$step('contact',fn()=>$orgs->contact($owner['app'],$yard,'Olivia Field','olivia@audit-contact.example',true,$key()));
foreach(['DIY','Part','Full'] as $n=>$label){$h=$step('yardHorse'.$n,fn()=>$horses->createOrganisationHorse($owner['app'],$yard,$site,$s['refs']['contact'],'',['Willow','Bluebell','Chester'][$n],$key()));$step('residency'.$n,fn()=>$horses->admit($owner['app'],$yard,$site,$h,$s['refs']['package-'.strtolower($label)],$key()));}
$s['refs']['yardHorse']=$s['refs']['yardHorse0'];$s['refs']['residency']=$s['refs']['residency0'];$save();
foreach(['new-yard'=>'livery','new-club'=>'club','new-venue'=>'venue'] as $role=>$type){$step($role,fn()=>$orgs->create($actors[$role]['app'],['livery'=>'New Meadow Yard','club'=>'New Meadow Riding Club','venue'=>'New Meadow Venue'][$type],'Europe/London',$type,$key()));}
$club=$step('club',fn()=>$orgs->create($owner['app'],'Bracken Vale Riding Club','Europe/London','club',$key()));
$step('club-settings',function()use($clubs,$auth,$club){$clubs->settings($auth,$club,true);return true;});
$step('membershipType',fn()=>$clubs->saveType($auth,$club,null,['name'=>'Adult riding member','frequency'=>'annual','price'=>'35','active'=>'1','description'=>'Annual riding-club membership.']));
$step('clubContact',fn()=>$orgs->contact($owner['app'],$club,'Olivia Field','olivia.member@audit.example',true,$key()));
$step('membership',fn()=>$clubs->saveMembership($auth,$club,null,['contact_id'=>$s['refs']['clubContact'],'type_id'=>$s['refs']['membershipType'],'starts_on'=>$day(-30),'ends_on'=>$day(335),'status'=>'active']));
$step('team',fn()=>$clubs->saveTeam($auth,$club,null,['name'=>'Bracken Vale Riding Team','description'=>'Local friendly competitions.','starts_on'=>$day(-30),'active'=>'1']));
$step('venue',fn()=>$records->save($owner['app'],'app','venue',null,$club,null,['name'=>'Willowbrook Equestrian','notes'=>'External venue arranged directly with the operator.'],0));
$eventInput=static fn(string $title,string $kind,string $date)=>['title'=>$title,'kind'=>$kind,'venue_name'=>'Willowbrook Equestrian','venue_confirmed'=>'1','starts_at'=>$date.'T09:00','ends_at'=>$date.'T17:00','opens_at'=>$day(-2).'T00:00','closes_at'=>$day(6).'T18:00','status'=>'published','visibility'=>'public','eligibility'=>'open','terms'=>'Follow the steward instructions. Confirmation is not payment.','hire_price'=>'0'];
$event=$step('event',fn()=>$events->saveEvent($auth,$club,null,$eventInput('Bracken Vale Friendly Show','competition',$day(7))+['external_venue_id'=>$s['refs']['venue']]));
foreach([['70 cm show jumping','10:00','11:00'],['90 cm show jumping','11:00','12:00'],['In-hand showing','13:00','14:00']] as $n=>[$name,$from,$to]){$step('class'.$n,fn()=>$events->saveItem($auth,$club,$event,null,['name'=>$name,'discipline'=>$n===2?'showing':'show-jumping','area'=>'Ring '.($n+1),'starts_at'=>$day(7).'T'.$from,'ends_at'=>$day(7).'T'.$to,'price'=>'12','capacity'=>'12','horse_required'=>'1']));}
$s['refs']['class']=$s['refs']['class0'];$save();
$step('order',function()use($events,$personal,$club,&$s){$selections=[['item_id'=>$s['refs']['class'],'horse_name'=>'Bramble','rider_name'=>'Olivia Field','rider_is_booker'=>'1','public_consent'=>'1']];$a=['reference'=>$personal['my'],'surface'=>'my'];$quote=$events->quote($a,$club,$selections,['responsible'=>'1','terms'=>'1']);return $events->enter($a,$club,$selections,['quote_hash'=>$quote['hash'],'operation'=>bin2hex(random_bytes(16)),'responsible'=>'1','terms'=>'1']);});
$s['refs']['entry']=(int)$pdo->query('SELECT id FROM event_entries WHERE order_id='.(int)$s['refs']['order'].' ORDER BY id LIMIT 1')->fetchColumn();$save();
foreach(['owner','personal'] as $role){$a=$actors[$role];$h=$s['refs'][$role==='owner'?'ownerHorse':'horse'];
    $step($role.'-record',fn()=>$care->saveRecord($a['my'],'my',null,null,$h,null,0,['category'=>'farrier','care_date'=>$day(-7),'title'=>'Routine trim','work'=>'Trim','feet'=>'All four']));
    $step($role.'-case',fn()=>$care->saveCase($a['my'],'my',null,null,$h,null,0,['title'=>'Return to steady work','opened_on'=>$day(-10),'status'=>'open','notes'=>'Gradually building a comfortable routine.']));
    $step($role.'-due',fn()=>$care->saveDue($a['my'],'my',null,null,$h,null,0,['category'=>'dental','title'=>'Routine dental check','due_date'=>$day(-3),'status'=>'open']));
    $step($role.'-appointment',fn()=>$care->saveAppointment($a['my'],'my',null,null,null,0,['title'=>'Farrier visit','kind'=>'care','category'=>'farrier','date'=>$day(3),'start_time'=>'10:00','end_time'=>'11:00','horses'=>[(string)$h],'venue_kind'=>'text','venue_name'=>'Rose Cottage Paddocks']));
    $step($role.'-diary',fn()=>$diary->save($a['my'],null,['horse'=>$h,'date'=>$day(-2),'time'=>'16:30','activity'=>'Hacking','body'=>"A quiet hack along the bridleway. Settled well after the first few minutes.\n\nFinished with a relaxed walk and a good groom.",'condition'=>'6','behaviour'=>'8','condition_chosen'=>'1','behaviour_chosen'=>'1','operation'=>bin2hex(random_bytes(16))]));
}
foreach(['record','case','due','appointment','diary'] as $kind){$s['refs'][$kind]=$s['refs']['personal-'.$kind];}$save();
$step('booking',function()use($booking,$personal,$yard,$fac,$day){$a=['reference'=>$personal['my'],'surface'=>'my'];$keys=array_column(array_slice($booking->availability($a,$yard,$fac[0],$day(7))['slots'],0,2),'key');$q=$booking->quote($a,$yard,$fac[0],$day(7),$keys);return $booking->book($a,$yard,$fac[0],$day(7),$keys,$q['hash'],bin2hex(random_bytes(16)));});
$step('block',fn()=>$booking->saveBlock($auth,$yard,null,0,['facilities'=>[(string)$fac[1]],'date'=>$day(7),'end_date'=>$day(7),'start_time'=>'12:00','end_time'=>'13:00','private_reason'=>'School maintenance','active'=>'1']));
$tuition=$step('tuition',fn()=>$orgs->create($owner['app'],'Meadow Equine Tuition','Europe/London','instructor',$key()));
foreach([[$yard,'staff','location_manager',$site],[$yard,'reader','reader',null],[$tuition,'staff','reader',null]] as [$organisation,$role,$grant,$location]){
    $step('assignment-'.$organisation.'-'.$role,function()use($orgs,$owner,$actors,$s,$mail,$pdo,$key,$organisation,$role,$grant,$location){$a=$actors[$role];$contact=$orgs->contact($owner['app'],$organisation,$s['accounts'][$role]['name'],$s['accounts'][$role]['email'],true,$key());$orgs->invite($owner['app'],$organisation,$contact,$s['accounts'][$role]['email'],$grant,$location);if(!$orgs->consent($a['my'],'my',$mail->code,true,true)){throw new RuntimeException('Audit consent failed.');}$q=$pdo->prepare("SELECT id FROM invitations WHERE organisation_id=? AND contact_id=? AND state='consented' ORDER BY id DESC LIMIT 1");$q->execute([$organisation,$contact]);$orgs->confirm($owner['app'],$organisation,(int)$q->fetchColumn());return $contact;});
}
$step('instructor',fn()=>$teaching->saveInstructor($auth,$tuition,null,['name'=>'Jamie Cole','account_id'=>$actors['staff']['account_id'],'active'=>'1','duration'=>45,'price'=>'25','disciplines'=>['dressage'],'description'=>'Steady, encouraging flatwork tuition.']));
$lesson=$step('lesson',fn()=>$events->saveEvent($auth,$tuition,null,$eventInput('Confidence and flatwork lessons','lesson',$day(8))));
$step('lessonItem',fn()=>$events->saveItem($auth,$tuition,$lesson,null,['name'=>'Private flatwork lesson','discipline'=>'dressage','instructor_id'=>$s['refs']['instructor'],'starts_at'=>$day(8).'T10:00','ends_at'=>$day(8).'T10:45','capacity'=>1,'price'=>'25','horse_required'=>'1']));
$step('instructorBlock',fn()=>$teaching->block($auth,$tuition,['instructor_id'=>$s['refs']['instructor'],'starts_at'=>$day(9).'T12:00','ends_at'=>$day(9).'T14:00','reason'=>'Travel between yards','active'=>'1']));
$step('app-provider',fn()=>$records->save($owner['app'],'app','provider',null,$yard,null,['name'=>'Orchard Equine Dental','roles'=>'dentist'],0));
foreach(['record','case','due'] as $kind){$step('yard-'.$kind,fn()=>match($kind){'record'=>$care->saveRecord($owner['app'],'app',$yard,$site,$s['refs']['yardHorse'],null,0,['category'=>'farrier','care_date'=>$day(-7),'title'=>'Routine trim','work'=>'Trim','feet'=>'All four']),'case'=>$care->saveCase($owner['app'],'app',$yard,$site,$s['refs']['yardHorse'],null,0,['title'=>'Settling into a new routine','opened_on'=>$day(-14),'status'=>'open','notes'=>'Observation and steady work.']),'due'=>$care->saveDue($owner['app'],'app',$yard,$site,$s['refs']['yardHorse'],null,0,['category'=>'dental','title'=>'Routine dental check','due_date'=>$day(-3),'status'=>'open'])});}
$step('yard-appointment',fn()=>$care->saveAppointment($owner['app'],'app',$yard,$site,null,0,['title'=>'Yard farrier morning','kind'=>'care','category'=>'farrier','date'=>$day(3),'start_time'=>'09:00','end_time'=>'12:00','horses'=>[(string)$s['refs']['yardHorse']],'venue_kind'=>'text','venue_name'=>'Orchard Yard']));
$s['refs']['participant']=(int)$pdo->query('SELECT id FROM care_participants WHERE appointment_id='.(int)$s['refs']['appointment'].' ORDER BY id LIMIT 1')->fetchColumn();
$s['refs']['yard-participant']=(int)$pdo->query('SELECT id FROM care_participants WHERE appointment_id='.(int)$s['refs']['yard-appointment'].' ORDER BY id LIMIT 1')->fetchColumn();
$s['refs']['activity']=(int)$pdo->query('SELECT id FROM organisation_activities WHERE organisation_id='.(int)$yard.' ORDER BY id LIMIT 1')->fetchColumn();$save();
$step('carer-share',function()use($horses,$personal,$actors,$s,$mail,$day){$horses->share($personal['my'],$s['refs']['horse'],'loan',$s['accounts']['carer']['name'],$s['accounts']['carer']['email'],true,$day(-1),null,'Fictional current care agreement','127.0.0.1',true,true);if(!$horses->acceptShare($actors['carer']['my'],$mail->code)){throw new RuntimeException('Audit loan consent failed.');}return true;});
$step('photo-fixtures',function()use($root,$private,$records,$actors,$s){
    $images=new \HorseLane\Records\PrivateImages($private.'/media/test');
    foreach([['personal','personal-horse-0',800,450],['personal','personal-horse-1',450,800],['owner','owner-horse-0',800,450],['single','singleHorse',450,800]] as [$role,$ref,$w,$h]){
        $im=imagecreatetruecolor($w,$h);$sky=imagecolorallocate($im,220,233,223);imagefill($im,0,0,$sky);$grass=imagecolorallocate($im,97,133,99);imagefilledrectangle($im,0,(int)($h*.58),$w,$h,$grass);$horse=imagecolorallocate($im,88,64,49);imagefilledellipse($im,(int)($w*.48),(int)($h*.55),(int)($w*.48),(int)($h*.25),$horse);imagefilledellipse($im,(int)($w*.75),(int)($h*.4),(int)($w*.13),(int)($h*.15),$horse);foreach([.32,.6] as $x){imagefilledrectangle($im,(int)($w*$x),(int)($h*.56),(int)($w*($x+.04)),(int)($h*.85),$horse);}imagestring($im,5,12,12,'Fictional horse - '.($w>$h?'landscape':'portrait'),imagecolorallocate($im,23,63,45));$file=$private.'/orientation-'.$w.'.png';imagepng($im,$file);$media=$images->decode($file);$records->media($actors[$role]['my'],'my','horse',(int)$s['refs'][$ref],null,null,$media);unset($im);
    }return true;
});
$s['refs']['photoHorse']=$s['refs']['horse'];$save();
foreach(['personal','yard'] as $scope){$step($scope==='personal'?'document':'yard-document',function()use($private,$scope,$care,$personal,$owner,$yard,$site,&$s,$day){$store=new \HorseLane\Care\PrivateDocuments($private.'/care-documents/test');$file=$store->store($private.'/orientation-800.png');return $care->saveDocument($scope==='personal'?$personal['my']:$owner['app'],$scope==='personal'?'my':'app',$scope==='personal'?null:$yard,$scope==='personal'?null:$site,$s['refs'][$scope==='personal'?'horse':'yardHorse'],null,0,['title'=>'Farrier care note','document_date'=>$day(-7),'document_type'=>'other','notes'=>'Fictional care document used only for UI review.'],$file);});}
$step('result',function()use($events,$auth,$club,&$s){$events->saveResult($auth,$club,$s['refs']['entry'],['revision'=>1,'position'=>1,'placing'=>'2nd','result_status'=>'placed','score'=>'Clear round','notes'=>'Calm and consistent.','result_published'=>'1']);return true;});
$s['guest']=['name'=>'Maya Brook','email'=>'audit-'.$s['namespace'].'-guest@ux-audit.example','phone'=>'07700 900123'];$save();
$step('confirmedBooking',function()use($booking,$personal,$yard,$fac,$day,$auth){$a=['reference'=>$personal['my'],'surface'=>'my'];$keys=array_column(array_slice($booking->availability($a,$yard,$fac[0],$day(7))['slots'],4,1),'key');$q=$booking->quote($a,$yard,$fac[0],$day(7),$keys);$id=$booking->book($a,$yard,$fac[0],$day(7),$keys,$q['hash'],bin2hex(random_bytes(16)));$booking->change($auth,$yard,$id,1,'approve');return $id;});
$step('pendingMembership',fn()=>$clubs->application(['reference'=>$actors['single']['my'],'surface'=>'my'],$club,['type_id'=>$s['refs']['membershipType'],'starts_on'=>$day(),'ends_on'=>$day(365),'responsible'=>'1']));
$step('linkedCustomer',function()use($orgs,$owner,$personal,$s,$mail,$pdo,$key,$yard){$contact=$orgs->contact($owner['app'],$yard,$s['accounts']['personal']['name'],$s['accounts']['personal']['email'],true,$key());$orgs->invite($owner['app'],$yard,$contact,$s['accounts']['personal']['email'],null,null);if(!$orgs->consent($personal['my'],'my',$mail->code,true,true)){throw new RuntimeException('Audit customer consent failed.');}$q=$pdo->prepare("SELECT id FROM invitations WHERE organisation_id=? AND contact_id=? AND state='consented' ORDER BY id DESC LIMIT 1");$q->execute([$yard,$contact]);$orgs->confirm($owner['app'],$yard,(int)$q->fetchColumn());return $contact;});
$step('admission',function()use($records,$owner,$personal,$yard,&$s){$id=$records->requestAdmission($owner['app'],'app',$s['refs']['linkedCustomer'],null,$yard);$records->consentAdmission($personal['my'],$id,$s['refs']['horse']);return $id;});
$step('link',function()use($horses,$owner,$personal,$yard,$site,&$s,$mail,$pdo,$key){$h=$horses->createOrganisationHorse($owner['app'],$yard,$site,$s['refs']['contact'],'','Juniper',$key());$horses->inviteLink($owner['app'],$yard,$h,$s['accounts']['personal']['email'],'127.0.0.1');if(!$horses->consentLink($personal['my'],$s['refs']['personal-horse-2'],$mail->code)){throw new RuntimeException('Audit horse link consent failed.');}return (int)$pdo->query('SELECT id FROM horse_links WHERE organisation_horse_id='.(int)$h.' ORDER BY id DESC LIMIT 1')->fetchColumn();});
$s['refs']['share']=(int)$pdo->query('SELECT id FROM horse_shares WHERE horse_id='.(int)$s['refs']['horse'].' ORDER BY id DESC LIMIT 1')->fetchColumn();$save();
$guestService=new \HorseLane\Booking\GuestAccess($booking,$mail,new \HorseLane\Identity\Throttle($pdo,file_get_contents($private.'/rate.private.key')));
foreach([$yard=>'guestBooking',$club=>'guestOrder'] as $organisation=>$ref){$step($ref,function()use($guestService,$booking,$events,$organisation,$ref,&$s,$mail,$fac,$day){$challenge=$guestService->request($organisation,$s['guest']+['responsible'=>'1'],'127.0.0.1');$token=$guestService->verify($organisation,$challenge,$mail->code,'127.0.0.1');if(!$token){throw new RuntimeException('Audit guest verification failed.');}$a=['guest'=>$token];if($ref==='guestBooking'){$keys=array_column(array_slice($booking->availability($a,$organisation,$fac[0],$day(7))['slots'],7,1),'key');$q=$booking->quote($a,$organisation,$fac[0],$day(7),$keys);return $booking->book($a,$organisation,$fac[0],$day(7),$keys,$q['hash'],bin2hex(random_bytes(16)));}$choices=[['item_id'=>$s['refs']['class'],'horse_name'=>'Hazel','rider_name'=>$s['guest']['name'],'rider_is_booker'=>'1','public_consent'=>'1']];$i=['responsible'=>'1','terms'=>'1'];$q=$events->quote($a,$organisation,$choices,$i);return $events->enter($a,$organisation,$choices,$i+['quote_hash'=>$q['hash'],'operation'=>bin2hex(random_bytes(16))]);});}
$s['refs']['guestEntry']=(int)$pdo->query('SELECT id FROM event_entries WHERE order_id='.(int)$s['refs']['guestOrder'].' ORDER BY id LIMIT 1')->fetchColumn();
$step('lessonOrder',function()use($events,$personal,$tuition,&$s){$selections=[['item_id'=>$s['refs']['lessonItem'],'horse_name'=>'Bramble','rider_name'=>'Olivia Field','rider_is_booker'=>'1']];$a=['reference'=>$personal['my'],'surface'=>'my'];$i=['responsible'=>'1','terms'=>'1'];$quote=$events->quote($a,$tuition,$selections,$i);return $events->enter($a,$tuition,$selections,$i+['quote_hash'=>$quote['hash'],'operation'=>bin2hex(random_bytes(16))]);});
$s['refs']['lessonEntry']=(int)$pdo->query('SELECT id FROM event_entries WHERE order_id='.(int)$s['refs']['lessonOrder'].' ORDER BY id LIMIT 1')->fetchColumn();
$step('yard-shift',fn()=>$care->saveShift($owner['app'],$yard,$site,null,0,['account_id'=>$actors['staff']['account_id'],'title'=>'Morning yard care','date'=>$day(1),'start_time'=>'07:00','end_time'=>'11:00','status'=>'scheduled']));
// M7.5C-only additive cases. Other audit namespaces and every prior package remain unchanged.
if(in_array(basename($private),['ux-audit-m7-5c','ux-audit-m7-5d','ux-audit-m7-5efg'],true)){
    foreach([1=>['Wren',$site],2=>['Basil',$s['refs']['site2']]] as $n=>[$horseName,$location]){
        $contact=$step('m75c-contact-'.$n,function()use($orgs,$records,$owner,$yard,$n,$pdo){$id=$orgs->contact($owner['app'],$yard,'Olivia Field','olivia.'.$n.'@audit-contact.example',false,bin2hex(random_bytes(16)));$revision=(int)$pdo->query('SELECT profile_revision FROM contacts WHERE id='.(int)$id)->fetchColumn();$records->save($owner['app'],'app','contact',$id,$yard,null,['name'=>'Olivia Field','first_name'=>'Olivia','surname'=>'Field','email'=>'olivia.'.$n.'@audit-contact.example','telephone'=>'07700 90051'.$n,'roles'=>'customer'],$revision);return $id;});
        $step('m75c-horse-'.$n,fn()=>$horses->createOrganisationHorse($owner['app'],$yard,$location,$contact,'',$horseName,bin2hex(random_bytes(16))));
    }
    $otherFacility=$step('m75c-facility',function()use($orgs,$owner,$yard,$s,$booking,$pdo,$auth,$day){$id=$orgs->facilities($owner['app'],$yard,$s['refs']['site2'],'outdoor_school',1,bin2hex(random_bytes(16)))[0];$pdo->prepare('UPDATE facilities SET name=?,profile_json=? WHERE id=?')->execute(['Meadow School',json_encode(['access_policy'=>'visitors']),$id]);$booking->saveFacility($auth,$yard,$id,['revision'=>1,'enabled'=>'1','published'=>'1','description'=>'A fictional school in the second permitted location.']);$booking->saveRule($auth,$yard,$id,null,0,['name'=>'Daytime hire','from_date'=>$day(),'weekdays'=>['1','2','3','4','5','6','7'],'opens'=>'08:00','closes'=>'18:00','duration'=>60,'access'=>'public','price'=>'24.00','active'=>'1']);return $id;});
    foreach(['m75c-pending-booking'=>0,'m75c-approval-booking'=>1] as $keyName=>$offset){$step($keyName,function()use($booking,$actors,$yard,$otherFacility,$day,$offset){$a=['reference'=>$actors['carer']['my'],'surface'=>'my'];$slots=$booking->availability($a,$yard,$otherFacility,$day(7))['slots'];$keys=[$slots[$offset]['key']];$q=$booking->quote($a,$yard,$otherFacility,$day(7),$keys);return $booking->book($a,$yard,$otherFacility,$day(7),$keys,$q['hash'],bin2hex(random_bytes(16)));});}
}

// D-only additive scenarios; no canonical accounts or earlier audit namespaces are altered.
if(in_array(basename($private),['ux-audit-m7-5d','ux-audit-m7-5efg'],true)){$s['refs']['planner-date']=$day(3);$save();
    $step('m75d-mixed-activities',function()use($orgs,$owner,$yard,$key){foreach(['club'=>'Riding club','venue'=>'Facility hire','instructor'=>'Tuition'] as $type=>$name){$orgs->addActivity($owner['app'],$yard,$type,$name,$key());}return true;});
    $venueOrg=$step('venue-org',fn()=>$orgs->create($owner['app'],'Willowbrook Facilities','Europe/London','venue',$key()));
    $venueSite=$step('venue-site',fn()=>$orgs->addLocation($owner['app'],$venueOrg,'Oak Meadow','Europe/London',$key()));
    $venueFacilities=$step('venue-facilities',fn()=>$orgs->facilities($owner['app'],$venueOrg,$venueSite,'outdoor_school',2,$key()));$s['refs']['venue-facility']=$venueFacilities[0];$save();
    $step('m75d-venue-settings',function()use($pdo,$booking,$auth,$venueOrg,$venueFacilities,$day){foreach($venueFacilities as $n=>$id){$pdo->prepare('UPDATE facilities SET name=?,profile_json=? WHERE id=?')->execute([['Oak School','Meadow School'][$n],json_encode(['access_policy'=>'visitors','capacity'=>6]),$id]);$booking->saveFacility($auth,$venueOrg,$id,['revision'=>1,'enabled'=>'1','published'=>'1','description'=>'Fictional venue for planner review.']);$booking->saveRule($auth,$venueOrg,$id,null,0,['name'=>'Daytime hire','from_date'=>$day(),'weekdays'=>['1','2','3','4','5','6','7'],'opens'=>'08:00','closes'=>'20:00','duration'=>$n===0?30:60,'access'=>'public','price'=>$n===0?'18.00':'24.00','active'=>'1']);}$booking->savePolicy($auth,$venueOrg,['revision'=>1,'approval'=>'all','hold_hours'=>24,'published'=>'1','terms'=>'Synthetic venue terms','cancellation'=>'Contact the venue.']);return true;});
    foreach(['m75d-confirmed'=>0,'m75d-pending'=>2,'m75d-review'=>4] as $ref=>$offset){$step($ref,function()use($booking,$personal,$auth,$venueOrg,$venueFacilities,$day,$offset){$actor=['reference'=>$personal['my'],'surface'=>'my'];$slots=$booking->availability($actor,$venueOrg,$venueFacilities[0],$day(3))['slots'];$keys=array_column(array_slice($slots,$offset,$offset===0?2:1),'key');$q=$booking->quote($actor,$venueOrg,$venueFacilities[0],$day(3),$keys);$id=$booking->book($actor,$venueOrg,$venueFacilities[0],$day(3),$keys,$q['hash'],bin2hex(random_bytes(16)));if($offset===0){$booking->change($auth,$venueOrg,$id,1,'approve');}return $id;});}
    $step('m75d-maintenance',fn()=>$booking->saveBlock($auth,$venueOrg,null,0,['facilities'=>[(string)$venueFacilities[0]],'date'=>$day(3),'end_date'=>$day(3),'start_time'=>'14:00','end_time'=>'14:30','private_reason'=>'Fictional levelling','active'=>'1']));
    $external=$step('m75d-external-event',fn()=>$care->saveAppointment($owner['app'],'app',$venueOrg,$venueSite,null,0,['title'=>'Visiting club practice','event_kind'=>'event','category'=>'other','date'=>$day(3),'start_time'=>'12:00','end_time'=>'13:00','horses'=>[],'venue_kind'=>'text','venue_name'=>'Oak Meadow','visibility'=>'operational']));
    $step('m75d-info-publication',fn()=>$booking->publishEvent($auth,$venueOrg,null,0,['event_id'=>$external,'location'=>$venueSite,'public_title'=>'Visiting club practice','public_description'=>'Informational event; no facility is reserved.','active'=>'1']));
    $secondClass=$step('m75d-class',fn()=>$events->saveItem($auth,$club,$event,null,['name'=>'In-hand newcomers','discipline'=>'showing','area'=>'Meadow Ring','starts_at'=>$day(7).'T10:00','ends_at'=>$day(7).'T11:00','price'=>'12','capacity'=>'8','horse_required'=>'1']));
    $step('m75d-entries',function()use($events,$personal,$club,$s){$actor=['reference'=>$personal['my'],'surface'=>'my'];$selections=[];foreach(['Willow','Bramble'] as $horse){$selections[]=['item_id'=>$s['refs']['class'],'horse_name'=>$horse,'rider_name'=>'Nina Ward','public_consent'=>'1'];}$in=['responsible'=>'1','terms'=>'1'];$q=$events->quote($actor,$club,$selections,$in);return $events->enter($actor,$club,$selections,$in+['quote_hash'=>$q['hash'],'operation'=>bin2hex(random_bytes(16))]);});
}

$s['complete']=true;$save();echo "Isolated audit fixture dataset ready; no manual UAT records changed.\n";
