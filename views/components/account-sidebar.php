<?php
use HorseLane\Support\Html as H;
$groups=[];$active='';$organisation=$data['tenant']['organisation']??$data['navigation_organisation']??null;
$link=static fn(string $label,string $url):array=>compact('label','url');
if(!$actor){$groups['Welcome']=['login'=>$link('Sign in','/index.php/account/login'),'register'=>$link('Register independently','/index.php/account/register'),'recovery'=>$link('Recover account','/index.php/account/recovery')];$active=$page;}
else{
    if($surface==='my'){
        $groups['My horses']=['horses'=>$link('Horses','/index.php/account/horses'),'locations'=>$link('Locations','/index.php/account/horses?view=locations'),'shared'=>$link('Shared with me','/index.php/account/horses?view=shared'),'horse-invitations'=>$link('Horse invitations','/index.php/account/horses?view=invitations')];
        if($page==='horses'){$active=match($screen){'locations','location-new'=>'locations','shared'=>'shared','invitations'=>'horse-invitations',default=>'horses'};}
        unset($groups['My horses']['horse-invitations'],$groups['My horses']['shared']);
        $groups['Overview']=['home'=>$link('Overview','/index.php/account/home')];
        $groups['Shared horses and invitations']=['shared'=>$link('Shared with me','/index.php/account/horses?view=shared'),'horse-invitations'=>$link('Sharing invitations','/index.php/account/horses?view=invitations'),'yard-invitations'=>$link('Yard association invitations','/index.php/account/horses?view=invitations&kind=link'),'invitation'=>$link('Organisation invitations','/index.php/account/invitation')];
        if($page==='horses'&&$screen==='invitations'&&($invitationKind??'share')==='link'){$active='yard-invitations';}
    }else{
        if($organisation!==null){$base='/index.php/account/livery?organisation='.(int)$organisation['id'].'&view=';$groups['Daily operations']=[];foreach(['overview'=>'Overview','horses'=>'Horses','customers'=>'Customers','packages'=>'Livery packages','admissions'=>'Arrivals & history'] as $key=>$label){$groups['Daily operations'][$key]=$link($label,$key==='customers'?'/index.php/account/records?kind=contact&role=customer&organisation='.(int)$organisation['id']:$base.$key);}
            if($page==='livery'){$active=match($screen){'horse','horse-edit','horse-new','admit'=>'horses','package','package-edit','package-new'=>'packages','admissions','residency','transfer','depart'=>'admissions','customer','customer-edit','customer-new','customer-invite'=>'customers','association','association-new','association-confirm'=>'horses',default=>'overview'};}}
        $groups['Organisation']=['organisations'=>$link('Choose / create organisation','/index.php/account/organisations'),'organisation'=>$link('Organisation setup',$organisation!==null?'/index.php/account/records?kind=organisation&organisation='.(int)$organisation['id']:'/index.php/account/organisation'),'invitation'=>$link('Account invitations','/index.php/account/invitation')];
    }
    $bookingBase='/index.php/account/bookings'.($organisation!==null?'?organisation='.(int)$organisation['id']:'');
    $groups['Facilities & hire']=['bookings'=>$link('Bookings',$bookingBase)];if($surface==='app'&&$organisation!==null){foreach(['availability'=>'Availability calendar','rules'=>'Availability rules','blocks'=>'Blocks & special events','policy'=>'Booking policy & public venue'] as $key=>$label){$groups['Facilities & hire']['booking-'.$key]=$link($label,$bookingBase.'&view='.$key);}}if($page==='bookings'){$active=in_array($screen,['list','detail','review','guest','verify'],true)?'bookings':'booking-'.match($screen){'rule','facility'=>'rules','block'=>'blocks','customer','customers'=>'policy',default=>$screen};}
    if($surface==='my'){
        $groups['My records']=['person'=>$link('My profile','/index.php/account/records?kind=person'),'provider'=>$link('Service providers','/index.php/account/records?kind=provider')];
    }elseif($organisation!==null){
        $recordsBase='/index.php/account/records?organisation='.(int)$organisation['id'].'&kind=';
        $groups['Records']=[];foreach(['activity'=>'Activities','location'=>'Locations','facility'=>'Facilities','provider'=>'Service providers','venue'=>'External venues'] as $key=>$label){$groups['Records'][$key]=$link($label,$recordsBase.$key);}
    }
    if($surface==='my'){$groups['Shared horses and invitations']['arrival-requests']=$link('Arrival requests','/index.php/account/records?kind=admission');}
    elseif($organisation!==null){$groups['Daily operations']['arrival-requests']=$link('Arrival requests','/index.php/account/records?kind=admission&organisation='.(int)$organisation['id']);}
    if($surface==='my'){$groups['Horse care & planning']['diary']=$link('Diary','/index.php/account/diary');}
    $careBase='/index.php/account/care?'.($surface==='app'&&$organisation!==null?'organisation='.(int)$organisation['id'].'&':'').'section=';
    $groups['Horse care & planning']=($groups['Horse care & planning']??[])+['care-overview'=>$link('Horse care overview',$careBase.'overview'),'care-history'=>$link('Care history',$careBase.'history'),'care-due'=>$link('Care due',$careBase.'due'),'care-documents'=>$link('Documents',$careBase.'documents'),'care-cases'=>$link('Ongoing cases',$careBase.'cases'),'care-appointments'=>$link('Appointments & events',$careBase.'appointments'),'care-calendar'=>$link('Calendar',$careBase.'calendar')];
    if($surface==='app'){$groups['Horse care & planning']['care-rota']=$link('Staff rota',$careBase.'rota');}
    $groups['Account']=['settings'=>$link('Account settings','/index.php/account/settings'),'care-notifications'=>$link('Notifications','/index.php/account/care?'.($surface==='app'&&$organisation!==null?'organisation='.(int)$organisation['id'].'&':'').'section=notifications')];
    if($page==='care'){$active='care-'.$screen;}elseif(in_array($page,['settings','password','email','email-confirm','logout'],true)){$active='settings';}elseif($page==='records'){$active=match($screen){'contact'=>'customers','admission'=>'arrival-requests','horse','yard-horse'=>'horses','personal-location'=>'locations',default=>$screen};}elseif(!in_array($page,['horses','livery'],true)){$active=$page;}
}
?>
<aside class="offcanvas-lg offcanvas-start hl-sidebar hl-account-sidebar" tabindex="-1" id="account-menu" aria-labelledby="account-nav-title"><div class="offcanvas-header"><h2 class="h5" id="account-nav-title">Portal navigation</h2><button class="btn-close" type="button" data-bs-dismiss="offcanvas" data-bs-target="#account-menu" aria-label="Close navigation"></button></div><div class="offcanvas-body">
<?php if($surface==='app'&&$organisation!==null): ?><p class="small px-2"><strong><?= H::escape($organisation['name']) ?></strong></p><?php endif; ?>
<nav class="nav flex-column" aria-label="Portal navigation"><?php foreach($groups as $group=>$items): ?><div class="hl-account-nav-group"><?php if($group==='Shared horses and invitations'): ?><details<?= isset($items[$active])?' open':'' ?>><summary class="hl-nav-group-title"><?= H::escape($group) ?></summary><?php else: ?><h2 class="hl-nav-group-title"><?= H::escape($group) ?></h2><?php endif; ?><?php foreach($items as $key=>$item): ?><a class="nav-link<?= $active===$key?' active':'' ?>" href="<?= H::escape($item['url']) ?>"<?= $active===$key?' aria-current="page"':'' ?>><?= H::escape($item['label']) ?></a><?php endforeach; ?><?php if($group==='Shared horses and invitations'): ?></details><?php endif; ?><?php if($group==='Account'): ?><?= $this->render('components/signout-button',['csrf'=>$csrf]) ?><?php endif; ?></div><?php endforeach; ?></nav>
</div></aside>
