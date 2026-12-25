<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Presentation only: command/read services remain the authorisation boundary. */
final class OrganisationNavigation
{
    public static function groups(?array $shell):array
    {
        $groups=[];$add=static function(string $group,string $key,string $label,string $url)use(&$groups){$groups[$group][$key]=compact('label','url');};
        if($shell){
            $id=(int)$shell['organisation']['id'];$c=$shell['capabilities'];$types=$shell['types'];$has=static fn($cap)=>!empty($c[$cap])||!empty($shell['sites'][$cap]);
            $r='/index.php/account/records?organisation='.$id.'&kind=';$l='/index.php/account/livery?organisation='.$id.'&view=';$e='/index.php/account/events?organisation='.$id.'&section=';$b='/index.php/account/bookings?organisation='.$id;$care='/index.php/account/care?organisation='.$id.'&section=';
            $add('Overview','dashboard','Dashboard','/index.php/account/dashboard?organisation='.$id);if($has('horse.read')||$has('facility.read')||$c['organisation.manage']||$shell['teaching']||$shell['teams']){$add('Overview','care-calendar','Calendar',$care.'calendar');}
            if(in_array('livery',$types,true)&&$has('horse.read')){foreach(['horses'=>'Horses','packages'=>'Livery packages','admissions'=>'Arrivals & history'] as $key=>$label){$add('Livery management',$key,$label,$l.$key);}if($has('horse.manage')){$add('Livery management','arrival-requests','Arrival requests',$r.'admission');}foreach(['overview'=>'Horse care overview','history'=>'Care history','due'=>'Care due','documents'=>'Documents','cases'=>'Ongoing cases','appointments'=>'Appointments & events'] as $key=>$label){$add('Horse care','care-'.$key,$label,$care.$key);}}
            if($has('contact.read')||$has('horse.read')){$add('People','customers',in_array('instructor',$types,true)?'Clients & customers':'Customers',in_array('livery',$types,true)?$l.'customers':$r.'contact&role=customer');}
            if(in_array('club',$types,true)){if($c['organisation.manage']){foreach(['members'=>'Club members','types'=>'Membership types','messages'=>'Club communication'] as $key=>$label){$add('Riding club','events-'.$key,$label,$e.$key);}}if($c['organisation.manage']||!empty($shell['teams'])){$add('Riding club','events-teams','Teams',$e.'teams');}}
            if($c['organisation.manage']||$has('location.manage')){$add('Shows','events-events','Shows',$e.'events&kind=competition');$add('Events & tuition','events-programmes','Lessons, clinics & activities',$e.'events&programme=other');}
            if(in_array('instructor',$types,true)&&$c['organisation.manage']){foreach(['instructors'=>'Instructors','availability'=>'Teaching availability','blocks'=>'Instructor unavailability'] as $key=>$label){$add('Events & tuition','events-'.$key,$label,$e.$key);}}
            if(!empty($shell['teaching'])){$add('Events & tuition','events-teaching','My teaching schedule',$e.'teaching');}
            if((in_array('venue',$types,true)||in_array('livery',$types,true)||count($shell['facilities'])>0)&&$has('facility.read')){$add('Facilities & hire','bookings','Bookings',$b);if($has('facility.manage')){$add('Facilities & hire','booking-planner','Day planner',$b.'&view=planner');}$add('Facilities & hire','booking-availability','Availability calendar',$b.'&view=availability');if($has('facility.manage')){foreach(['rules'=>'Availability rules','blocks'=>'Blocks & special events'] as $key=>$label){$add('Facilities & hire','booking-'.$key,$label,$b.'&view='.$key);}}if($c['organisation.manage']){$add('Facilities & hire','booking-policy','Booking policy & public venue',$b.'&view=policy');}}
            if($has('location.manage')){$add('Planning','care-rota','Staff rota',$care.'rota');}
            if($c['activity.read']){$add('Organisation','activity','Activities',$r.'activity');}if($has('location.read')){$add('Organisation','location','Locations',$r.'location');}if($has('facility.read')){$add('Organisation','facility','Facilities',$r.'facility');}if($c['contact.read']||$has('horse.read')){$add('Organisation','provider','Service providers',$r.'provider');}if($c['organisation.manage']){$add('Organisation','venue','External venues',$r.'venue');$add('Organisation','organisation','Organisation setup',$r.'organisation');}
        }
        $add('Organisation','organisations','Choose / create organisation','/index.php/account/organisations');$add('Organisation','invitation','Account invitations','/index.php/account/invitation');
        $add('Account','getting-started','Getting started','/index.php/account/getting-started'.($shell?'?organisation='.(int)$shell['organisation']['id']:''));
        $add('Account','settings','Account settings','/index.php/account/settings');$add('Account','care-notifications','Notifications','/index.php/account/care?section=notifications'.($shell?'&organisation='.(int)$shell['organisation']['id']:''));
        if(!empty($shell['selected_location'])){foreach($groups as &$items){foreach($items as &$item){if(preg_match('~/account/(dashboard|livery|care|bookings|events)\?~',$item['url'])&&str_contains($item['url'],'organisation='.(int)$shell['organisation']['id'])){$item['url'].='&location='.(int)$shell['selected_location'];}}unset($item);}unset($items);}
        return $groups;
    }
}
