<?php
declare(strict_types=1);
// In-memory navigation boundary cases only. No runtime/database configuration or writes.
require dirname(__DIR__).'/vendor/autoload.php';
if(PHP_SAPI!=='cli'){exit(1);}
use HorseLane\View\{Renderer,OrganisationNavigation,SidebarNavigation as N};
$renderer=new Renderer(dirname(__DIR__).'/views');$cases=[];
foreach(['yard'=>['livery'],'club'=>['club'],'venue'=>['venue'],'restricted'=>['club'],'mixed'=>['livery','club','venue','instructor']] as $name=>$types){
    $restricted=$name==='restricted';$shell=['organisation'=>['id'=>777,'name'=>'Isolated '.$name.' component'],'types'=>$types,'sites'=>[],'capabilities'=>array_fill_keys(['organisation.manage','activity.read','contact.read','horse.read','location.read','location.manage','facility.read','facility.manage'],!$restricted),'facilities'=>[],'teaching'=>false,'teams'=>false];
    $groups=OrganisationNavigation::groups($shell);if($name==='mixed'){$groups['Future long section heading for narrow and enlarged layouts']=['future'=>['label'=>'A future permitted destination with an exceptionally long descriptive label','url'=>'#component-only']];}$open=N::expanded($groups,$shell,'app','dashboard');
    $html=str_replace('<head>','<head><base href="https://app.horselane.test/">',$renderer->render('layouts/head',['title'=>'Isolated sidebar '.$name]));
    $html.=$renderer->render('components/topbar',['brandHref'=>'#component-only','context'=>'Component verification','mobileTarget'=>'account-menu']);
    $html.='<div class="hl-shell"><aside id="account-menu" class="offcanvas-lg offcanvas-start hl-sidebar hl-account-sidebar" tabindex="-1" aria-label="Component navigation"><div class="offcanvas-header"><h2>Navigation</h2><button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation"></button></div><div class="offcanvas-body"><nav class="nav flex-column" data-sidebar-state="component-'.$name.'" data-nav-destination="dashboard">';
    $html.=$renderer->render('components/sidebar-groups',['groups'=>$groups,'expanded'=>$open,'active'=>'dashboard','csrf'=>'synthetic-component-only']);$cases[$name]=$html.'</nav></div></aside><main id="main" class="hl-workspace"><h1>Isolated '.$name.' sidebar component</h1><p>In-memory fictional permissions only. No database account, route or business record is created. Destination links are not submitted.</p></main></div></body></html>';
}
echo json_encode($cases,JSON_THROW_ON_ERROR);
