<?php
declare(strict_types=1);
// Read-only preparation. Never seeds, renames or resets canonical demonstration data.
require dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/support/UatProfiles.php';
use HorseLane\Core\Config;use HorseLane\Database\Credentials;use HorseLane\Support\Html as H;
try{
    if(PHP_SAPI!=='cli'||!in_array('--desk',$argv,true)){throw new RuntimeException('Use --desk');}
    $config=Config::load(dirname(__DIR__));$profiles=new UatProfiles($config);$settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$credentials=Credentials::fromFile($settings['database_config']);
    if($credentials->database!=='horselane_dev'||$credentials->port!==3307){throw new RuntimeException('Local demonstration target required');}$pdo=$credentials->connect('runtime');
    $q=$pdo->prepare("SELECT DISTINCT o.id,o.name,a.type FROM organisations o JOIN organisation_activities a ON a.organisation_id=o.id JOIN organisation_access_assignments g ON g.organisation_id=o.id WHERE g.account_id=? AND g.role_code='owner' AND g.revoked_at IS NULL AND o.state<>'archived' ORDER BY o.id");$q->execute([$profiles->account('owner')['account_id']]);$orgs=[];foreach($q->fetchAll() as $r){$orgs[$r['type']]??=$r;}
    $a=static fn($url,$text)=>'<a href="'.H::escape($url).'">'.H::escape($text).'</a>';$my=static fn($path)=>'https://my.horselane.test/index.php/account/'.$path;$app=static fn($path,$org=null)=>'https://app.horselane.test/index.php/account/'.$path.($org!==null?(str_contains($path,'?')?'&':'?').'organisation='.(int)$org:'');
    $sections=[];$yard=$orgs['livery']['id']??null;$club=$orgs['club']['id']??null;$tuition=$orgs['instructor']['id']??null;$venue=$orgs['venue']['id']??$yard;
    $sections[]=['1. Business records — Alex Morton',[
        $a($app('livery?view=customers',$yard),'Customers').': open an existing customer and Edit. Check grouping, existing values and clear Save/Cancel. Linked personal details stay read-only; a local contact stays editable. Make only a harmless fictional edit if useful.',
        $a($app('records?kind=organisation&view=edit&id='.(int)$yard,$yard),'Organisation details').' · '.$a($app('records?kind=location',$yard),'Locations').' · '.$a($app('records?kind=facility',$yard),'Facilities').': review core fields first, optional sections, sensible widths and adjacent checkbox labels. Cancel must leave saved data unchanged.',
        $a($app('events?section=members',$club),'Club members').': review Add/Edit, existing-contact selection versus new contact details, matching emails and membership dates. Do not recreate established contacts just for this review.'
    ]];
    $sections[]=['2. Scheduling and event editors — Alex Morton',[
        $a($app('care?section=appointments&kind=appointment&view=new',$yard),'Add appointment').' · '.$a($app('care?section=history&kind=record&view=new',$yard),'Record care').': check horse/provider selection, date/time grouping, optional follow-up/cost/responsibility, sharing explanation and visible actions. An empty required field must identify the right field and retain safe text.',
        $a($app('bookings?view=rules',$yard),'Availability rules').': open an existing rule; check dates, weekdays, times and price, then Preview. The final Save must remain tied to a current conflict-free preview. No need to create another duplicate rule.',
        $a($app('events?section=events',$club),'Shows').': edit a show or existing class. Saved dates and times must be populated. Ordinary notes may change while entries remain. Do not alter fees or committed terms to exercise a visual check.',
        $a($app('events?section=instructors',$tuition),'Instructors').' · '.$a($app('events?section=events&programme=other',$tuition),'Lessons and clinics').': review editor grouping and optional breaks/notes. Generated sessions still require Preview → Save.'
    ]];
    $sections[]=['3. Public journeys — Maya Ellis or Nina Ward as a guest',[
        $a('https://book.horselane.test/index.php/hire?organisation='.(int)$venue.'&view=availability','Public facility availability').' · '.$a('https://book.horselane.test/index.php/events','Public events').': find a venue/show/clinic/lesson and check that dates, prices, places/status and the next action are clear on desktop and phone.',
        'Choose an available time or class. Continue as guest (or use the sign-in alternative). Request a fresh code, rerun php bin/prepare-m7-5-efg-uat.php --desk, then refresh this private file. Use the code below; it is single-use and expires. No code belongs in a public page or URL.',
        'Review the actual total and policy before confirming. Eligible competition entries confirm automatically. Facility hire follows the venue’s unchanged None / First Time Customers / All Bookings setting; email verification is separate. No online payment is taken.',
        'Open the saved booking/entry, check its status, then return to its calendar/listing. If cancelling a synthetic test reservation, use the clearly named cancellation action. Reminder preferences must not cancel a booking. Guest identity/context should remain until End guest access.'
    ]];
    $sections[]=['4. Getting started — Olivia Banks, then Alex Morton',[
        $a($my('getting-started'),'Personal Getting started').': check profile, first horse/photo and location progress against existing saved records. Guidance should be welcoming and optional. Use Review to open existing records; do not create a duplicate horse. A private/non-HorseLane location needs no business account.',
        'Follow the care, private diary and appointment suggestions. Connections remain optional and use existing invitations/consent. Return via Getting started in the sidebar; progress must reflect records, not a forced checklist.',
        $a($app('getting-started',$yard),'Yard guide').' · '.$a($app('getting-started',$club),'Club guide').' · '.$a($app('getting-started',$tuition),'Instructor guide').': compare activity-specific steps, including a premises-free club. Dashboard remains usable without completing optional setup. Multiple activities should be combined without duplicates.',
        $a($app('organisations?view=new'),'Create organisation').': review the dedicated form and Cancel; an additional organisation is not required for this UAT. Server-side account allowance still applies. Fresh-account and restricted-role transitions are covered automatically and in the isolated catalogue; no new demonstration login is required.'
    ]];
    $sections[]=['5. Visual and accessibility judgement — relevant account',[
        'Review the changed forms, public steps/cards and Getting started on a real phone if available, at native 200% browser zoom, and with keyboard navigation. Check labels, focus, error links, optional disclosures, actions and no page-level horizontal scrolling. Compare saved account themes without changing other users.',
        'Screen-reader announcements, touch/virtual keyboards, native zoom and banner contrast judgement remain manual. The five carried D findings remain visible in the catalogue pending consolidated review; automated geometry and CSS enlargement do not establish human acceptance. Do not repeat the automated tenant/security/concurrency suite.'
    ]];
    $html='<!doctype html><html lang="en-GB"><meta charset="utf-8"><meta name="referrer" content="no-referrer"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;"><title>HorseLane E–G private UAT</title><style>body{font:18px/1.65 Georgia,serif;max-width:1100px;margin:2rem auto;padding:1rem;color:#244c3c}table{border-collapse:collapse}td,th{border:1px solid #bbc8bc;padding:.6rem;text-align:left}section{margin:2rem 0}li{margin:.8rem 0}a{color:#244c3c}code{overflow-wrap:anywhere}</style><h1>M7.5E–G — grouped owner review</h1><p>Changed workflows only. Same canonical accounts and data; no Avondale replacement or reset. Existing D minor findings and manual gates carry forward.</p>'.$profiles->header();
    foreach($sections as [$title,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><ol>';foreach($steps as $step){$html.='<li>'.$step.'</li>';}$html.='</ol></section>';}
    $html.='<section><h2>Private synthetic guest codes</h2><p>Request a code, rerun this guide command, then refresh. Only the designated fictional guest addresses are shown.</p>';$latest=[];
    foreach(glob($settings['delivery_directory'].'/*.json')?:[] as $file){$m=json_decode(file_get_contents($file),true);if(($m['purpose']??'')==='booking-guest'&&in_array($m['recipient']??'', ['maya@m6-uat.example','nina@m6-uat.example'],true)&&(!isset($latest[$m['recipient']])||$m['created_at']>$latest[$m['recipient']]['created_at'])){$latest[$m['recipient']]=$m;}}
    foreach($latest as $m){$html.='<p>'.H::escape($m['recipient']).': <code>'.H::escape($m['code']).'</code> — issued '.H::escape($m['created_at']).'</p>';}
    $html.='</section><p>No baseline promotion, main merge, LAN/hosted deployment or M8 is authorised. All outstanding launch/privacy/security/M0-B and manual checks remain.</p></html>';
    $mask=umask(0077);try{if(file_put_contents($config->privateRoot.'/m7-5-efg-uat.html',$html,LOCK_EX)===false){throw new RuntimeException('Private write failed');}}finally{umask($mask);}
    echo "Private E–G grouped UAT prepared; demonstration data unchanged.\n";
}catch(Throwable $e){fwrite(STDERR,'Private E–G guide preparation stopped ('.get_class($e)."). No reset.\n");exit(1);}
