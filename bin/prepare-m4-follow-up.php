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
        ['Profile names, relationships and contact values','personal',$url('my',['kind'=>'person','view'=>'edit']),[
            'Use Lucy Hart. Existing structured names must already be populated. If your profile has only a legacy display name, expect that exact name to be shown separately; complete First name and Surname yourself, without automatic splitting.',
            'Expand Emergency contacts & next of kin. Verify the nine relationship choices, select Other and enter a fictional description. Save and reopen: the choice and description must remain. Existing unlisted descriptions should appear under Other unchanged.',
            'Expand Additional contact methods. Each entry has only Label and Value: try a fictional email and telephone, then an unrecognised value such as not a contact. Expect clear validation, retained entered values and successful saving after correction.'
        ]],
        ['Current customer contact details and fixed context','yard',$url('app',['kind'=>'contact','organisation'=>$org,'view'=>'edit','id'=>$ids['customer']]),[
            'Use Rachel Bennett. The heading must identify Lucy Hart; her current authorised name, telephone/address and permitted emergency details must appear as read-only text, with a customer-maintained explanation. No empty editable personal fields or business-only customer list should appear.',
            'Organisation-specific status/notes and deliberate billing-contact nomination remain separate. Make a small synthetic note change and save: the same customer must remain selected and Lucy’s personal information must not change.',
            'Use the customer detail link and check the current details are visible there too. You do not need to repeat account-linking, consent or automated security tests.'
        ]],
        ['Horse passport and emergency vet visibility','personal',$url('my',['kind'=>'horse','view'=>'detail','id'=>$ids['amber']]),[
            'Use Lucy Hart. Edit should be close to the record heading. In Passport, find Unique Life Number (UELN), using the existing identifier field rather than a second field.',
            'Inspect the nominated veterinary practice and ordinary/emergency telephone near the beginning of horse details. If no vet is nominated, expand Preferred providers in Edit and select the existing fictional veterinary provider, then save.',
            'My horses → select the horse opens the location/sharing workspace directly, so no action with that name appears there. From the separate comprehensive Horse details page, Location, sharing & yard arrangements is below the heading beside Back to records. Use the direct workspace link below if needed; check the same authorised veterinary summary there. With Rachel, inspect an organisation horse and its applicable nominated/default vet too.'
        ]],
        ['Organisation logo, optional providers and login feedback','yard','https://app.horselane.test/index.php/account/livery?organisation='.$org,[
            'Use Rachel Bennett. If no logo is currently stored, open Organisation setup, choose Edit and upload the supplied synthetic PNG under Organisation logo. Preferred providers must be a collapsible optional section.',
            'Return to Organisation overview: the logo must be visible but modest, preserving aspect ratio, with HorseLane’s own header branding unchanged. Check the logo on setup/edit too.',
            'Sign out and back in. The header should show the signed-in identity without a redundant Signed in success banner. Useful errors/security feedback remain. At a narrow width and native 200% zoom, check Edit/actions, relationship controls and logos remain usable.'
        ]],
    ];
    $html='<!doctype html><html lang="en-GB"><meta charset="utf-8"><title>HorseLane M4 follow-up UAT — pass 2</title><style>body{font:18px Georgia,serif;max-width:960px;margin:2rem auto;padding:1rem;line-height:1.6}section{border:1px solid #b7b49d;padding:1rem;margin:1rem 0}code{overflow-wrap:anywhere}a{color:#305347}</style><h1>M4 follow-up UAT — pass 2</h1><p>Changed functionality only. Do not repeat the original M4 walkthrough or automated security/regression checks. M4 remains unaccepted; no calendar/M5 functionality is included.</p><p>Synthetic upload file: <code>'.H::escape($image).'</code>. Use this file in the browser file chooser.</p>';
    $html.='<p>Horse navigation (Lucy Hart): <a href="https://my.horselane.test/index.php/account/horses?view=detail&amp;id='.(int)$ids['amber'].'">Open location, sharing and yard arrangements directly</a>. My horses already opens this workspace; its Horse details action opens the comprehensive profile.</p>';
    foreach($fixture['accounts'] as $role=>$account){$html.='<section><h2>'.H::escape($account['name'].' — '.$role).'</h2><p>Email <code>'.H::escape($account['email']).'</code><br>Existing password <code>'.H::escape($account['password']).'</code> (use your updated password if you changed it).</p><a href="https://'.($role==='yard'?'app':'my').'.horselane.test/index.php/account/login">Sign in</a></section>';}
    foreach($scenarios as [$title,$role,$link,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><p>Use '.H::escape($fixture['accounts'][$role]['name']).'. <a href="'.H::escape($link).'">Open this scenario</a>.</p><ol>';foreach($steps as $step){$html.='<li>'.H::escape($step).'</li>';}$html.='</ol></section>';}
    $html.='<p>Automated checks cover tenant/site/consent boundaries, revoked access, private-field exclusion, category eligibility, upload rejection and transaction/history protection. Your judgement is needed for the clarity of these changed screens, responsive presentation, keyboard use and native zoom; unexecuted accessibility checks remain outstanding.</p>';
    file_put_contents($config->privateRoot.'/m4-follow-up-uat.html',$html,LOCK_EX);echo "Private focused follow-up guide prepared; existing records/accounts/uploads unchanged.\n";
}catch(Throwable){fwrite(STDERR,"Follow-up guide unavailable; no records were reset.\n");exit(1);}
