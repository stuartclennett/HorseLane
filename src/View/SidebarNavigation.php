<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Presentation defaults and route identities; never an authorisation boundary. */
final class SidebarNavigation
{
    public static function groupId(string $label):string
    {
        return strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$label),'-'));
    }

    public static function primary(?array $shell):?string
    {
        // Existing activity order is stable (ORDER BY id); mixed organisations get one default.
        return match($shell['types'][0]??null){'livery'=>'livery-management','club'=>'riding-club','venue'=>'facilities-hire','instructor'=>'events-tuition',default=>null};
    }

    public static function expanded(array $groups,?array $shell,string $surface,string $active):array
    {
        $defaults=$surface==='app'?['overview',self::primary($shell)]:['personal','welcome'];$open=[];
        foreach($groups as $label=>$items){$id=self::groupId($label);if($items&&(in_array($id,$defaults,true)||isset($items[$active]))){$open[]=$id;}}
        return $open;
    }

    /** An unrelated, public preference namespace, never an authentication/session credential. */
    public static function sessionScope(array &$session,?array $actor):string
    {
        if($actor===null){unset($session['sidebar_navigation']);return '';}
        $owner=(int)$actor['account_id'];$saved=$session['sidebar_navigation']??null;
        if(!is_array($saved)||($saved['owner']??null)!==$owner){$session['sidebar_navigation']=['owner'=>$owner,'scope'=>bin2hex(random_bytes(16))];}
        return $session['sidebar_navigation']['scope'];
    }

    public static function active(string $page,string $screen,string $invitationKind='share'):string
    {
        return match($page){
            'horses'=>match($screen){'locations','location-new'=>'locations','shared'=>'shared','invitations'=>$invitationKind==='link'?'yard-invitations':'horse-invitations',default=>'horses'},
            'livery'=>match($screen){'overview','horses','horse','horse-edit','horse-new','admit','associations','association','association-new','association-confirm'=>'horses','package','package-edit','package-new','packages'=>'packages','admissions','residency','transfer','depart'=>'admissions','customer','customer-edit','customer-new','customer-invite','customers'=>'customers',default=>''},
            'records'=>match($screen){'contact'=>'customers','admission'=>'arrival-requests','horse','yard-horse'=>'horses','personal-location'=>'locations',default=>$screen},
            'care'=>'care-'.$screen,
            'events'=>'events-'.match($screen){'items','reserve','generate','entry','order'=>'events','team-member','attendance'=>'teams','club-settings'=>'members','teaching-attendance','teaching-block'=>'teaching',default=>$screen},
            'bookings'=>in_array($screen,['list','detail','review','guest','verify'],true)?'bookings':'booking-'.match($screen){'rule','facility'=>'rules','block'=>'blocks','customer','customers'=>'policy',default=>$screen},
            'settings','password','email','email-confirm','logout'=>'settings',default=>$page
        };
    }
}
