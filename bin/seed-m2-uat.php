<?php
declare(strict_types=1);

// Explicit additive owner fixture maintenance; never loaded by PHPUnit or web requests.
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
use HorseLane\Identity\{FileSyntheticDelivery,IdentityRuntime,IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
require dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/support/LegacyUatGuard.php';
LegacyUatGuard::check(\HorseLane\Core\Config::load(dirname(__DIR__))->privateRoot);
try{
    if(PHP_SAPI!=='cli'||!in_array('--create',$argv,true)){throw new RuntimeException();}
    $config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException();}
    IdentityRuntime::load($config);
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);
    $credentials=Credentials::fromFile($settings['database_config']);if($credentials->environment!=='dev'){throw new RuntimeException();}$pdo=$credentials->connect('runtime');
    $manifest=$config->privateRoot.'/m2-uat-accounts.private.json';
    if(is_file($manifest)){$previous=json_decode(file_get_contents($manifest),true,32,JSON_THROW_ON_ERROR);if(($previous['state']??'')!=='complete'){throw new RuntimeException();}echo "Existing UAT fixtures preserved. Private account file: ".$manifest."\n";exit(0);}
    $names=['owner'=>'Alex Estate (fictional)','staff'=>'Sam North (fictional)','reader'=>'Robin Reader (fictional)','customer'=>'Casey Customer (fictional)','personal'=>'Pat Personal (fictional)'];$accounts=[];
    foreach($names as $role=>$name){$accounts[$role]=['name'=>$name,'email'=>$role.'@m2-uat.example','password'=>'HorseLane UAT '.bin2hex(random_bytes(12))];}
    $q=$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key IN (?,?,?,?,?)');$q->execute(array_column($accounts,'email'));if((int)$q->fetchColumn()!==0){throw new RuntimeException();}
    $record=['state'=>'creating','created_at'=>gmdate('c'),'accounts'=>$accounts];$mask=umask(0077);
    try{$file=fopen($manifest,'xb');if($file===false){throw new RuntimeException();}try{if(fwrite($file,json_encode($record,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))===false){throw new RuntimeException();}}finally{fclose($file);}}finally{umask($mask);}
    $delivery=new class(new FileSyntheticDelivery($settings['delivery_directory'],'local')) implements SyntheticDelivery {
        public array $codes=[];
        public function __construct(private FileSyntheticDelivery $transport){}
        public function send(string $purpose,#[SensitiveParameter]string $email,#[SensitiveParameter]string $code):void{$this->transport->send($purpose,$email,$code);$this->codes[$purpose.'|'.$email]=$code;}
    };
    $identity=new IdentityService($pdo,$delivery,file_get_contents($settings['rate_key_file']));$organisations=new OrganisationService($pdo,$identity,$delivery);$references=[];
    foreach($accounts as $role=>$account){
        $flow=$identity->requestRegistration($account['email'],$account['password'],$account['name'],true,'127.0.0.1');
        if(!$identity->verifyRegistration($account['email'],$delivery->codes['registration|'.$account['email']]??null,$flow,'127.0.0.1')){throw new RuntimeException();}
        $references[$role]=$identity->authenticate($account['email'],$account['password'],'app','127.0.0.1');if(!is_string($references[$role])){throw new RuntimeException();}
    }
    $key=static fn():string=>bin2hex(random_bytes(16));$owner=$references['owner'];
    $estate=$organisations->create($owner,'Willow Estate — fictional UAT','Europe/London','livery',$key());
    $north=$organisations->addLocation($owner,$estate,'North Yard','Europe/London',$key());$south=$organisations->addLocation($owner,$estate,'South Yard','Europe/London',$key());
    $schools=$organisations->facilities($owner,$estate,$north,'outdoor_school',2,$key());foreach($schools as $i=>$facility){$organisations->renameFacility($owner,$estate,$facility,['Chestnut School','Birch School'][$i],1);}
    $organisations->facilities($owner,$estate,$south,'indoor_arena',1,$key());$venue=$organisations->addActivity($owner,$estate,'venue','Willow Training Venue',$key());
    $view=$organisations->view($owner,$estate);$organisations->associate($owner,$estate,(int)$view['activities'][0]['id'],$north);$organisations->associate($owner,$estate,$venue,$north);
    $club=$organisations->create($owner,'Meadow Riding Club — fictional UAT','Europe/London','club',$key());$organisations->addActivity($owner,$club,'club','Meadow Junior Section',$key());
    foreach(['staff'=>'location_manager','reader'=>'reader'] as $role=>$template){
        $account=$accounts[$role];$contact=$organisations->contact($owner,$estate,$account['name'],$account['email'],true,$key());
        $organisations->invite($owner,$estate,$contact,$account['email'],$template,$role==='staff'?$north:null);
        $code=$delivery->codes['invitation|'.$account['email']];$offer=$organisations->invitationOffer($references[$role],'app',$code);
        if(!$organisations->consent($references[$role],'app',$code,true,true)){throw new RuntimeException();}$organisations->confirm($owner,$estate,(int)$offer['id']);
    }
    $customer=$organisations->contact($owner,$estate,$accounts['customer']['name'],$accounts['customer']['email'],true,$key());$organisations->invite($owner,$estate,$customer,$accounts['customer']['email'],null,null);
    $organisations->contact($owner,$estate,'Taylor Shared Contact (fictional)','household@m2-uat.example',true,$key());$organisations->contact($owner,$estate,'Morgan Shared Contact (fictional)','household@m2-uat.example',true,$key());
    foreach($references as $reference){$identity->logout($reference,'app');}
    $record['state']='complete';$record['organisations']=['estate'=>$estate,'club'=>$club];$record['locations']=['north'=>$north,'south'=>$south];
    if(file_put_contents($manifest,json_encode($record,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false){throw new RuntimeException();}
    echo "Created five fictional accounts and two draft organisations. Private account file: ".$manifest."\n";
}catch(Throwable){fwrite(STDERR,"UAT seed stopped. No reset or credential replacement attempted; inspect any private partial manifest before recovery. Requires --create and the verified local dev runtime.\n");exit(1);}
