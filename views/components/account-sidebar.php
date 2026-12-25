<?php
use HorseLane\Support\Html as H;
$link=static fn(string $label,string $url):array=>compact('label','url');$groups=[];$active='';$organisation=$organisationShell['organisation']??null;
if(!$actor){$groups['Welcome']=['login'=>$link('Sign in','/index.php/account/login'),'register'=>$link('Create account','/index.php/account/register'),'recovery'=>$link('Recover account','/index.php/account/recovery')];$active=$page;}
elseif($surface==='app'){$groups=\HorseLane\View\OrganisationNavigation::groups($organisationShell??null);}
else{
    $care='/index.php/account/care?section=';
    $groups['Personal']=['home'=>$link('Home','/index.php/account/home'),'horses'=>$link('My horses','/index.php/account/horses'),'diary'=>$link('Diary','/index.php/account/diary'),'care-overview'=>$link('Health & care',$care.'overview'),'care-calendar'=>$link('Calendar',$care.'calendar'),'bookings'=>$link('Bookings','/index.php/account/bookings'),'events-personal'=>$link('Events & results','/index.php/account/events?section=personal')];
    $groups['Care records']=['care-history'=>$link('Care history',$care.'history'),'care-due'=>$link('Care due',$care.'due'),'care-documents'=>$link('Documents',$care.'documents'),'care-cases'=>$link('Ongoing care',$care.'cases'),'care-appointments'=>$link('Appointments',$care.'appointments')];
    $groups['My records']=['locations'=>$link('Locations','/index.php/account/horses?view=locations'),'person'=>$link('My profile','/index.php/account/records?kind=person'),'provider'=>$link('Service providers','/index.php/account/records?kind=provider'),'events-teaching'=>$link('My teaching schedule','/index.php/account/events?section=teaching')];
    $groups['Shared horses and invitations']=['shared'=>$link('Shared with me','/index.php/account/horses?view=shared'),'horse-invitations'=>$link('Sharing invitations','/index.php/account/horses?view=invitations'),'yard-invitations'=>$link('Yard association invitations','/index.php/account/horses?view=invitations&kind=link'),'invitation'=>$link('Organisation invitations','/index.php/account/invitation'),'arrival-requests'=>$link('Arrival requests','/index.php/account/records?kind=admission')];
    $groups['Account']=['getting-started'=>$link('Getting started','/index.php/account/getting-started'),'settings'=>$link('Account settings','/index.php/account/settings'),'care-notifications'=>$link('Notifications',$care.'notifications')];
}
if($actor){$active=\HorseLane\View\SidebarNavigation::active($page,$screen??'', $invitationKind??'share');}
$expanded=\HorseLane\View\SidebarNavigation::expanded($groups,$organisationShell??null,$surface,$active);
$navigationScope=empty($sidebarSessionScope)?'':$sidebarSessionScope.':'.$surface.':'.($organisation['id']??'personal').':'.(\HorseLane\View\SidebarNavigation::primary($organisationShell??null)??'none');
?>
<aside class="offcanvas-lg offcanvas-start hl-sidebar hl-account-sidebar" tabindex="-1" id="account-menu" aria-labelledby="account-nav-title"><div class="offcanvas-header"><h2 class="h5" id="account-nav-title">Portal navigation</h2><button class="btn-close" type="button" data-bs-dismiss="offcanvas" data-bs-target="#account-menu" aria-label="Close navigation"></button></div><div class="offcanvas-body">
<?php if($surface==='app'&&$organisation!==null&&$page!=='dashboard'): ?><p class="small px-2"><a href="/index.php/account/dashboard?organisation=<?= (int)$organisation['id'] ?>"><strong><?= H::escape($organisation['name']) ?></strong></a></p><?php endif; ?>
<nav class="nav flex-column" aria-label="Portal navigation" data-sidebar-state="<?= H::escape($navigationScope) ?>" data-nav-destination="<?= H::escape($active) ?>"><?= $this->render('components/sidebar-groups',['groups'=>$groups,'active'=>$active,'expanded'=>$expanded,'csrf'=>$csrf]) ?></nav>
</div></aside>
