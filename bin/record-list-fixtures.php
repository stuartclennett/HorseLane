<?php
declare(strict_types=1);
// In-memory component boundary cases. Never loads runtime/database configuration.
require dirname(__DIR__).'/vendor/autoload.php';
if(PHP_SAPI!=='cli'){exit(1);}
$renderer=new HorseLane\View\Renderer(dirname(__DIR__).'/views');$records=['contacts'=>[],'horses'=>[],'can_link'=>true];
for($n=1;$n<=38;$n++){$records['contacts'][]=['id'=>$n,'name'=>$n<3?'Alex Morgan':($n===3?'Alicia '.str_repeat('Longgivenname ',6).'Surname':'Zed Customer '.sprintf('%02d',$n)),'email'=>$n===3?str_repeat('long.',15).'contact@'.str_repeat('example-',12).'test.example':'alex.'.$n.'@layout.example','active_link_id'=>null,'profile'=>[]];}
foreach([1=>['Willow','Bramble','Chestnut'],2=>['River']] as $contact=>$names){foreach($names as $n=>$name){$records['horses'][]=['id'=>$contact*10+$n,'contact_id'=>$contact,'location_id'=>7,'name'=>$name,'registered_name'=>''];}}
$cases=[];
foreach(['customers'=>[],'filtered'=>['q'=>'River'],'page-two'=>['page'=>'2'],'long-values'=>['q'=>'Alicia']] as $name=>$input){
    $html=$renderer->render('layouts/head',['title'=>'Record-list component verification']);$html=str_replace('<head>','<head><base href="https://app.horselane.test/">',$html);
    $html.='<main id="main" class="hl-workspace" style="padding:24px;width:100%;max-width:1200px;margin:auto"><h1>Component verification: '.htmlspecialchars($name).'</h1><p>Isolated fictional data, rendered with the actual shared components. These links are inspected, not submitted to application records.</p>';
    $html.=$renderer->render('components/customers-collection',['records'=>$records,'contacts'=>$records['contacts'],'sites'=>[7=>'North Yard'],'orgId'=>777,'collectionInput'=>$input,'collectionErrors'=>[],'url'=>static fn($view,$id)=>'/index.php/account/livery?'.http_build_query(['organisation'=>777,'view'=>$view,'id'=>$id,'return'=>http_build_query($input)])]);
    $cases[$name]=$html.'</main></body></html>';
}
$future=gmdate('Y-m-d',time()+7*86400);$booking=['id'=>1,'reference'=>'TEST-ONLY','organisation_id'=>777,'facility_id'=>1,'location_id'=>7,'contact_id'=>1,'starts_at'=>$future.' 10:00:00','ends_at'=>$future.' 11:00:00','expires_at'=>$future.' 09:00:00','timezone'=>'Europe/London','status'=>'pending','total_pence'=>2000,'revision'=>1,'can_manage'=>true,'can_control'=>true,'notes'=>'Isolated component fixture','snapshot'=>['facility'=>['name'=>'School','location_name'=>'North Yard'],'name'=>'Alex Morgan','email'=>'alex@layout.example','phone'=>'','slots'=>[],'terms'=>'Synthetic terms','cancellation'=>'Existing policy']];
$data=['organisation'=>['id'=>777,'name'=>'Component yard'],'navigation_organisation'=>['id'=>777,'name'=>'Component yard'],'facilities'=>[],'locations'=>[],'bookings'=>[],'booking'=>$booking,'rules'=>[],'blocks'=>[],'customers'=>[],'events'=>[],'can_policy'=>true,'policy'=>['revision'=>1,'public_json'=>'{}','terms'=>'Synthetic terms','cancellation'=>'Existing policy']];
$cases['booking-operations']=str_replace('<head>','<head><base href="https://app.horselane.test/">',$renderer->render('booking',['environment'=>'test','surface'=>'app','actor'=>['display_name'=>'Component operator'],'auth'=>[],'org'=>777,'site'=>null,'facility'=>1,'id'=>1,'contact'=>1,'input'=>[],'values'=>[],'data'=>$data,'venues'=>[],'quote'=>null,'preview'=>null,'slots'=>[],'url'=>static fn($q=[])=>'/index.php/account/bookings?'.http_build_query(['organisation'=>777]+$q),'path'=>'/index.php/account/bookings','date'=>$future,'csrf'=>'synthetic-component-only','error'=>null,'fieldErrors'=>[],'notice'=>null,'mode'=>'detail']));
echo json_encode($cases,JSON_THROW_ON_ERROR);
