<?php
declare(strict_types=1);
namespace HorseLane\Http;
use HorseLane\Core\Config;
use HorseLane\Diary\{DiaryService,DiaryPdf};
use HorseLane\Identity\IdentityRuntime;
use HorseLane\View\Renderer;

/** Dispatch follows existing authentication, Origin, CSRF and rate-limit checks. */
final readonly class DiaryPortal
{
    public function __construct(private Config $config,private Renderer $view,private IdentityRuntime $runtime){}
    public function handle(Request $request,string $surface,string $reference,array $actor,array &$session,string $csrf):Response
    {
        if($surface!=='my'){return new Response('Personal diary unavailable in this portal.',403);}
        $service=$this->runtime->diary??throw new \RuntimeException('Diary unavailable.');$input=$request->method==='POST'?$request->input:$request->query;$malformed=null;foreach($input as $key=>$value){if(!is_scalar($value)&&$value!==null){$malformed??=$key;unset($input[$key]);}}$mode=$input['view']??'list';if(!in_array($mode,['list','new','detail','edit','remove','export'],true)){$mode='list';}$id=filter_var($input['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null;$error=null;$fieldErrors=[];$row=null;$rows=[];$total=0;$graph=[];$status=200;$filter=[];$horses=$service->horses($reference);$page=max(1,min(1000000,(int)($input['page']??1)));$graphHorse=null;
        $url=static fn(array $q=[])=>'/index.php/account/diary'.($q?'?'.http_build_query($q):'');
        try{
            if($malformed!==null){throw new FormError($malformed,'Enter a single value for this field.');}
            if($request->method==='POST'){if(($input['action']??'')==='remove'){if(!$id){throw new \DomainException('Diary entry unavailable.');}$service->remove($reference,$id,(int)($input['revision']??0));$session['account_notice']='Diary entry removed.';return new Response('',303,['Location'=>$url()]);}$id=$service->save($reference,$id,$input);$session['account_notice']='Diary entry saved.';return new Response('',303,['Location'=>$url(['view'=>'detail','id'=>$id])]);}
            $filter=DiaryService::filters($input);
            if($id){$row=$service->detail($reference,$id);}if(in_array($mode,['detail','edit','remove'],true)&&!$row){throw new \DomainException('Diary entry unavailable.');}
            if(isset($filter['horse'])&&!array_filter($horses,fn($h)=>$h['id']===$filter['horse'])){throw new \DomainException('Diary horse unavailable.');}
            if($mode==='export'){$export=$service->entries($reference,array_replace($filter,['order'=>'oldest']),null);$scope=isset($filter['horse'])?array_values(array_filter($horses,fn($h)=>$h['id']===$filter['horse']))[0]['name']:'All your horses';$scope.=' · '.($filter['from']??'All dates').' to '.($filter['to']??'present').(isset($filter['activity'])?' · '.$filter['activity']:'');return new Response(DiaryPdf::generate($export['rows'],$scope,$this->config->privateRoot),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="horselane-diary.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
            if($mode==='list'){$result=$service->entries($reference,$filter,$page);$rows=$result['rows'];$total=$result['total'];$graphHorse=filter_var($input['graph_horse']??($filter['horse']??(count($horses)===1?$horses[0]['id']:null)),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null;
                if($graphHorse){if(!array_filter($horses,fn($h)=>$h['id']===$graphHorse)){throw new \DomainException('Graph horse unavailable.');}$g=['horse'=>$graphHorse,'order'=>'oldest'];$period=$input['period']??'all';if(in_array($period,['7','30','3m','12m'],true)){$g['from']=(new \DateTimeImmutable('today',new \DateTimeZone('Europe/London')))->modify(match($period){'3m'=>'-3 months','12m'=>'-12 months',default=>'-'.((int)$period-1).' days'})->format('Y-m-d');$g['to']=\HorseLane\Care\CareFields::today();}elseif($period==='custom'){foreach(['from','to'] as $key){$g[$key]=$input['graph_'.$key]??'';}}try{$graph=$service->entries($reference,$g,null)['rows'];}catch(FormError $e){throw new FormError('graph_'.$e->field,$e->getMessage());}}
            }
        }catch(\InvalidArgumentException $e){$status=422;$error=$e->getMessage();if($e instanceof FormError){$fieldErrors[$e->field]=$error;}if($request->method==='POST'){if($id){try{$row=$service->detail($reference,$id);}catch(\DomainException){}}$mode=($input['action']??'')==='remove'?'remove':($id?'edit':'new');}}
        catch(\DomainException $e){$status=403;$error=$e->getMessage();$mode='denied';}
        $notice=$session['account_notice']??null;unset($session['account_notice']);return new Response($this->view->render('diary',compact('surface','actor','csrf','input','mode','row','rows','total','page','filter','horses','graph','graphHorse','error','fieldErrors','notice','url','id')),$status);
    }
}
