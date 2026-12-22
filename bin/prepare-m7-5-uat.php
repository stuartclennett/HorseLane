<?php
declare(strict_types=1);
// Read-only guide generation: reuse canonical users and existing records, never reseed.
require dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/support/UatProfiles.php';
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
use HorseLane\Support\Html as H;
try{
    if(PHP_SAPI!=='cli'||!in_array('--desk',$argv,true)){throw new RuntimeException('Use --desk from the local CLI.');}
    $config=Config::load(dirname(__DIR__));$profiles=new UatProfiles($config);
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);
    $credentials=Credentials::fromFile($settings['database_config']);
    if($credentials->database!=='horselane_dev'||$credentials->port!==3307){throw new RuntimeException('Local development target required.');}
    $pdo=$credentials->connect('runtime');
    $manifest=json_decode(file_get_contents($config->privateRoot.'/m7-uat.private.json'),true,64,JSON_THROW_ON_ERROR);$r=$manifest['records'];
    $yard=json_decode(file_get_contents($config->privateRoot.'/m6-uat.private.json'),true,64,JSON_THROW_ON_ERROR)['records'];
    $a=static fn(string $url,string $text):string=>'<a href="'.H::escape($url).'">'.H::escape($text).'</a>';
    $my=static fn(string $path):string=>'https://my.horselane.test/index.php/account/'.$path;
    $app=static fn(string $path,int $org):string=>'https://app.horselane.test/index.php/account/'.$path.(str_contains($path,'?')?'&':'?').'organisation='.$org;
    $find=$pdo->prepare('SELECT id,name FROM personal_horses WHERE person_id=? ORDER BY id');$find->execute([$profiles->account('personal')['person_id']]);$horses=$find->fetchAll();
    $horseLinks=[];foreach($horses as $horse){$horseLinks[]=$a($my('horses?view=detail&id='.(int)$horse['id']),$horse['name']);}
    $editLinks=[];foreach($horses as $horse){$editLinks[]=$a($my('records?kind=horse&view=edit&id='.(int)$horse['id']),$horse['name'].' — Edit profile');}
    $sections=[
        ['1. Account themes — Alex Morton, then Olivia Banks',[
            'Sign in as Alex Morton. Open '.$a($app('settings',(int)$yard['organisation']),'Organisation Account settings').'. Oak & Gold is the default for an account without a saved preference. Select Original, Meadow, Saddle, Pine and Oak & Gold in turn: tile selection, header, sidebar, forms and buttons should update, with saved feedback. Seasonal images must stay unchanged.',
            'Choose a theme you can recognise. Refresh, sign out and sign back in, then open '.$a($my('settings'),'Personal Account settings').' as Alex using the same account. The saved theme should follow him across portals/sessions. If convenient check another browser/device on this same local installation. Olivia’s separate account should retain her own preference; Alex’s choice must not change it.',
            'At a phone-sized width, check the selected tile, all five labels/default indicator, focus and offcanvas navigation. No mockup review bar, theme-demo toolbar or seasonal selector should appear.'
        ]],
        ['2. Add and edit a diary entry — Olivia Banks',[
            $a($my('diary?view=new&horse=all'),'Add diary entry, All horses').': use Today, Yesterday and Choose date; verify current real local dates and 24-hour time. Choose an authorised horse/photo and an activity. The writing prompt should name that horse. Write a short fictional paragraph, leave a rating untouched and Save: feedback should identify the rating and retain the draft.',
            'Choose each slider deliberately (5 is valid), using mouse/keyboard or your touch device. Scores are independent and remain continuous 1–10 integer ranges, not segmented buttons. Numeric alternatives remain under Set scores with numbers. Save once, read the entry, then edit it: date, time, activity, text and scores should be populated; its horse cannot be reassigned.',
            $a($my('diary?horse=all'),'Diary').': filter horse/activity, clear a filter, review graphs and optionally export the existing private PDF. These established features should remain available. Return to the relevant horse profile and use Add diary entry: that horse should be preselected. A single-horse variant and one/many/blank selection states are also covered by automated fixtures; do not delete horses or create another UAT account just to obtain those states.'
        ]],
        ['3. Horse profile editor — Olivia Banks',[
            'Open a horse profile: '.implode(' · ',$horseLinks).'. Select Edit profile, or use these direct links: '.implode(' · ',$editLinks).'. Review the shallow meadow banner, permitted location, About section and adjacent whole-photo panel. On a phone the panels should stack.',
            'Check Stable/Registered name, breed, controlled Colour, native Sex choices including Unknown, full Date of birth and the separate known/estimated year. Expand Passport & microchip, care facts, declared responsibilities, notes and preferred providers: existing fields remain available. The mockup’s year-only simplification and 20 MB caption have not replaced actual rules.',
            'Optionally choose a replacement photograph or tick Remove on save, then Cancel and confirm the previously saved photo remains. If you choose to Save a valid replacement, it should update the same horse only. Invalid files should retain the saved image and show feedback. Actual limits remain JPEG/PNG/WebP, 8 MiB and 24 megapixels. Browser security requires choosing a file again after a failed server response.',
            'Make a harmless fictional descriptive edit, save, and check identifiers, precise date, optional values and history remain. A validation error inside a collapsed optional section should open that section. This editor must not change location, ownership, links or care permissions.'
        ]],
        ['4. First-pass retention and visual judgement — relevant account',[
            $a($my('home'),'Home').': the multi-horse strip should show names without initial-letter circles. For an account with exactly one horse, that strip is omitted. A larger-herd profile dropdown should have no separate Search horses input.',
            'Compare the actual editors/settings with the supplied desktop and mobile screenshots. Check transparent banner text, scenery/focal points, compact collapsed menu spacing and the standard dashboard/list banner height. The new editing forms deliberately use shallow banners as in the second-pass handover.',
            'Use keyboard navigation and native 200% browser zoom, plus a touch device if available. Check labels, choice groups, slider values, visible focus, optional sections, form actions and no page-level horizontal scrolling. Report remaining awkward wording or visual discrepancies. Real-device/screen-reader approval remains human; do not repeat the automated tenant/security/concurrency suite.'
        ]]
    ];
    $html='<!doctype html><html lang="en"><meta charset="utf-8"><title>HorseLane M7.5 visual UAT — private</title><style>body{font:18px/1.65 Georgia,serif;max-width:1100px;margin:2rem auto;padding:1rem;color:#244c3c}table{border-collapse:collapse}td,th{border:1px solid #bbc8bc;padding:.6rem;text-align:left}section{margin:2rem 0}li{margin:.8rem 0}a{color:#244c3c}code{overflow-wrap:anywhere}</style><h1>M7.5 — second-pass visual UAT</h1><p>Private local synthetic data only. M7 is accepted; M7.5 awaits owner visual review. This guide does not create or reset records. Use the same consolidated users below. Test the changed experience rather than repeating the automated regression suite.</p>'.$profiles->header();
    foreach($sections as [$title,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><ol>';foreach($steps as $step){$html.='<li>'.$step.'</li>';}$html.='</ol></section>';}
    $html.='<p>Manual device, screen-reader, security/launch and M0-B checks remain outstanding unless separately executed. No M7.5 merge, LAN/hosting deployment or next milestone.</p></html>';
    $mask=umask(0077);try{if(file_put_contents($config->privateRoot.'/m7-5-uat.html',$html,LOCK_EX)===false){throw new RuntimeException('Private guide write failed.');}}finally{umask($mask);}
    echo "Private M7.5 grouped UAT prepared; existing demonstration data unchanged.\n";
}catch(Throwable $e){fwrite(STDERR,'Private UX guide preparation stopped ('.get_class($e)."). No data reset.\n");exit(1);}
