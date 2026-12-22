<?php
declare(strict_types=1);
namespace HorseLane\Http;
use HorseLane\Core\Config;
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Records\PrivateImages;
use HorseLane\View\Renderer;

/** Called only after AccountPortal's session, CSRF, Origin and rate-limit checks. */
final readonly class RecordPortal
{
    public function __construct(private Config $config,private Renderer $view,private IdentityRuntime $runtime){}
    public function handle(Request $request,string $surface,string $reference,array $actor,array &$session,string $csrf):Response
    {
        $input=$request->method==='POST'?$request->input:$request->query;
        $kind=is_string($input['kind']??null)?$input['kind']:($surface==='my'?'person':'contact');
        $number=static function(string $key)use($input):?int{$value=filter_var($input[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);return $value===false?null:$value;};
        $org=$surface==='app'?($number('organisation')??(isset($session['organisation_id'])?(int)$session['organisation_id']:null)):null;$site=$number('location');$id=$number('id');
        $mode=$input['view']??'list';if(!in_array($mode,['list','detail','edit','new','photo','media','categories','category-new'],true)){$mode='list';}
        if($kind==='person'&&$id===null){$id=(int)$actor['person_id'];if($mode==='list'){$mode='detail';}}
        if($mode==='photo'&&$request->method!=='POST'){return new Response('',303,['Location'=>'/index.php/account/records?'.http_build_query(array_filter(['kind'=>$kind,'organisation'=>$org,'location'=>$site,'id'=>$id,'view'=>'edit'],static fn($v)=>$v!==null))]);}
        $records=$this->runtime->records??throw new \RuntimeException('Core records unavailable.');$error=null;$status=200;$row=null;$rows=[];$providers=[];$data=[];
        $base='/index.php/account/records?'.http_build_query(array_filter(['kind'=>$kind,'organisation'=>$org,'location'=>$site],static fn($v)=>$v!==null));
        $images=new PrivateImages($this->config->privateRoot.'/media/'.$this->config->environment);
        if($kind==='admission'){return $this->admissions($request,$surface,$reference,$actor,$session,$csrf,$org);}
        try{
            if($surface==='app'){
                $data['organisations']=$this->runtime->organisations->organisations($reference,'app');
                if($org===null){return new Response('',303,['Location'=>'/index.php/account/organisations']);}
                $tenant=$this->runtime->organisations->view($reference,$org);$data['navigation_organisation']=$tenant['organisation'];$data['record_locations']=$tenant['locations'];
                $session['organisation_id']=$org;
                if($site===null&&in_array($kind,['location','facility','yard-horse','contact'],true)){
                    try{$records->assertReadable($reference,$surface,$kind,$org);}catch(\DomainException){$site=isset($tenant['locations'][0])?(int)$tenant['locations'][0]['id']:null;}
                    $base='/index.php/account/records?'.http_build_query(array_filter(['kind'=>$kind,'organisation'=>$org,'location'=>$site],static fn($v)=>$v!==null));
                }
                $data['record_contacts']=[];try{$data['record_contacts']=$records->listing($reference,$surface,'contact',$org);}catch(\DomainException){}
            }
            if($mode==='media'){
                if($id===null){throw new \DomainException('Record unavailable.');}$media=$records->media($reference,$surface,$kind,$id,$org,$site);
                if($media===null){return new Response('Photograph unavailable',404);}$rendition=($input['size']??'')==='card'?'card':'primary';$path=$images->path($media,$rendition);
                if(!is_file($path)){return new Response('Photograph unavailable',404);}return new Response((string)file_get_contents($path),200,['Content-Type'=>'image/jpeg','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
            }
            if($request->method==='POST'){
                $action=$input['action']??'save';
                if($action==='add-category'){$records->addCategory($reference,$surface,$org,is_string($input['label']??null)?$input['label']:'',empty($input['nomination_role'])?null:$input['nomination_role']);return new Response('',303,['Location'=>$base.'&view=categories']);}
                if($action==='photo'||$action==='remove-photo'){
                    if($id===null){throw new \InvalidArgumentException('Choose a record.');}
                    // Recheck write authority before processing a potentially expensive upload.
                    $records->assertWritable($reference,$surface,$kind,$id,$org,$site);
                    $new=null;
                    try{if($action==='photo'){try{$new=$images->process($request->files['photo']??[]);}catch(\InvalidArgumentException $e){throw new FormError('photo',$e->getMessage());}}$records->media($reference,$surface,$kind,$id,$org,$site,$new,$action==='remove-photo');}catch(\Throwable $e){if($new!==null){$images->discard($new);}throw $e;}
                }elseif($action==='share-contact'||$action==='withdraw-contact-share'){
                    if($surface!=='my'||$kind!=='person'){throw new \DomainException('Use your personal profile.');}$records->shareContact($reference,$number('contact')??throw new \InvalidArgumentException('Choose a linked contact.'),$action==='withdraw-contact-share');$id=(int)$actor['person_id'];
                }else{
                    $creating=$id===null;$new=null;$remove=($input['remove_photo']??'')==='1';
                    if($remove&&($request->files['photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){throw new FormError('photo','Choose a replacement photo or remove the current photo, not both.');}
                    try{$file=$request->files['photo']??[];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){if(!\HorseLane\Records\CoreRecords::supportsMedia($kind)){throw new \DomainException('This record does not support new photographs.');}$records->assertWritable($reference,$surface,$kind,$id,$org,$site);try{$new=$images->process($file);}catch(\InvalidArgumentException $e){throw new FormError('photo',$e->getMessage());}}
                        $id=$records->save($reference,$surface,$kind,$id,$org,$site,$input,$number('revision')??0,$new,$remove);
                    }catch(\Throwable $e){if($new!==null){$images->discard($new);}throw $e;}
                    if($creating&&in_array($kind,['location','facility'],true)){$site=$kind==='location'?$id:$number('facility_location');$base='/index.php/account/records?'.http_build_query(array_filter(['kind'=>$kind,'organisation'=>$org,'location'=>$site],static fn($v)=>$v!==null));}
                }
                $session['account_notice']='Saved.';return new Response('',303,['Location'=>$base.'&view=detail&id='.$id]);
            }
            if($kind==='person'&&$id===null){$id=(int)$actor['person_id'];if($mode==='list'){$mode='detail';}}
            if($kind==='organisation'&&$id===null){$id=$org;if($mode==='list'){$mode='detail';}}
            if($id!==null){$row=$records->detail($reference,$surface,$kind,$id,$org,$site);}
            if($kind==='provider'){$data['categories']=$records->categories($reference,$surface,$org);}
            $data['can_edit']=false;try{$records->assertWritable($reference,$surface,$kind,$id,$org,$site);$data['can_edit']=true;}catch(\DomainException){}
            if(in_array($mode,['edit','new'],true)&&!$data['can_edit']){$mode=$id===null?'list':'detail';throw new \DomainException('Editing is unavailable for your current permissions.');}
            if($mode==='list'){$rows=$records->listing($reference,$surface,$kind,$org,$site,is_string($input['q']??null)?mb_substr($input['q'],0,120):'',is_string($input['role']??null)?$input['role']:'',($input['inactive']??'')==='1');}
            if(in_array($kind,['horse','yard-horse','organisation','location','personal-location'],true)){
                try{$providers=$records->nominationChoices($reference,$surface,$kind,$org,$site,$id);}catch(\DomainException){$providers=[];}
            }
        }catch(\InvalidArgumentException $e){$error=$e->getMessage();$fieldErrors=$e instanceof FormError?[$e->field=>$error]:[];$status=422;}catch(\DomainException $e){$error=$e->getMessage();$status=403;}
        if($request->method==='POST'&&$error!==null){$mode=($input['action']??'save')==='add-category'?'category-new':(($input['action']??'save')==='save'?($id===null?'new':'edit'):'edit');if($row===null&&$id!==null){try{$row=$records->detail($reference,$surface,$kind,$id,$org,$site);}catch(\DomainException){}}}
        if($kind==='provider'&&!isset($data['categories'])){try{$data['categories']=$records->categories($reference,$surface,$org);}catch(\DomainException){}}
        $notice=$session['account_notice']??null;unset($session['account_notice']);
        return new Response($this->view->render('records',compact('surface','actor','csrf','kind','org','site','id','mode','row','rows','providers','base','data','error','notice','input')+['fieldErrors'=>$fieldErrors??[],'values'=>$request->method==='POST'?$input:null]),$status);
    }
    private function admissions(Request $request,string $surface,string $reference,array $actor,array &$session,string $csrf,?int $org):Response
    {
        $records=$this->runtime->records??throw new \RuntimeException();$error=null;$status=200;$data=[];$choices=[];$horses=[];$packages=[];
        $input=$request->method==='POST'?$request->input:$request->query;
        $n=static function(string $key)use($input):int{$n=filter_var($input[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);return $n===false?throw new \InvalidArgumentException('Choose a valid record.'): $n;};
        try{
            if($request->method==='POST'){
                switch($input['action']??''){
                    case 'request':$records->requestAdmission($reference,$surface,$n('contact'),$surface==='my'?$n('horse'):null,$org);break;
                    case 'consent':if($surface!=='my'||($input['consent']??'')!=='1'){throw new \DomainException('Explicit horse-owner consent is required.');}$records->consentAdmission($reference,$n('request'),$n('horse'));break;
                    case 'withdraw':if($surface!=='my'){throw new \DomainException('Use your personal portal.');}$records->consentAdmission($reference,$n('request'),0,true);break;
                    case 'confirm':if($surface!=='app'||$org===null){throw new \DomainException('Use the yard portal.');}$selectedPackage=$n('package');$selectedSite=null;foreach($this->runtime->horses->organisation($reference,$org)['packages'] as $choice){if((int)$choice['id']===$selectedPackage){$selectedSite=(int)$choice['location_id'];break;}}if($selectedSite===null){throw new \DomainException('Package unavailable in your current scope.');}$records->confirmAdmission($reference,$org,$selectedSite,$n('request'),$selectedPackage);break;
                    default:throw new \InvalidArgumentException('Choose a request action.');
                }
                $session['account_notice']='Request updated.';return new Response('',303,['Location'=>'/index.php/account/records?kind=admission'.($org?'&organisation='.$org:'')]);
            }
        }catch(\InvalidArgumentException $e){$error=$e->getMessage();$fieldErrors=$e instanceof FormError?[$e->field=>$error]:[];$status=422;}catch(\DomainException $e){$error=$e->getMessage();$status=403;}
        try{$choices=$records->admissionChoices($reference,$surface,$org);if($surface==='my'){$horses=$this->runtime->horses->personal($reference)['horses'];}elseif($org!==null){$tenant=$this->runtime->organisations->view($reference,$org);$data['navigation_organisation']=$tenant['organisation'];$session['organisation_id']=$org;$data['record_locations']=array_column($tenant['locations'],'name','id');$packages=$this->runtime->horses->organisation($reference,$org)['packages'];}}catch(\DomainException){$error='Requests unavailable in this scope.';$status=403;}

        $notice=$session['account_notice']??null;unset($session['account_notice']);
        return new Response($this->view->render('admission-requests',compact('surface','actor','csrf','org','data','choices','horses','packages','input','error','notice')),$status);
    }
}
