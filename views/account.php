<?php
use HorseLane\Support\Html as H;
$titles=['register'=>'Create your HorseLane account','verify'=>'Verify your email','login'=>'Sign in','home'=>'Your HorseLane','recovery'=>'Recover your account','reset'=>'Reset your password','password'=>'Change password','email'=>'Change login email','email-confirm'=>'Verify your new email','logout'=>'Sign out','organisations'=>'Your organisations','organisation'=>'Organisation workspace','invitation'=>'Accept an invitation'];
$text=static fn(string $label,array $extra=[]):array=>['label'=>$label,...$extra];
$email=$text('Email address',['type'=>'email','autocomplete'=>'username','help'=>'Use a fictional address ending in .example.']);
$password=$text('Password',['type'=>'password','autocomplete'=>'new-password','help'=>'15 to 128 characters. Paste and password managers are supported.']);
$code=$text('Verification code',['autocomplete'=>'one-time-code','help'=>'Paste the code from the private synthetic mailbox. Codes are never placed in URLs.']);
$types=$text('Activity type',['type'=>'select','options'=>['livery'=>'Livery','club'=>'Riding club','venue'=>'Venue']]);
$timezone=$text('Time zone',['value'=>'Europe/London']);
$form=function(string $legend,string $target,array $fields,array $hidden=[],?string $button=null,string $formId='')use($csrf,$fieldErrors,$postedAction,$page,$error):void{
    $formId=$formId!==''?$formId:($target==='organisation'?($hidden['action']??'organisation'):$target);
    if(isset($hidden['operation'])){$hidden['operation']=hash('sha256',$hidden['operation'].'|'.$formId);}
    $active=$error!==null&&($page!=='organisation'||$formId===$postedAction);
    echo $this->render('components/account-form',compact('legend','target','fields','hidden','button','formId','csrf','fieldErrors','active'));
};
?>
<?= $this->render('layouts/head',['title'=>$titles[$page]]) ?>
<?= $this->render('components/topbar',['context'=>$surface==='my'?'Personal portal':'Organisation portal','mobileTarget'=>'account-menu','brandHref'=>'/index.php/account/home']) ?>
<div class="hl-shell">
<aside class="offcanvas-lg offcanvas-start hl-sidebar" tabindex="-1" id="account-menu" aria-labelledby="account-nav-title"><div class="offcanvas-header"><h2 class="h5" id="account-nav-title">HorseLane account</h2><button class="btn-close" type="button" data-bs-dismiss="offcanvas" data-bs-target="#account-menu" aria-label="Close navigation"></button></div><div class="offcanvas-body"><nav class="nav flex-column" aria-label="Account navigation">
<?php foreach($actor?['home'=>'Home','organisations'=>'Organisations','invitation'=>'Invitations','password'=>'Password','email'=>'Login email','logout'=>'Sign out']:['login'=>'Sign in','register'=>'Register independently','recovery'=>'Recover account'] as $path=>$label): ?><a class="nav-link" href="/index.php/account/<?= H::escape($path) ?>"<?= $page===$path?' aria-current="page"':'' ?>><?= H::escape($label) ?></a><?php endforeach; ?>
<?php if($actor): ?><a class="nav-link" href="<?= $surface==='my'?'https://app.horselane.test/index.php/account/login':'https://my.horselane.test/index.php/account/login' ?>">Open <?= $surface==='my'?'organisation':'personal' ?> portal (separate sign-in)</a><?php endif; ?>
<a class="nav-link" href="https://app.horselane.test/index.php/design-system">Design reference</a></nav></div></aside>
<main id="main" class="hl-workspace"><div class="hl-page-width">
<div class="hl-reference-notice mb-4" data-hl-environment="<?= H::escape($environment) ?>">Local synthetic <?= $environment==='test'?'test':'development' ?> only. Use fictional data. No live email, payment or publishing is enabled.</div>
<h1><?= H::escape($titles[$page]) ?></h1>
<?php if($actor): ?><p>Signed in as <strong><?= H::escape($actor['display_name']) ?></strong>.</p><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger" role="alert" tabindex="-1" data-error-summary id="account-errors"><h2 class="h5">Please review this request</h2><p><?= H::escape($error) ?></p><?php foreach($fieldErrors as $key=>$message): ?><a class="d-block" href="#form-<?= H::escape($page==='organisation'?$postedAction:$page) ?>-<?= H::escape($key) ?>"><?= H::escape($message) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if(is_string($notice)): ?><div class="alert alert-success" role="status"><?= H::escape($notice) ?></div><?php endif; ?>
<?php
switch($page){
case 'register': ?>
<p>Your personal identity is independent of any yard or club. No organisation invitation or subscription is required to register. Personal horse management will follow in its own milestone.</p>
<?php $form('Independent registration','register',['name'=>$text('Display name',['autocomplete'=>'name']),'email'=>$email,'password'=>$password,'age'=>$text('I am at least 16 and am registering my own account.',['type'=>'checkbox','help'=>'Younger participants use an authorised adult representation workflow when available.'])],[],'Request verification code');break;
case 'verify':$form('Verify in this browser','verify',['email'=>$email,'code'=>$code],[],'Verify email');break;
case 'login':$form('Sign in with your account','login',['email'=>$email,'password'=>$text('Password',['type'=>'password','autocomplete'=>'current-password'])],[],'Sign in');break;
case 'recovery':$form('Request a recovery code','recovery',['email'=>$email],[],'Request code');break;
case 'reset':$form('Choose a new password','reset',['email'=>$email,'code'=>$code,'password'=>$password],[],'Reset password');break;
case 'password':$form('Reauthenticate and change password','password',['current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password']),'password'=>$password],[],'Change password and revoke sessions');break;
case 'email':$form('Verify a new login address','email',['email'=>$email,'current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password'])],[],'Request new-address code');break;
case 'email-confirm':$form('Confirm new login address','email-confirm',['code'=>$code,'current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password'])],[],'Confirm email and revoke sessions');break;
case 'logout': ?>
<p>Ordinary sign-out ends this portal session. Signing out everywhere also revokes your other portal sessions.</p>
<?php $form('Sign out','logout',['everywhere'=>$text('Sign out everywhere',['type'=>'checkbox','required'=>false])],[],'Sign out');break;
case 'invitation':$form('Consent to a specific invitation','invitation',['code'=>$code,'link_consent'=>$text('I consent to linking the intended contact to my existing personal identity.',['type'=>'checkbox']),'grant_consent'=>$text('I accept the offered staff access, if this invitation includes it.',['type'=>'checkbox','required'=>false])],[],'Record consent'); ?>
<p>The organisation must separately verify and confirm you. Consent alone grants no contact history or staff permissions.</p><?php break;
case 'home': ?>
<section class="hl-panel p-4 mb-4"><h2 class="h4">Your independent personal account</h2><p>Organisation associations are optional. This account remains yours when joining or leaving organisations. Horse profiles, private/non-HorseLane locations and full My Horse are later-milestone features.</p></section>
<section class="hl-panel p-4"><h2 class="h4">Authorised organisation contact links</h2><?php if(empty($data['links'])): ?><p>No confirmed contact links. You can use this personal account without one.</p><?php else: ?><ul><?php foreach($data['links'] as $link): ?><li><?= H::escape($link['organisation']) ?> — <?= H::escape($link['contact']) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php break;
case 'organisations':
case 'organisation':
    if($surface!=='app'){ ?><p>Organisation management uses a separate secure session with the same account.</p><a class="btn btn-primary" href="https://app.horselane.test/index.php/account/login">Open organisation sign-in</a><?php break; }
    if(!empty($data['organisations'])){$options=[];foreach($data['organisations'] as $org){$options[$org['id']]=$org['name'];}$form('Choose organisation','organisation',['organisation_id'=>$text('Organisation',['type'=>'select','options'=>$options])],['action'=>'select'],'Open','select');}
    if($page==='organisations'){$form('Create a fictional organisation draft','organisations',['name'=>$text('Organisation name'),'timezone'=>$timezone,'type'=>$types],['operation'=>$operation],'Create draft');break;}
    $tenant=$data['tenant']??null;
    if(!$tenant){ ?><p>Choose an organisation from your authorised list first.</p><?php break; }
    $org=$tenant['organisation'];$hidden=['organisation_id'=>$org['id'],'operation'=>$operation];
    ?><h2><?= H::escape($org['name']) ?></h2><p>Draft configuration — no commercial activation, publication or billing.</p>
    <div class="row g-4"><?php foreach(['activities'=>'Activities','locations'=>'Locations','facilities'=>'Facilities','contacts'=>'People & contacts'] as $section=>$label): ?><section class="col-12 col-md-6"><div class="hl-panel p-3 h-100"><h3 class="h5"><?= H::escape($label) ?></h3><?php if(empty($tenant[$section])): ?><p class="hl-muted">No accessible records.</p><?php else: ?><ul><?php foreach($tenant[$section] as $record): ?><li><?= H::escape($record['name']??$record['type']) ?></li><?php endforeach; ?></ul><?php endif; ?></div></section><?php endforeach; ?></div>
    <?php
    $locations=[];foreach($tenant['locations'] as $record){$locations[$record['id']]=$record['name'];}
    $activities=[];foreach($tenant['activities'] as $record){$activities[$record['id']]=$record['name'];}
    $locationField=$text('Location',['type'=>'select','options'=>$locations]);$activityField=$text('Activity',['type'=>'select','options'=>$activities]);
    foreach($tenant['locations'] as $location){$form('Rename location','organisation',['name'=>$text('Location name',['value'=>$location['name']])],[...$hidden,'action'=>'rename','location_id'=>$location['id'],'version'=>$location['version']],'Save location','rename-'.$location['id']);}
    if($tenant['can_manage']){
        ?><p class="mt-4">A premises-free club can keep zero locations. Adding a location creates no activity or subscription.</p><?php
        $form('Add a location','organisation',['name'=>$text('Location name'),'timezone'=>$timezone],[...$hidden,'action'=>'location']);
        $form('Add another activity','organisation',['type'=>$types,'name'=>$text('Activity name')],[...$hidden,'action'=>'activity']);
        $form('Create a local contact','organisation',['name'=>$text('Contact name'),'email'=>[...$email,'required'=>false],'independent'=>$text('Eligible for independent contact linking (16 or over)',['type'=>'checkbox','required'=>false])],[...$hidden,'action'=>'contact']);
    }
    if($locations){$form('Configure individual facilities','organisation',['location_id'=>$locationField,'type'=>$text('Facility type',['type'=>'select','options'=>['indoor_arena'=>'Indoor arena','outdoor_school'=>'Outdoor school','horse_shower'=>'Horse shower']]),'quantity'=>$text('Quantity (0–50)',['type'=>'number','value'=>'1'])],[...$hidden,'action'=>'facilities']);}
    if($tenant['can_manage']&&$locations&&$activities){$form('Associate an existing location with an activity','organisation',['location_id'=>$locationField,'activity_id'=>$activityField],[...$hidden,'action'=>'associate']);}
    if($tenant['can_manage']&&$activities){$form('Check synthetic operational readiness','organisation',['activity_id'=>$activityField],[...$hidden,'action'=>'enable'],'Check entitlement and permission');}
    if($tenant['can_manage']&&!empty($tenant['contacts'])){
        $contacts=[];foreach($tenant['contacts'] as $record){$contacts[$record['id']]=$record['name'];}
        $form('Invite a specific contact','organisation',['contact_id'=>$text('Contact',['type'=>'select','options'=>$contacts]),'email'=>$email,'role'=>$text('Optional staff scope',['type'=>'select','required'=>false,'options'=>[''=>'Contact link only','reader'=>'Organisation reader',...($locations?['location_manager'=>'Location manager']:[])]]),...($locations?['location_id'=>$locationField]:[])],[...$hidden,'action'=>'invite'],'Issue private synthetic invitation');
    }
    if($tenant['can_manage']){
        foreach($tenant['invitations'] as $invite){if($invite['state']==='consented'){$form('Confirm the intended individual','organisation',['evidence'=>$text('I verified this claimant through our existing relationship and checked the invitation scope.',['type'=>'checkbox'])],[...$hidden,'action'=>'confirm','invitation_id'=>$invite['id']],'Confirm link and accepted scope','confirm-'.$invite['id']);}}
        foreach($tenant['staff'] as $assignment){if($assignment['role_code']!=='owner'&&$assignment['revoked_at']===null){$form('End staff access ('.$assignment['role_code'].')','organisation',[],[...$hidden,'action'=>'revoke','assignment_id'=>$assignment['id']],'Revoke access','revoke-'.$assignment['id']);}}
    }
    if(!$tenant['can_manage']){$form('Leave staff access','organisation',[],[...$hidden,'action'=>'leave'],'Leave staff access');?><p>Ends your operational access only. Personal contact identity/history and real-world contracts remain separate.</p><?php }
    break;
}
?>
<footer class="hl-reference-footer mt-4"><?= $this->render('components/brand',['small'=>true,'responsive'=>false]) ?><span>Local M2 · No live operation</span><a href="#main">Back to top</a></footer>
</div></main></div></body></html>
