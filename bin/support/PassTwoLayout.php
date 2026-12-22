<?php
declare(strict_types=1);
// Isolated render fiction; never loads canonical accounts, application config or a database.
foreach(array_keys(\HorseLane\Identity\ThemePreference::THEMES) as $tone){
    $themed=$view->with(['theme'=>$tone,'personalShell'=>['horses'=>array_slice($uxHorses,0,3),'selected'=>null,'stale'=>false],'developmentPages'=>true]);
    foreach(['new','edit'] as $mode){$out['pass2-diary-'.$mode.'-'.$tone]=['surface'=>'my','html'=>$themed->render('diary',['surface'=>'my','actor'=>$base['actor'],'csrf'=>$base['csrf'],'input'=>$mode==='new'?['horse'=>'1']:[],'mode'=>$mode,'row'=>$mode==='edit'?$diaryRow:null,'rows'=>[],'total'=>0,'page'=>1,'filter'=>[],'horses'=>array_slice($uxHorses,0,3),'graph'=>[],'graphHorse'=>null,'error'=>null,'fieldErrors'=>[],'notice'=>null,'url'=>static fn($q=[])=>'/index.php/account/diary?'.http_build_query($q),'id'=>$mode==='edit'?1:null])];}
    $row=['id'=>1,'name'=>'Willow','media_id'=>null,'profile_revision'=>3,'profile'=>['registered_name'=>'Oakfield Willow','breed'=>'Cob','colour'=>'Bay','sex'=>'mare','birth_date'=>'2018-05-12','birth_year'=>'2018','ueln'=>'826001000123456','notes'=>'Retained private notes.'],'related'=>[],'provider_contacts'=>[]];
    $out['pass2-horse-'.$tone]=['surface'=>'my','html'=>$themed->render('records',[...$recordBase,'kind'=>'horse','row'=>$row,'base'=>'/index.php/account/records?kind=horse','data'=>['can_edit'=>true]])];
    $out['pass2-settings-'.$tone]=['surface'=>'my','html'=>$themed->render('account',[...$base,'surface'=>'my','page'=>'settings','data'=>[]])];
    $out['pass2-yard-'.$tone]=['surface'=>'app','html'=>$themed->with(['organisationShell'=>$shell])->render('account',[...$base,'surface'=>'app','page'=>'dashboard','screen'=>'overview','data'=>['dashboard'=>$uxDashboard,'tenant'=>['organisation'=>$shell['organisation']]]])];
    $out['pass2-public-'.$tone]=['surface'=>'book','html'=>str_replace('data-theme="oak-gold"','data-theme="'.$tone.'"',$out['m6-public-availability']['html'])];
}
foreach(['portrait'=>[240,480],'landscape'=>[640,240]] as $shape=>[$w,$h]){
    $uri='data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$h.'"><rect width="100%" height="100%" fill="#e8ebe3"/><rect x="8" y="8" width="'.($w-16).'" height="'.($h-16).'" fill="none" stroke="#244c3c" stroke-width="5"/><text x="20" y="40" font-size="20">Synthetic image edges</text></svg>');
    $html=$view->with(['theme'=>'oak-gold'])->render('records',[...$recordBase,'kind'=>'horse','row'=>array_replace($row,['media_id'=>1]),'base'=>'/index.php/account/records?kind=horse','data'=>['can_edit'=>true]]);$html=preg_replace('~src="[^"]*view=media[^"]*"~','src="'.$uri.'"',$html);$placeholder='<div class="hl-photo-placeholder"><i class="bi bi-camera" aria-hidden="true"></i><span>No photograph yet</span></div>';
    $html=str_replace($placeholder,'<img src="'.$uri.'" alt="Synthetic '.$shape.' photograph" data-current-photo>',$html);
    $out['pass2-horse-'.$shape]=['surface'=>'my','html'=>$html];
}
$out['pass2-home-one']=$out['ux-home-1'];$out['pass2-home-many']=$out['ux-home-3'];$out['pass2-profile-five']=$out['ux-profile-5'];
$out['pass2-horse-long']=['surface'=>'my','html'=>str_replace('Edit Willow’s profile',str_repeat('Willow of the Yorkshire Meadows ',4).' profile',$out['pass2-horse-oak-gold']['html'])];
