<?php
declare(strict_types=1);
// CLI-only, isolated fixture diagnostics. No configuration, sessions or traces are exported.
if(PHP_SAPI!=='cli'){exit(1);}
require dirname(__DIR__,2).'/vendor/autoload.php';
ini_set('zend.exception_ignore_args','1');
$private=getenv('HORSELANE_AUDIT_PRIVATE')?:getenv('LOCALAPPDATA').'/HorseLane/runtime/ux-audit';
$state=json_decode(file_get_contents($private.'/fixtures.private.json'),true,64,JSON_THROW_ON_ERROR);
$config=new \HorseLane\Core\Config('test',true,$private,['my.horselane.test'=>'my','app.horselane.test'=>'app','book.horselane.test'=>'book'],true,$private.'/identity.private.json');
$runtime=\HorseLane\Identity\IdentityRuntime::load($config);
$portal=new \HorseLane\Http\AccountPortal($config,new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views'),$runtime);
set_error_handler(static function(int $severity,string $message,string $file,int $line):bool{if(!(error_reporting()&$severity))return false;throw new ErrorException($message,0,$severity,$file,$line);});
foreach([
 ['my.care.appointment.edit','my','personal','care',['section'=>'appointments','kind'=>'appointment','view'=>'edit','id'=>$state['refs']['appointment'],'horse'=>$state['refs']['horse']]],
 ['app.care.appointment.edit','app','owner','care',['section'=>'appointments','kind'=>'appointment','view'=>'edit','id'=>$state['refs']['yard-appointment'],'organisation'=>$state['refs']['yard'],'location'=>$state['refs']['site'],'horse'=>$state['refs']['yardHorse']]],
 ['app.events.order.detail','app','owner','events',['section'=>'order','view'=>'detail','id'=>$state['refs']['order'],'organisation'=>$state['refs']['club']]],
 ['my.events.participation.detail','my','personal','events',['section'=>'participation','view'=>'detail','id'=>$state['refs']['entry'],'organisation'=>$state['refs']['club']]],
] as [$id,$surface,$role,$route,$query]){
 try{$account=$state['accounts'][$role];$session=['identity_reference'=>$runtime->identity->authenticate($account['email'],$account['password'],$surface,'127.0.0.1')];$response=$portal->handle(new \HorseLane\Http\Request('GET',$surface.'.horselane.test','/account/'.$route,true,'127.0.0.1',query:$query),$surface,$surface.'.horselane.test',$session);$result=['screenId'=>$id,'status'=>$response->status];}
 catch(Throwable $error){$result=['screenId'=>$id,'exception'=>get_class($error),'message'=>preg_replace('/[a-f0-9]{32,}/i','[redacted]',$error->getMessage()),'source'=>basename($error->getFile()),'line'=>$error->getLine()];}
 echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
}
restore_error_handler();
