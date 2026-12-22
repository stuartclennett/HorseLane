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
    $sections=[
        ['1. Your day and horses — Olivia Banks',[
            $a($my('home'),'Home').': review the seasonal Yorkshire scene, useful upcoming work and your own diary excerpts. Follow a horse from the strip; use '.implode(' · ',$horseLinks).'. Names, photographs and history must be the retained real demonstration records, not the handover’s invented Spirit examples.',
            $a($my('horses'),'My horses').': open each photograph-led card. The full photo should fit in its frame; a missing photo should have a neutral placeholder. On a horse profile enlarge the existing photograph and close it by keyboard. Edit photo still uses the existing Edit horse workflow. Do not remove a photo unless you intend to.',
            'Compare agenda and diary on a wide window and a phone-sized window. At narrower widths, agenda comes before diary. Advanced sharing/yard arrangements remain on the horse, rather than taking over everyday navigation.'
        ]],
        ['2. Diary, care and calendar — Olivia Banks',[
            $a($my('diary?horse=all'),'Diary, all horses').': choose a horse, then Hacking. Clear activity and check the horse stays chosen. Follow Health & care and Calendar: the horse context carries between these task pages; All horses resets it. Home and Account settings remain whole-account pages.',
            $a($my('diary?view=new'),'Add diary entry').': choose the appropriate horse and backdate a short fictional entry. Leave a score untouched and submit: your text should stay with an actionable error. Choose both scores deliberately using slider, keyboard or numeric controls, save once, read, edit and filter it. No timezone field or second score dropdown. Changing a filter must not move a saved entry to a different horse.',
            $a($my('care?horse=all'),'Health & care').': compare overdue, due soon and later care. A booked visit is distinct from completed care. '. $a($my('care?section=calendar&horse=all'),'Calendar').': month, week and agenda remain available with all-permitted scope. A horse-filtered view excludes facility hires that have no recorded horse association.',
            'Read a longer diary entry, its activity and two scores. Check paragraph spacing, graph filters and existing direct PDF export. PDF remains private and uses the original authorised data, not screenshot text.'
        ]],
        ['3. Yard, permissions and switching — Alex Morton, then Jamie Cole',[
            $a($app('dashboard',(int)$yard['organisation']),'Willowbrook dashboard').': organisation name remains the title; review the real agenda, care work and any actual outstanding booking decisions. A decision shows the visit time separately from its expiry; an empty queue must not invent a pending request.',
            'Use the sidebar to open horses, care, arrivals, bookings and locations. Filter a collection and clear it. Switch to the riding club and instructor organisations using Switch Organisation. The dashboard and sidebar must follow each organisation’s actual activities.',
            'Sign out immediately using the sidebar. Sign in as Jamie Cole and open the permitted organisation: the same design must retain Jamie’s restricted locations and actions. No need to repeat the automated tenant/security suite.'
        ]],
        ['4. Club, show and tuition — Alex Morton',[
            $a($app('dashboard',(int)$r['club']),'Club dashboard').' → Shows → '.$a($app('events?view=detail&id='.(int)$r['competition'],(int)$r['club']),'Winter Show').': review the programme and its confirmed / held counts. Classes remain classes; sessions remain tuition or hire.',
            'Open Entries, then Running order. Select one class and print that view. Running order must omit pending/unconfirmed entries; the scheduled class time must not imply an allocated individual competitor start. Recorded fees are not a claim of payment.',
            'Open a member record and edit its permitted club contact details; existing independent personal information remains protected. Review '. $a($app('dashboard',(int)$r['tuition']),'Tuition dashboard').' and its lesson/clinic actions. No new admin lookup login has been activated.'
        ]],
        ['5. Bookings, results and public visits — Olivia Banks / Maya Ellis',[
            $a($my('bookings'),'Personal bookings').': account-level hires remain visible even without a horse association. '. $a($my('events?section=personal&horse=all'),'Events & results').': membership, participation and recorded outcomes remain distinct. Only a recorded placing receives an award treatment; no new results are manufactured.',
            $a('https://book.horselane.test/index.php/hire?organisation='.(int)$yard['organisation'],'Public Willowbrook bookings').': choose an available date/facility, then adjacent periods. Check times, status, exact total and the review. Selection is not a reservation. Existing approval policy and guest email verification still apply.',
            'Use Maya Ellis’s existing guest details when required. For a fresh Willowbrook guest code run php bin/prepare-m6-5-uat.php --desk and open the private m6-uat.html beside this guide; the code is never shown on a public page or put in a URL. Do not submit real email or payments. Existing accepted booking/cancellation safeguards remain unchanged.'
        ]],
        ['6. Visual and accessibility judgement — each relevant role',[
            'Use a narrow window, then native 200% browser zoom. Check the monogram, offcanvas menu, active item, readable labels, wrapping actions, full-height sidebar and absence of page-level horizontal scrolling. Calendars and wide rosters may scroll locally.',
            'Navigate by keyboard, open/close the photo, follow error-summary links and verify focus remains visible. Use screen-reader testing if available. Report awkward wording, wrong turns and unclear responsibility, especially booking approval versus payment and booked versus completed care.',
            'Only the current UK season is used in normal application pages. All four seasons and zero/one/two/four/five-horse states are covered by automated selection/component tests; the development '. $a('https://app.horselane.test/index.php/design-system','design reference').' remains available. Visual/device/assistive-technology approval is not implied by those tests.'
        ]]
    ];
    $html='<!doctype html><html lang="en"><meta charset="utf-8"><title>HorseLane M7.5 visual UAT — private</title><style>body{font:18px/1.65 Georgia,serif;max-width:1100px;margin:2rem auto;padding:1rem;color:#244c3c}table{border-collapse:collapse}td,th{border:1px solid #bbc8bc;padding:.6rem;text-align:left}section{margin:2rem 0}li{margin:.8rem 0}a{color:#244c3c}code{overflow-wrap:anywhere}</style><h1>M7.5 — grouped visual UAT</h1><p>Private local synthetic data only. M7 is accepted; M7.5 awaits owner visual review. This guide does not create or reset records. Use the same consolidated users below. Test the changed experience rather than repeating the automated regression suite.</p>'.$profiles->header();
    foreach($sections as [$title,$steps]){$html.='<section><h2>'.H::escape($title).'</h2><ol>';foreach($steps as $step){$html.='<li>'.$step.'</li>';}$html.='</ol></section>';}
    $html.='<p>Manual device, screen-reader, security/launch and M0-B checks remain outstanding unless separately executed. No M7.5 merge, LAN/hosting deployment or next milestone.</p></html>';
    $mask=umask(0077);try{if(file_put_contents($config->privateRoot.'/m7-5-uat.html',$html,LOCK_EX)===false){throw new RuntimeException('Private guide write failed.');}}finally{umask($mask);}
    echo "Private M7.5 grouped UAT prepared; existing demonstration data unchanged.\n";
}catch(Throwable $e){fwrite(STDERR,'Private UX guide preparation stopped ('.get_class($e)."). No data reset.\n");exit(1);}
