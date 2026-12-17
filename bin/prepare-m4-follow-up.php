<?php
declare(strict_types=1);
// Offline changed-functionality guide only: no database access, resets or fixture modifications.
use HorseLane\Core\Config;
use HorseLane\Support\Html as H;
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'||!in_array('--desk',$argv,true)){throw new RuntimeException();}
    $config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException();}
    $fixture=json_decode(file_get_contents($config->privateRoot.'/m4-uat.private.json'),true,32,JSON_THROW_ON_ERROR);if(($fixture['state']??'')!=='complete'){throw new RuntimeException();}$ids=$fixture['records'];
    $image=$config->privateRoot.'/m4-synthetic-upload.png';if(!is_file($image)){$canvas=imagecreatetruecolor(1000,650);$green=imagecolorallocate($canvas,64,92,70);$cream=imagecolorallocate($canvas,243,239,227);imagefill($canvas,0,0,$cream);imagefilledellipse($canvas,500,330,480,230,$green);imagefilledrectangle($canvas,350,350,385,520,$green);imagefilledrectangle($canvas,610,350,645,520,$green);imagestring($canvas,5,260,80,'Synthetic upload example - no real customer data',$green);imagepng($canvas,$image);unset($canvas);}
    $url=static fn(string $surface,array $q):string=>'https://'.$surface.'.horselane.test/index.php/account/records?'.http_build_query($q);
    $org=(int)$ids['org'];$scenarios=[
        ['Personal profile and current contact details','personal',$url('my',['kind'=>'person']),[
            'Open My profile from the sidebar: it must show your own named detailed record. Choose Edit; complete first name/surname if requested for the legacy profile.',
            'Change the contact telephone; expand Emergency contacts & next of kin, add a fictional contact, then expand additional methods/addresses. Emergency/kin must appear first and each section must collapse independently.',
            'Upload the supplied synthetic PNG in the same Edit form and save. Reopen Edit to replace/remove it. Expect a single profile workflow, with no manual contact-sharing/update action.'
        ]],
        ['Complete Add/Edit Horse with photograph','personal','https://my.horselane.test/index.php/account/horses?view=new',[
            'Add a new fictional horse such as Rowan. Every available profile section and photograph input must be present; only the stable name and established required context are mandatory.',
            'Optionally enter a registered name, height such as 16.2 and passport identifier with leading zeros; upload the synthetic PNG and save.',
            'Open Edit from horse details, change a field and replace/remove the photograph in that same form. Full details must not offer a separate photograph-editing workflow. Check Arrange arrival is easy to find, without repeating an admission.'
        ]],
        ['Organisation sees current customer information','yard',$url('app',['kind'=>'contact','organisation'=>$org,'view'=>'detail','id'=>$ids['customer']]),[
            'Open the existing registered customer linked to the personal account used above. Expect the current name/telephone and relevant emergency information immediately, without manual snapshot updates.',
            'Choose Edit: personal contact fields must be read-only here, while customer status/reference/billing preferences/organisation notes remain editable.',
            'Review the basic eligible horse names/involvement and contextual Arrival requests. Private personal notes/DOB/private horse records must not appear. Review Nora Robinson as the independent non-user customer; their local contact fields remain editable. If you deliberately ended the original customer link during earlier UAT, use its existing invitation/confirmation workflow to restore it; do not recreate the person/horse.'
        ]],
        ['Providers and category-appropriate nominations','personal',$url('my',['kind'=>'provider']),[
            'Edit Meadow Equine Vets: choose multiple controlled categories, retain its emergency telephone, and save. No personal emergency/NOK section or photograph controls should appear.',
            'Manage provider categories allows a privately scoped additional category. Existing category values remain represented; no original provider is recreated.',
            'Edit Amber (or your newly created horse). The nominated-vet choices must contain veterinary providers, farrier choices farriers and dentist choices dental providers. Existing unclassified nominations may be shown disabled for category review; selecting an appropriate replacement or clearing one is explicit.'
        ]],
        ['Navigation, context and reduced photo controls','yard',$url('app',['kind'=>'organisation','organisation'=>$org]),[
            'Organisation setup contains the profile/logo and a contextual route to existing activity/staff/invitation configuration. There must be no duplicate Organisation profile or Directory sidebar entry; Customers retains the shared Directory.',
            'Browse Locations, Facilities and Customers: the owner defaults to all permitted locations. Use a location filter, follow a record and use the breadcrumbs to navigate back. Site-specific create/admission operations still choose their location.',
            'Open Arrivals & history, then Arrival requests: the correct sidebar item must highlight. Find requests from relevant horse/customer/site pages. Check narrow width/keyboard/native 200% zoom where convenient. Locations, facilities and providers must not offer photograph editing; existing uploaded data is retained.'
        ]],
    ];
    $html='<!doctype html><html lang="en-GB"><meta charset="utf-8"><title>HorseLane M4 focused follow-up UAT</title><style>body{font:18px Georgia,serif;max-width:960px;margin:2rem auto;padding:1rem;line-height:1.6}section{border:1px solid #b7b49d;padding:1rem;margin:1rem 0}code{overflow-wrap:anywhere}a{color:#305347}</style><h1>M4 focused follow-up UAT</h1><p>Changed functionality only. Do not repeat the original M4 walkthrough or automated security/regression checks. M4 remains unaccepted; no calendar/M5 functionality is included.</p><p>Synthetic upload file: <code>'.H::escape($image).'</code>. Use this file in the browser file chooser.</p>';
    foreach($fixture['accounts'] as $role=>$account){$html.='<section><h2>'.H::escape($account['name'].' — '.$role).'</h2><p>Email <code>'.H::escape($account['email']).'</code><br>Existing password <code>'.H::escape($account['password']).'</code> (use your updated password if you changed it).</p><a href="https://'.($role==='yard'?'app':'my').'.horselane.test/index.php/account/login">Sign in</a></section>';}
    foreach($scenarios as [$title,$role,$link,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><p>Use '.H::escape($fixture['accounts'][$role]['name']).'. <a href="'.H::escape($link).'">Open this scenario</a>.</p><ol>';foreach($steps as $step){$html.='<li>'.H::escape($step).'</li>';}$html.='</ol></section>';}
    $html.='<p>Automated checks cover tenant/site/consent boundaries, revoked access, private-field exclusion, category eligibility, upload rejection and transaction/history protection. Your judgement is needed for the clarity of these changed screens, responsive presentation, keyboard use and native zoom; unexecuted accessibility checks remain outstanding.</p>';
    file_put_contents($config->privateRoot.'/m4-follow-up-uat.html',$html,LOCK_EX);echo "Private focused follow-up guide prepared; existing records/accounts/uploads unchanged.\n";
}catch(Throwable){fwrite(STDERR,"Follow-up guide unavailable; no records were reset.\n");exit(1);}
