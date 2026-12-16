<?php
declare(strict_types=1);
// In-memory synthetic component fixtures only: no runtime configuration, database or credentials.
use HorseLane\View\Renderer;
require dirname(__DIR__).'/vendor/autoload.php';
if(PHP_SAPI!=='cli'){exit(1);}
$view=new Renderer(dirname(__DIR__).'/views');$base=['environment'=>'test','actor'=>['display_name'=>'Fictional layout reviewer with a long display name'],'error'=>null,'fieldErrors'=>[],'postedAction'=>'','values'=>[],'notice'=>null,'csrf'=>str_repeat('a',64),'operation'=>str_repeat('b',32)];
$personal=['horses'=>[['id'=>1,'name'=>'Willow — fictional horse','breed'=>'Cob','sex'=>'mare','birth_year'=>2015,'version'=>1,'canonical_id'=>1,'stays'=>[],'yard_history'=>[],'arrangements'=>[]]],'shared'=>[],'locations'=>[],'received'=>[]];
$records=['horses'=>[['id'=>2,'name'=>'Fictional yard horse','location_id'=>3,'contact_id'=>4,'customer'=>'Fictional customer','canonical_id'=>2,'version'=>1]],'locations'=>[['id'=>3,'name'=>'Fictional North Yard']],'contacts'=>[],'packages'=>[['id'=>5,'location_id'=>3,'name'=>'Fictional zero-cost package','price_pence'=>0,'frequency'=>'weekly','included_services'=>'Feed and turnout','capacity'=>1,'occupied'=>1,'version'=>1]],'residencies'=>[['id'=>6,'horse_id'=>2,'horse_name'=>'Fictional yard horse','location_id'=>3,'package_id'=>5,'package_name'=>'Fictional zero-cost package','price_pence'=>0,'frequency'=>'weekly','included_services'=>'Feed and turnout','starts_at'=>'2026-12-16 10:00:00','ends_at'=>null]],'links'=>[],'can_link'=>true];
$tenant=['organisation'=>['id'=>1,'name'=>'Fictional estate with a long organisation name']];$organisation=['tenant'=>$tenant,'livery'=>$records,'organisations'=>[$tenant['organisation']]];$out=[];
foreach(['personal-list'=>['my','horses','list',null,['horses'=>$personal]],'personal-edit'=>['my','horses','edit',1,['horses'=>$personal]],'organisation-cards'=>['app','livery','horses',null,$organisation],'organisation-table'=>['app','livery','admissions',null,$organisation],'organisation-package'=>['app','livery','package-edit',5,$organisation],'settings'=>['my','settings','list',null,[]]] as $name=>[$surface,$page,$screen,$entity,$data]){$out[$name]=['surface'=>$surface,'html'=>$view->render('account',[...$base,...compact('surface','page','screen','entity','data')])];}
echo json_encode($out,JSON_THROW_ON_ERROR);
