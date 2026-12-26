<?php
use HorseLane\Support\Html as H;
$titles=['register'=>'Create your HorseLane account','verify'=>'Verify your email','login'=>'Sign in','home'=>'Your HorseLane','recovery'=>'Recover your account','reset'=>'Reset your password','password'=>'Change password','email'=>'Change login email','email-confirm'=>'Verify your new email','settings'=>'Account settings','logout'=>'Sign out','organisations'=>'Your organisations','organisation'=>'Organisation workspace','invitation'=>'Accept an invitation','horses'=>'My horses','livery'=>'Horses and livery'];
$titles['dashboard']=$organisationShell['organisation']['name']??'Organisation dashboard';
$text=static fn(string $label,array $extra=[]):array=>['label'=>$label,...$extra];
$email=$text('Email address',['type'=>'email','autocomplete'=>'username','help'=>'Use a fictional address ending in .example.']);
$password=$text('Password',['type'=>'password','autocomplete'=>'new-password','help'=>'15 to 128 characters. Paste and password managers are supported.']);
$code=$text('Verification code',['autocomplete'=>'one-time-code','help'=>'Paste the code from the private synthetic mailbox. Codes are never placed in URLs.']);
$types=$text('Activity type',['type'=>'select','options'=>['livery'=>'Livery','club'=>'Riding club','venue'=>'Venue','instructor'=>'Equestrian instructor']]);
$timezone=$text('Time zone',['value'=>'Europe/London']);
$values=$values??[];
$selectedCustomer=$selectedCustomer??null;$search=$search??'';$screen=$screen??($page==='horses'?'list':'overview');$entity=$entity??null;$siteFilter=$siteFilter??null;$packageFilter=$packageFilter??null;$invitationKind=$invitationKind??'share';
$form=function(string $legend,string $target,array $fields,array $hidden=[],?string $button=null,string $formId='')use($csrf,$fieldErrors,$postedAction,$page,$error,$values,$screen,$entity,$siteFilter,$invitationKind,$data):void{
    if(in_array($target,['horses','livery'],true)){$hidden+=['_screen'=>$screen,'_kind'=>$invitationKind];if($entity!==null){$hidden+=['_entity'=>$entity];}if($siteFilter!==null){$hidden+=['_location'=>$siteFilter];}}
    $formId=$formId!==''?$formId:(in_array($target,['organisation','horses','livery'],true)?($hidden['action']??$target):$target);
    if(isset($hidden['operation'])){$hidden['operation']=hash('sha256',$hidden['operation'].'|'.$formId);}
    $active=$error!==null&&(!in_array($page,['organisation','horses','livery'],true)||$formId===$postedAction);
    if($active||($error===null&&in_array($page,['verify','login'],true))){foreach($fields as $key=>&$field){if(isset($values[$key])&&!in_array($field['type']??'text',['password','checkbox'],true)){$field['value']=$values[$key];}}unset($field);}
    $cancelHref=$target==='organisations'?'/index.php/account/organisations':null;
    if($target==='horses'){$back=match($screen){'edit','placement','placement-end'=>'detail','share-new'=>'detail','arrangement-end'=>'arrangement','location-new'=>'locations',default=>'list'};$cancelHref='/index.php/account/horses?'.http_build_query(array_filter(['view'=>$back,'id'=>in_array($back,['detail','sharing','arrangement'],true)?$entity:null],static fn($v)=>$v!==null));}
    if($target==='livery'){$back=match($screen){'horse-edit','admit'=>'horse','package-edit'=>'package','customer-edit','customer-invite'=>'customer','transfer','depart'=>'residency','association-confirm'=>'association','association-new'=>'associations','customer'=>'customer','horse-new'=>'horses','package-new'=>'packages','customer-new'=>'customers',default=>'overview'};$backId=$entity;if(in_array($screen,['transfer','depart'],true)){foreach($data['livery']['residencies']??[] as $period){if((int)$period['id']===$entity){$back='horse';$backId=(int)$period['horse_id'];break;}}}$cancelHref='/index.php/account/livery?'.http_build_query(array_filter(['organisation'=>$hidden['organisation_id']??null,'view'=>$back,'id'=>in_array($back,['horse','package','customer','residency','association'],true)?$backId:null,'location'=>$siteFilter],static fn($v)=>$v!==null));}
    $hideLegend=in_array($screen,['depart','transfer','admit','association','association-confirm','placement-end','arrangement','arrangement-end'],true);
    echo $this->render('components/account-form',compact('legend','target','fields','hidden','button','formId','csrf','fieldErrors','active','cancelHref','hideLegend'));
};
?>
<?= $this->render('layouts/head',['title'=>$titles[$page]]) ?>
<?= $this->render('components/topbar',['context'=>$surface==='my'?'Personal portal':'Organisation portal','mobileTarget'=>'account-menu','brandHref'=>'/index.php/account/home','identity'=>$actor,'accountLayout'=>true]) ?>
<div class="hl-shell hl-account-shell">
<?= $this->render('components/account-sidebar',compact('actor','surface','page','screen','data','invitationKind','csrf')) ?>
<main id="main" class="hl-workspace"><div class="<?= $page==='livery'&&$screen==='customers'?'hl-collection-page ':'' ?>hl-page-width<?= in_array($page,['login','register','verify','recovery','reset','password','email','email-confirm'],true)?' hl-auth-width':'' ?>">
<?= $this->render('components/account-heading',compact('titles','page','screen','entity','data','surface','actor','siteFilter')) ?>
<?php if($page!=='dashboard'):$crumbs=[['label'=>$surface==='my'?'Personal portal':'Organisations','href'=>$surface==='my'?'/index.php/account/home':'/index.php/account/organisations']];$context=$data['tenant']['organisation']??null;if($context){$crumbs[]=['label'=>$context['name'],'href'=>'/index.php/account/dashboard?organisation='.(int)$context['id']];}if($page==='horses'){$crumbs[]=['label'=>'Horses','href'=>'/index.php/account/horses'];}if($page==='livery'){$crumbs[]=['label'=>'Horses and livery','href'=>'/index.php/account/livery?organisation='.(int)($context['id']??0)];}$crumbs[]=['label'=>ucfirst(str_replace('-',' ',in_array($page,['horses','livery'],true)?$screen:$page))];echo $this->render('components/breadcrumbs',['items'=>$crumbs]);endif; ?>

<?php $feedbackTargets=[];foreach(array_keys($fieldErrors) as $key){if(in_array($key,['','revision','version','operation','action'],true)){continue;}$feedbackTargets[$key]=($page==='livery'&&$screen==='customers')?'customers-filter-'.$key:'form-'.(in_array($page,['organisation','horses','livery'],true)?$postedAction:$page).'-'.$key;} ?>
<?= \HorseLane\View\FieldFeedback::summary($error,$fieldErrors,$feedbackTargets) ?>
<?php if(is_string($notice)): ?><div class="alert alert-success" role="status"><?= H::escape($notice) ?></div><?php endif; ?>
<?php
switch($page){
case 'dashboard':
    echo $this->render('organisation-dashboard',['dashboard'=>$data['dashboard'],'shell'=>$organisationShell,'logo'=>$data['organisation_logo']??null,'business'=>$data['business_dashboard']??null]);break;
case 'horses':
    if($surface!=='my'){ ?><p>Use the personal portal for private horse records.</p><?php break; }
    echo $this->render('horses',['providers'=>$data['horse_providers']??[],'records'=>$data['horses'],'offers'=>$data['horse_offers']??[],'screen'=>$screen,'entity'=>$entity,'kind'=>$invitationKind,'form'=>$form,'text'=>$text,'email'=>$email,'operation'=>$operation,'search'=>$search,'overview'=>$data['personal_overview']??null]);break;
case 'livery':
    if($surface!=='app'||!isset($data['livery'],$data['tenant'])){ ?><p>Choose an organisation first.</p><a href="/index.php/account/organisations">Open organisations</a><?php break; }
    echo $this->render('livery',['providers'=>$data['horse_providers']??[],'organisationLogo'=>$data['organisation_logo']??null,'collectionErrors'=>$fieldErrors,'records'=>$data['livery'],'tenant'=>$data['tenant'],'organisations'=>$data['organisations']??[],'screen'=>$screen,'entity'=>$entity,'siteFilter'=>$siteFilter,'packageFilter'=>$packageFilter,'selectedCustomer'=>$selectedCustomer,'form'=>$form,'text'=>$text,'email'=>$email,'operation'=>$operation,'search'=>$search,'overview'=>$data['personal_overview']??null]);break;
case 'settings': ?>
<?= $this->render('components/theme-settings',compact('csrf','surface','fieldErrors')) ?>
<p>Manage your profile and sign-in. Your personal and organisation portals use the same account.</p><ul class="list-group"><?php if($developmentPages??false): ?><li class="list-group-item"><a href="https://app.horselane.test/index.php/design-system">Design reference</a></li><?php endif; ?><li class="list-group-item"><a href="/index.php/account/password">Change password</a></li><li class="list-group-item"><a href="/index.php/account/email">Change login email</a></li><li class="list-group-item"><?= $this->render('components/signout-button',['csrf'=>$csrf,'everywhere'=>true]) ?><p class="small mb-0 mt-2">Ends all your HorseLane portal sessions.</p></li><li class="list-group-item"><a href="<?= $surface==='my'?'https://app.horselane.test/index.php/account/login':'https://my.horselane.test/index.php/account/login' ?>">Open <?= $surface==='my'?'organisation':'personal' ?> portal (same account, separate sign-in)</a></li></ul><?php break;
case 'register': ?>
<p>Create your own account and keep your horses here, wherever they live. You do not need a yard or club invitation.</p>
<?php $form('Create your account','register',['name'=>$text('Display name',['autocomplete'=>'name']),'email'=>$email,'password'=>$password,'age'=>$text('I am at least 16 and am registering my own account.',['type'=>'checkbox','help'=>'Younger participants use an authorised adult representation workflow when available.'])],[],'Request verification code');break;
case 'verify':$form('Verify in this browser','verify',['email'=>$email,'code'=>$code],[],'Verify email');break;
case 'login':$form('Sign in with your account','login',['email'=>$email,'password'=>$text('Password',['type'=>'password','autocomplete'=>'current-password'])],[],'Sign in');break;
case 'recovery':$form('Request a recovery code','recovery',['email'=>$email],[],'Request code');break;
case 'reset':$form('Choose a new password','reset',['email'=>$email,'code'=>$code,'password'=>$password],[],'Reset password');break;
case 'password':$form('Confirm your password','password',['current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password']),'password'=>$password],[],'Change password and sign out everywhere');break;
case 'email':$form('Verify a new login address','email',['email'=>$email,'current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password'])],[],'Request new-address code');break;
case 'email-confirm':$form('Confirm new login address','email-confirm',['code'=>$code,'current_password'=>$text('Current password',['type'=>'password','autocomplete'=>'current-password'])],[],'Confirm email and sign out everywhere');break;
case 'invitation':
    $offer=$data['offer']??null;
    if($offer){ ?><section class="hl-panel p-3 mb-4"><h2 class="h4">Invitation from <?= H::escape($offer['organisation']) ?></h2><p>Contact named in the invitation: <strong><?= H::escape($offer['contact']) ?></strong>.</p><p>Staff access: <strong><?= H::escape(['reader'=>'Organisation reader','location_manager'=>'Location manager'][(string)($offer['role_code']??'')]??'None — contact link only') ?></strong><?= $offer['location']?' at '.H::escape($offer['location']):'' ?>.</p></section><?php
        $form('Your agreement','invitation',['link_consent'=>$text('This is my contact record. I agree to link it to my HorseLane account.',['type'=>'checkbox']),...($offer['role_code']!==null?['grant_consent'=>$text('I accept the staff role and locations shown above.',['type'=>'checkbox'])]:[])],['action'=>'consent','invitation_id'=>$offer['id']],'Confirm agreement','invitation-consent');
    }
    $form('Review an invitation code','invitation',['code'=>$code],['action'=>'review'],'Review invitation'); ?>
<p>The organisation must separately verify and confirm you. Consent alone grants no contact history or staff permissions. If you have not registered yet, sign out and register independently with the invited address first.</p><?php break;
case 'home': if($surface==='my'&&isset($data['personal_overview'])){echo $this->render('personal-home',compact('data'));break;} ?>
<section class="hl-panel p-4 mb-4"><h2 class="h4">Your independent personal account</h2><p>Organisation associations are optional. This account remains yours when joining or leaving organisations. You can keep personal horses and independent locations without one.</p><?php if($surface==='my'): ?><a class="btn btn-primary" href="/index.php/account/horses">Manage my horses</a><?php endif; ?></section>
<?php if($surface==='app'): ?><a class="btn btn-primary mb-4" href="/index.php/account/organisations">Open or create an organisation</a><?php endif; ?>
<section class="hl-panel p-4"><h2 class="h4">Your connected organisations</h2><?php if(empty($data['links'])): ?><p>You are not connected to a yard or club. You can still manage your own horses.</p><?php else: ?><ul><?php foreach($data['links'] as $link): ?><li><?= H::escape($link['organisation']) ?> — <?= H::escape($link['contact']) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php break;
case 'organisations':
case 'organisation':
    if($surface!=='app'){ ?><p>Organisation management uses a separate secure session with the same account.</p><a class="btn btn-primary" href="https://app.horselane.test/index.php/account/login">Open organisation sign-in</a><?php break; }
    if(!($page==='organisations'&&$screen==='new')&&!empty($data['organisations'])){$options=[];foreach($data['organisations'] as $org){$options[$org['id']]=$org['name'].(!empty($org['activity_types'])?' — '.str_replace(['instructor','livery','venue','club'],['Tuition','Livery','Venue','Riding club'],$org['activity_types']):'');}$form('Choose organisation','organisation',['organisation_id'=>$text('Organisation',['type'=>'select','options'=>$options])],['action'=>'select'],'Open','select');}
    if($page==='organisations'){$allowance=$data['creation_allowance']??['can_create'=>false,'used'=>0,'limit'=>null];
        if($screen==='new'){
            if($allowance['can_create']){$form('Create your organisation','organisations',['name'=>$text('Organisation name'),'type'=>[...$types,'help'=>'Choose the first activity. You can add other activities later.'],'timezone'=>$timezone],['operation'=>$operation,'_screen'=>'new'],'Create organisation');}
            else{ ?><p>You cannot create another organisation with the current account allowance.</p><a href="/index.php/account/organisations">Back to your organisations</a><?php }
        }else{ ?><section class="hl-panel p-3"><h2 class="h4">Start an organisation</h2><p>A yard, club, venue or teaching business can use the same account. Employment or club membership does not use your creation allowance.</p><?php if($allowance['can_create']): ?><a class="btn btn-primary" href="/index.php/account/organisations?view=new">Create organisation</a><?php endif; ?><a class="btn btn-outline-primary" href="/index.php/account/getting-started">Getting started</a></section><?php }
        break;
    }
    $tenant=$data['tenant']??null;
    if(!$tenant){ ?><p>Choose an organisation from your authorised list first.</p><?php break; }
    $org=$tenant['organisation'];$hidden=['organisation_id'=>$org['id'],'operation'=>$operation];
    ?><p>Draft configuration — no commercial activation, publication or billing.</p><nav class="d-flex flex-wrap gap-3 mb-4" aria-label="Organisation sections"><a href="#business">Activities</a><a href="#locations">Locations and facilities</a><?php if($tenant['can_manage']): ?><a href="#people">Customers and staff</a><?php endif; ?></nav>
    <div class="row g-4"><?php foreach(['activities'=>'Activities','locations'=>'Locations','facilities'=>'Facilities','contacts'=>'People & contacts'] as $section=>$label): ?><section class="col-12 col-md-6"><div class="hl-panel p-3 h-100"><h3 class="h5"><?= H::escape($label) ?></h3><?php if(empty($tenant[$section])): ?><p class="hl-muted">No accessible records.</p><?php else: ?><ul><?php foreach($tenant[$section] as $record): ?><li><?= H::escape($record['name']??$record['type']) ?></li><?php endforeach; ?></ul><?php endif; ?></div></section><?php endforeach; ?></div>
    <?php
    $locations=[];$facilityLocations=[];foreach($tenant['locations'] as $record){$locations[$record['id']]=$record['name'];if($record['can_manage_facilities']){$facilityLocations[$record['id']]=$record['name'];}}
    $activities=[];foreach($tenant['activities'] as $record){$activities[$record['id']]=$record['name'];}
    $locationField=$text('Location',['type'=>'select','options'=>$locations]);$activityField=$text('Activity',['type'=>'select','options'=>$activities]);
    ?><section id="locations" class="mt-4"><h3>Locations and facilities</h3><?php
    foreach($tenant['locations'] as $location){if($location['can_manage']){$form('Rename '.$location['name'],'organisation',['name'=>$text('Location name',['value'=>$location['name']])],[...$hidden,'action'=>'rename','location_id'=>$location['id'],'version'=>$location['version']],'Save location','rename-'.$location['id']);}}
    foreach($tenant['facilities'] as $facility){if($facility['can_manage']){$form('Facility at '.($locations[$facility['location_id']]??'location'),'organisation',['name'=>$text('Facility name',['value'=>$facility['name']])],[...$hidden,'action'=>'rename-facility','facility_id'=>$facility['id'],'version'=>$facility['version']],'Save facility name','rename-facility-'.$facility['id']);}}
    if($tenant['can_manage']){
        ?><p class="mt-4">A premises-free club can keep zero locations. Adding a location creates no activity or subscription.</p><?php
        $form('Add a location','organisation',['name'=>$text('Location name'),'timezone'=>$timezone],[...$hidden,'action'=>'location']);
    }
    if($facilityLocations){$form('Add individual facilities','organisation',['location_id'=>$text('Location',['type'=>'select','options'=>$facilityLocations]),'type'=>$text('Facility type',['type'=>'select','options'=>['indoor_arena'=>'Indoor arena','outdoor_school'=>'Outdoor school','horse_shower'=>'Horse shower']]),'quantity'=>$text('Quantity (0–50)',['type'=>'number','value'=>'1'])],[...$hidden,'action'=>'facilities']);}
    ?></section><section id="business" class="mt-4"><h3>Business activities</h3><ul><?php foreach($tenant['activities'] as $activity): ?><li><?= H::escape($activity['name']) ?> (<?= H::escape($activity['type']) ?>) — <?= H::escape($activity['state']) ?><?php foreach($tenant['associations'] as $association){if($association['activity_id']===$activity['id']){echo ' · '.H::escape($locations[$association['location_id']]??'');}} ?></li><?php endforeach; ?></ul><?php
    if($tenant['can_manage']){$form('Add another activity','organisation',['type'=>$types,'name'=>$text('Activity name')],[...$hidden,'action'=>'activity']);}
    if($tenant['can_manage']&&$locations&&$activities){$form('Associate an existing location with an activity','organisation',['location_id'=>$locationField,'activity_id'=>$activityField],[...$hidden,'action'=>'associate']);}
    if($tenant['can_manage']&&$activities){$form('Check local test access','organisation',['activity_id'=>$activityField],[...$hidden,'action'=>'enable'],'Check activity access');}
    ?></section><?php if($tenant['can_manage']): ?><section id="people" class="mt-4"><h3>Customers and staff</h3><p>Customer records can exist without an account. Sharing an email never links two people automatically.</p><ul><?php foreach($tenant['contacts'] as $contact): ?><li><?= H::escape($contact['name']) ?> — <?= H::escape($contact['email']??'No email recorded') ?> · <?= $contact['active_link_id']!==null?'Confirmed account link':'Not linked to an account' ?></li><?php endforeach; ?></ul><?php
        $form('Create a customer/contact record','organisation',['name'=>$text('Contact name'),'email'=>[...$email,'required'=>false],'independent'=>$text('Eligible for independent contact linking (16 or over)',['type'=>'checkbox','required'=>false])],[...$hidden,'action'=>'contact']);
        foreach($tenant['contacts'] as $contact){$form('Edit '.$contact['name'],'organisation',['name'=>$text('Contact name',['value'=>$contact['name']]),'email'=>[...$email,'required'=>false,'value'=>$contact['email']??''],'independent'=>$text('Confirmed eligible for independent linking (16 or over)',['type'=>'checkbox','required'=>false,'checked'=>(bool)$contact['independent_claim_allowed']])],[...$hidden,'action'=>'contact-edit','contact_id'=>$contact['id'],'revision'=>\HorseLane\Organisations\OrganisationService::contactRevision($contact)],'Update organisation contact','contact-edit-'.$contact['id']);}
    endif;
    if($tenant['can_manage']&&!empty($tenant['contacts'])){
        $contacts=[];foreach($tenant['contacts'] as $record){$contacts[$record['id']]=$record['name'];}
        $form('Invite a specific contact','organisation',['contact_id'=>$text('Contact',['type'=>'select','options'=>$contacts]),'email'=>$email,'role'=>$text('Staff access (optional)',['type'=>'select','required'=>false,'options'=>[''=>'Contact link only','reader'=>'Organisation reader',...($locations?['location_manager'=>'Location manager']:[])]]),...($locations?['location_id'=>$locationField]:[])],[...$hidden,'action'=>'invite'],'Issue private synthetic invitation');
    }
    if($tenant['can_manage']){
        ?><h4>Invitations</h4><?php foreach($tenant['invitations'] as $invite){ ?><p><?= H::escape($invite['contact_name']) ?> · <?= H::escape($invite['role_code']??'contact link only') ?><?= $invite['location_id']?' · '.H::escape($locations[$invite['location_id']]??'restricted location'):'' ?> · <?= H::escape($invite['state']) ?></p><?php if($invite['state']==='consented'){$form('Confirm '.$invite['contact_name'],'organisation',['evidence'=>$text('I know this person through our organisation and have checked the access shown above.',['type'=>'checkbox'])],[...$hidden,'action'=>'confirm','invitation_id'=>$invite['id']],'Confirm connection and staff access','confirm-'.$invite['id']);}}
        ?><h4>Staff access</h4><?php foreach($tenant['staff'] as $assignment){ ?><p><?= H::escape($assignment['display_name']) ?> · <?= H::escape($assignment['role_code']) ?> · <?= H::escape($assignment['location_id']!==null?($locations[$assignment['location_id']]??'Restricted location'):'All organisation locations') ?> · <?= $assignment['revoked_at']!==null?'Ended':'Current' ?></p><?php if($assignment['role_code']!=='owner'&&$assignment['revoked_at']===null){$form('End access for '.$assignment['display_name'],'organisation',[],[...$hidden,'action'=>'revoke','assignment_id'=>$assignment['id']],'Revoke access','revoke-'.$assignment['id']);}}
        ?></section><?php
    }
    if(!$tenant['can_manage']){$form('Leave staff access','organisation',[],[...$hidden,'action'=>'leave'],'Leave staff access');?><p>Ends your organisation access. Your personal account, history and real-world contracts remain separate.</p><?php }
    break;
}
?>

</div></main></div><?= $this->render('components/application-footer') ?></body></html>
