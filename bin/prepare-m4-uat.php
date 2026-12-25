<?php
declare(strict_types=1);
// Additive fictional local fixtures. Existing M2/M3 and owner-created records are never reset.
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
use HorseLane\Identity\{IdentityService,FileSyntheticDelivery,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Horses\HorseService;
use HorseLane\Records\CoreRecords;
use HorseLane\Support\Html as H;
require dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/support/LegacyUatGuard.php';
LegacyUatGuard::check(\HorseLane\Core\Config::load(dirname(__DIR__))->privateRoot);
try{
    if(PHP_SAPI!=='cli'||!in_array('--create',$argv,true)){throw new RuntimeException('Use --create for additive local fixtures.');}
    $config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException('Local development only.');}
    $path=$config->privateRoot.'/m4-uat.private.json';if(is_file($path)){echo "M4 private fixtures already exist; preserved without changes.\n";exit(0);}
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$credential=Credentials::fromFile($settings['database_config']);if($credential->database!=='horselane_dev'||$credential->port!==3307){throw new RuntimeException('Development target rejected.');}$pdo=$credential->connect('runtime');
    $mail=new class(new FileSyntheticDelivery($settings['delivery_directory'],'local')) implements SyntheticDelivery {
        public array $codes=[];public function __construct(private SyntheticDelivery $delivery){}public function send(string $purpose,#[SensitiveParameter]string $email,#[SensitiveParameter]string $code):void{$this->delivery->send($purpose,$email,$code);$this->codes[$purpose.'|'.$email]=$code;}
    };
    $identity=new IdentityService($pdo,$mail,file_get_contents($settings['rate_key_file']));$organisations=new OrganisationService($pdo,$identity,$mail);$horses=new HorseService($pdo,$identity,$organisations);$records=new CoreRecords($pdo,$identity,$organisations,$horses);$key=static fn():string=>bin2hex(random_bytes(16));
    $fixture=['state'=>'creating','accounts'=>[],'records'=>[]];
    foreach(['yard'=>['Rachel Bennett','rachel@m4-uat.example'],'personal'=>['Lucy Hart','lucy@m4-uat.example']] as $role=>[$name,$email]){$fixture['accounts'][$role]=['name'=>$name,'email'=>$email,'password'=>'HorseLane '.bin2hex(random_bytes(14))];}
    file_put_contents($path,json_encode($fixture,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),LOCK_EX);
    $sessions=[];
    foreach($fixture['accounts'] as $role=>$a){$flow=$identity->requestRegistration($a['email'],$a['password'],$a['name'],true,'127.0.0.1');if(!$identity->verifyRegistration($a['email'],$mail->codes['registration|'.$a['email']]??null,$flow,'127.0.0.1')){throw new RuntimeException('Synthetic registration failed.');}foreach(['my','app'] as $surface){$sessions[$role][$surface]=$identity->authenticate($a['email'],$a['password'],$surface,'127.0.0.1');if(!is_string($sessions[$role][$surface])){throw new RuntimeException('Synthetic login failed.');}}}
    $yard=$sessions['yard']['app'];$personal=$sessions['personal']['my'];
    $org=$organisations->create($yard,'Willowbrook Equestrian','Europe/London','livery',$key());$site=$organisations->addLocation($yard,$org,'Orchard Yard','Europe/London',$key());$south=$organisations->addLocation($yard,$org,'Meadow Yard','Europe/London',$key());
    $records->save($yard,'app','organisation',$org,$org,null,['name'=>'Willowbrook Equestrian','description'=>'Fictional family-run livery yard','telephone'=>'01632 960100','country'=>'United Kingdom'],1);
    $records->save($yard,'app','location',$site,$org,$site,['name'=>'Orchard Yard','directions'=>'Turn beside the old mill.','emergency_access'=>'Keep the main gate clear.','postcode'=>'AB1 2CD','country'=>'United Kingdom'],1);
    $facility=$records->save($yard,'app','facility',null,$org,$site,['name'=>'Orchard Outdoor School','facility_location'=>(string)$site,'facility_type'=>'outdoor_school','dimensions'=>'40 m × 20 m','surface'=>'Sand and fibre','access_policy'=>'internal','capacity'=>'6'],0);
    $package=$horses->package($yard,$org,$site,null,'Assisted DIY','95.00','weekly','Stable, grazing and morning turnout',8,$key());$zero=$horses->package($yard,$org,$site,null,'Yard Companions','0.00','monthly','Grazing and daily checks',4,$key());
    $customer=$records->save($yard,'app','contact',null,$org,null,['first_name'=>'Lucy','surname'=>'Hart','roles'=>'customer, rider','email'=>'lucy@m4-uat.example','telephone'=>'01632 960111','customer_status'=>'active','payment_preference'=>'bank_transfer','emergency'=>[['name'=>'Oliver Hart','relationship'=>'Sibling','telephone'=>'01632 960112','priority'=>'1','next_of_kin'=>'1']]],0);
    $organisations->invite($yard,$org,$customer,'lucy@m4-uat.example',null,null);if(!$organisations->consent($personal,'my',$mail->codes['invitation|lucy@m4-uat.example'],true,false)){throw new RuntimeException('Synthetic contact consent failed.');}$invitation=$organisations->view($yard,$org)['invitations'][0];$organisations->confirm($yard,$org,(int)$invitation['id']);
    $localCustomer=$records->save($yard,'app','contact',null,$org,null,['first_name'=>'Nora','surname'=>'Robinson','roles'=>'customer','telephone'=>'01632 960120','customer_status'=>'active'],0);
    $localHorse=$horses->createOrganisationHorse($yard,$org,$site,$localCustomer,'','Rufus',$key(),'Willowbrook Copperfield');$horses->admit($yard,$org,$site,$localHorse,$zero,$key());
    $home=$horses->addPersonalLocation($personal,'Rose Cottage Paddocks','private',$key());$amber=$horses->createPersonal($personal,'Amber',$key(),'Foxglove Golden Amber');$horses->placePersonal($personal,$amber,$home,$key());$pippin=$horses->createPersonal($personal,'Pippin',$key(),'Orchard Pippin');$hazel=$horses->createPersonal($personal,'Hazel',$key());
    $vet=$records->save($personal,'my','provider',null,null,null,['name'=>'Meadow Equine Vets','categories'=>'Vet','telephone'=>'01632 960201','emergency_telephone'=>'01632 960202','account_reference'=>'PRIVATE-LH-01'],0);
    $orgVet=$records->save($yard,'app','provider',null,$org,null,['name'=>'Oakfield Equine Practice','categories'=>'Vet, Equine dentist','telephone'=>'01632 960210','emergency_telephone'=>'01632 960211','notes'=>'Fictional organisation-private provider notes'],0);
    $records->save($personal,'my','horse',$amber,null,null,['name'=>'Amber','registered_name'=>'Foxglove Golden Amber','breed'=>'Connemara cross','sex'=>'mare','birth_year'=>'2014','height'=>'15.2','colour'=>'Grey','passport_number'=>'000-LH-014','allergies'=>'Sensitive to one fictional feed additive','emergency_instructions'=>'Contact Lucy, then nominated vet.','vet_provider_id'=>(string)$vet],1);
    $records->save($yard,'app','location',$site,$org,$site,['name'=>'Orchard Yard','directions'=>'Turn beside the old mill.','vet_provider_id'=>(string)$orgVet],2);
    $venue=$records->save($yard,'app','venue',null,$org,null,['name'=>'Hartwell Showground','directions'=>'Fictional venue used for later outings; not an operated site.'],0);
    $pending=$records->requestAdmission($yard,'app',$customer,null,$org);$ready=$records->requestAdmission($personal,'my',$customer,$pippin);
    $fixture['records']=compact('org','site','south','facility','package','zero','customer','localCustomer','localHorse','home','amber','pippin','hazel','vet','orgVet','venue','pending','ready');$fixture['state']='complete';file_put_contents($path,json_encode($fixture,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),LOCK_EX);
    $url=static fn(string $host,array $query):string=>'https://'.$host.'.horselane.test/index.php/account/records?'.http_build_query($query);
    $scenarios=[
        ['Personal horse and profile','personal',$url('my',['kind'=>'horse','view'=>'detail','id'=>$amber]),'Review Amber, passport identifiers, standing facts and vet. Edit optional fields, replace/remove a photograph, search stable and registered names. Create a new horse from Horses with only its stable name. My profile supports multiple contact methods, addresses and emergency/next-of-kin entries. Amber remains independently kept at Rose Cottage Paddocks.'],
        ['Directory, customers and emergency contacts','yard',$url('app',['kind'=>'contact','organisation'=>$org,'view'=>'detail','id'=>$customer]),'Review Lucy and emergency contact Oliver. Browse Directory with customer/rider filters: one record appears in each. Edit contact details without changing login email. Nora Robinson is a customer without an account; Rufus is already resident on a legitimate zero-cost package.'],
        ['Owner-initiated arrival ready for the yard','yard',$url('app',['kind'=>'admission','organisation'=>$org,'view'=>'detail','request'=>$ready]),'Confirm Pippin into Orchard Yard on Assisted DIY. Expect one tenant horse record and one current residency, retaining the same canonical horse identity and private personal records. No previous-home departure is needed for this independent scenario.'],
        ['Yard invitation awaiting owner choice','personal',$url('my',['kind'=>'admission','view'=>'detail','request'=>$pending]),'Choose Hazel, tick explicit consent and send to yard. Sign out; sign in as Rachel in app; open arrival requests and confirm Hazel on Assisted DIY. This is separate from Pippin. Amber still has a primary home, so any attempted admission must require explicit departure first.'],
        ['Organisation, locations and facilities','yard',$url('app',['kind'=>'location','organisation'=>$org,'view'=>'detail','id'=>$site]),'Review/edit Orchard Yard, its directions and nominated vet. Browse Locations and Facilities; edit Orchard Outdoor School and add a location/facility. Activities remain separate; no new subscription is created. External venues includes Hartwell Showground, not an operated location.'],
        ['Providers, photos and everyday usability','personal',$url('my',['kind'=>'provider','view'=>'detail','id'=>$vet]),'Edit Meadow Equine Vets, labelled contact methods, addresses and emergency number. Amber keeps its explicit nomination. Check photo replacement with your synthetic image, mobile menu, keyboard/focus, 200% zoom, short-form widths, footer and clearing search. These are human usability judgements; automated isolation/security tests do not need repeating.'],
    ];
    $html='<!doctype html><html lang="en"><meta charset="utf-8"><title>HorseLane M4 private UAT desk</title><style>body{font:18px Georgia,serif;max-width:960px;margin:2rem auto;padding:1rem;line-height:1.5}section{border:1px solid #b7b49d;padding:1rem;margin:1rem 0}code{overflow-wrap:anywhere}a{color:#305347}</style><h1>M4 private practical UAT</h1><p>Local fictional data only. Keep this offline guide private. M4 remains unaccepted and unmerged.</p><h2>Accounts</h2>';
    foreach($fixture['accounts'] as $role=>$a){$html.='<section><h3>'.H::escape($a['name'].' — '.$role).'</h3><p>Email: <code>'.H::escape($a['email']).'</code><br>Password: <code>'.H::escape($a['password']).'</code></p><a href="https://'.($role==='yard'?'app':'my').'.horselane.test/index.php/account/login">Sign in</a></section>';}
    foreach($scenarios as [$title,$role,$link,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><p>Use '.H::escape($fixture['accounts'][$role]['name']).'.</p><p><a href="'.H::escape($link).'">Open scenario</a></p><p>'.H::escape($steps).'</p></section>';}
    file_put_contents($config->privateRoot.'/m4-uat-desk.html',$html,LOCK_EX);
    foreach($sessions as $surfaces){foreach($surfaces as $surface=>$reference){$identity->logout($reference,$surface);}}
    echo "Additive M4 fictional fixtures and private consolidated UAT desk prepared. No credentials printed.\n";
}catch(Throwable $e){fwrite(STDERR,'M4 fixture preparation stopped ('.get_class($e).'). Preserve partial fixture metadata; do not reset or retry blindly.'.PHP_EOL);exit(1);}
