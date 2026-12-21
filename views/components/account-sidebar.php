<?php
use HorseLane\Support\Html as H;
$link=static fn(string $label,string $url):array=>compact('label','url');$groups=[];$active='';$organisation=$organisationShell['organisation']??null;
if(!$actor){$groups['Welcome']=['login'=>$link('Sign in','/index.php/account/login'),'register'=>$link('Register independently','/index.php/account/register'),'recovery'=>$link('Recover account','/index.php/account/recovery')];$active=$page;}
elseif($surface==='app'){$groups=\HorseLane\View\OrganisationNavigation::groups($organisationShell??null);}
else{
    $groups['Overview']=['home'=>$link('Overview','/index.php/account/home')];
    $groups['My horses']=['horses'=>$link('Horses','/index.php/account/horses'),'locations'=>$link('Locations','/index.php/account/horses?view=locations')];
    $care='/index.php/account/care?section=';
    $groups['Horse care & planning']=['diary'=>$link('Diary','/index.php/account/diary')];foreach(['overview'=>'Horse care overview','history'=>'Care history','due'=>'Care due','documents'=>'Documents','cases'=>'Ongoing cases','appointments'=>'Appointments & events','calendar'=>'Calendar'] as $key=>$label){$groups['Horse care & planning']['care-'.$key]=$link($label,$care.$key);}
    $groups['Facilities & hire']=['bookings'=>$link('Bookings','/index.php/account/bookings')];
    $groups['Clubs, events & tuition']=['events-personal'=>$link('Memberships, entries & lessons','/index.php/account/events?section=personal'),'events-teaching'=>$link('My teaching schedule','/index.php/account/events?section=teaching')];
    $groups['My records']=['person'=>$link('My profile','/index.php/account/records?kind=person'),'provider'=>$link('Service providers','/index.php/account/records?kind=provider')];
    $groups['Shared horses and invitations']=['shared'=>$link('Shared with me','/index.php/account/horses?view=shared'),'horse-invitations'=>$link('Sharing invitations','/index.php/account/horses?view=invitations'),'yard-invitations'=>$link('Yard association invitations','/index.php/account/horses?view=invitations&kind=link'),'invitation'=>$link('Organisation invitations','/index.php/account/invitation'),'arrival-requests'=>$link('Arrival requests','/index.php/account/records?kind=admission')];
    $groups['Account']=['settings'=>$link('Account settings','/index.php/account/settings'),'care-notifications'=>$link('Notifications',$care.'notifications')];
}
if($actor){$active=match($page){
    'horses'=>match($screen){'locations','location-new'=>'locations','shared'=>'shared','invitations'=>($invitationKind??'share')==='link'?'yard-invitations':'horse-invitations',default=>'horses'},
    'livery'=>match($screen){'horse','horse-edit','horse-new','admit','association','association-new','association-confirm'=>'horses','package','package-edit','package-new','packages'=>'packages','admissions','residency','transfer','depart'=>'admissions','customer','customer-edit','customer-new','customer-invite','customers'=>'customers',default=>'dashboard'},
    'records'=>match($screen){'contact'=>'customers','admission'=>'arrival-requests','horse','yard-horse'=>'horses','personal-location'=>'locations',default=>$screen},
    'care'=>'care-'.$screen,
    'events'=>'events-'.match($screen){'items','reserve','generate','entry','order'=>'events','team-member','attendance'=>'teams','club-settings'=>'members','teaching-attendance','teaching-block'=>'teaching',default=>$screen},
    'bookings'=>in_array($screen,['list','detail','review','guest','verify'],true)?'bookings':'booking-'.match($screen){'rule','facility'=>'rules','block'=>'blocks','customer','customers'=>'policy',default=>$screen},
    'settings','password','email','email-confirm','logout'=>'settings',default=>$page};}
?>
<aside class="offcanvas-lg offcanvas-start hl-sidebar hl-account-sidebar" tabindex="-1" id="account-menu" aria-labelledby="account-nav-title"><div class="offcanvas-header"><h2 class="h5" id="account-nav-title">Portal navigation</h2><button class="btn-close" type="button" data-bs-dismiss="offcanvas" data-bs-target="#account-menu" aria-label="Close navigation"></button></div><div class="offcanvas-body">
<?php if($surface==='app'&&$organisation!==null): ?><p class="small px-2"><a href="/index.php/account/dashboard?organisation=<?= (int)$organisation['id'] ?>"><strong><?= H::escape($organisation['name']) ?></strong></a></p><?php endif; ?>
<nav class="nav flex-column" aria-label="Portal navigation"><?php foreach($groups as $group=>$items): ?><div class="hl-account-nav-group"><?php if($group==='Shared horses and invitations'): ?><details<?= isset($items[$active])?' open':'' ?>><summary class="hl-nav-group-title"><?= H::escape($group) ?></summary><?php else: ?><h2 class="hl-nav-group-title"><?= H::escape($group) ?></h2><?php endif; ?><?php foreach($items as $key=>$item): ?><a class="nav-link<?= $active===$key?' active':'' ?>" href="<?= H::escape($item['url']) ?>"<?= $active===$key?' aria-current="page"':'' ?>><?= H::escape($item['label']) ?></a><?php endforeach; ?><?php if($group==='Shared horses and invitations'): ?></details><?php endif; ?><?php if($group==='Account'): ?><?= $this->render('components/signout-button',['csrf'=>$csrf]) ?><?php endif; ?></div><?php endforeach; ?></nav>
</div></aside>
