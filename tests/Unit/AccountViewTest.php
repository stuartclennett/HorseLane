<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class AccountViewTest extends TestCase
{
    public function testHorseWorkspaceSeparatesListsDetailsAndEditing():void
    {
        $horse=['id'=>7,'name'=>'Willow <fictional>','breed'=>'Cob','sex'=>'mare','birth_year'=>2015,'version'=>1,'canonical_id'=>7,'stays'=>[],'yard_history'=>[],'arrangements'=>[]];
        $data=['horses'=>['horses'=>[$horse],'shared'=>[],'locations'=>[],'received'=>[]]];
        $list=$this->page('horses',['screen'=>'list','data'=>$data]);
        self::assertStringContainsString('view=detail&amp;id=7',$list);
        self::assertStringNotContainsString('name="horse_id"',$list);
        $detail=$this->page('horses',['screen'=>'detail','entity'=>7,'data'=>$data]);
        self::assertStringContainsString('Willow &lt;fictional&gt;',$detail);
        self::assertStringContainsString('No current primary placement',$detail);
        self::assertStringNotContainsString('name="horse_id"',$detail);
        $edit=$this->page('horses',['screen'=>'edit','entity'=>7,'data'=>$data]);
        self::assertStringContainsString('Save horse',$edit);
        self::assertStringContainsString('name="_entity" value="7"',$edit);
        self::assertStringNotContainsString('Manage placement',$edit);
        $missing=$this->page('horses',['screen'=>'detail','entity'=>8,'data'=>$data]);
        self::assertStringContainsString('unavailable in your current account',$missing);
        self::assertStringNotContainsString('Willow &lt;fictional&gt;',$missing);
    }
    public function testOrganisationWorkspaceKeepsContextAndRejectsUnscopedLocation():void
    {
        $records=['horses'=>[],'packages'=>[],'residencies'=>[],'contacts'=>[],'locations'=>[['id'=>2,'name'=>'North <yard>']],'links'=>[],'can_link'=>true];
        $data=['tenant'=>['organisation'=>['id'=>1,'name'=>'Oakbrook fictional']],'livery'=>$records,'organisations'=>[['id'=>1,'name'=>'Oakbrook fictional']]];
        $html=$this->page('livery',['surface'=>'app','screen'=>'horses','siteFilter'=>2,'data'=>$data]);
        self::assertStringContainsString('Oakbrook fictional',$html);
        self::assertStringContainsString('North &lt;yard&gt;',$html);
        self::assertStringContainsString('Add horse',$html);
        self::assertStringNotContainsString('name="customer_name"',$html);
        $html=$this->page('livery',['surface'=>'app','screen'=>'horses','siteFilter'=>99,'data'=>$data]);
        self::assertStringContainsString('You do not have access to this record or location.',$html);
    }
    public function testHorseCardsFilterCurrentPackagesWithoutDroppingUnadmittedHorses():void
    {
        $records=['horses'=>[['id'=>7,'name'=>'Resident <horse>','location_id'=>2,'contact_id'=>5,'customer'=>'Customer <name>'],['id'=>8,'name'=>'Unadmitted horse','location_id'=>3,'contact_id'=>6,'customer'=>'Scoped customer name']],
            'packages'=>[['id'=>9,'location_id'=>2,'name'=>'New package name']],
            'residencies'=>[['id'=>10,'horse_id'=>7,'location_id'=>2,'package_id'=>9,'package_name'=>'Agreed zero-cost package','ends_at'=>null]],
            'contacts'=>[['id'=>5,'name'=>'Customer <name>']], 'locations'=>[['id'=>2,'name'=>'North'],['id'=>3,'name'=>'South']],'links'=>[],'can_link'=>true];
        $data=['tenant'=>['organisation'=>['id'=>1,'name'=>'Fictional yard']],'livery'=>$records,'organisations'=>[]];
        $all=$this->page('livery',['surface'=>'app','screen'=>'horses','data'=>$data]);
        self::assertSame(2,substr_count($all,'aria-label="No horse photograph available"'));
        self::assertStringContainsString('Unadmitted horse',$all);
        self::assertStringContainsString('Resident &lt;horse&gt;',$all);
        self::assertStringContainsString('Agreed zero-cost package',$all);
        self::assertStringContainsString('view=customer&amp;id=5',$all);
        self::assertStringNotContainsString('view=customer&amp;id=6',$all);
        $this->assertNoEditingFormsInMain($all);
        $filtered=$this->page('livery',['surface'=>'app','screen'=>'horses','packageFilter'=>9,'data'=>$data]);
        self::assertStringContainsString('Resident &lt;horse&gt;',$filtered);
        self::assertStringNotContainsString('Unadmitted horse',$filtered);
        $site=$this->page('livery',['surface'=>'app','screen'=>'horses','siteFilter'=>3,'packageFilter'=>9,'data'=>$data]);
        self::assertStringContainsString('No horses match these filters',$site);
        $foreign=$this->page('livery',['surface'=>'app','screen'=>'horses','packageFilter'=>99,'data'=>$data]);
        self::assertStringContainsString('You do not have access to this livery package.',$foreign);
        self::assertStringNotContainsString('Resident &lt;horse&gt;',$foreign);
    }
    public function testRelationshipCollectionsNavigateToDedicatedActions():void
    {
        $horse=['id'=>7,'name'=>'Willow','arrangements'=>[['id'=>11,'party_name'=>'Fictional borrower','kind'=>'loan','state'=>'accepted','starts_on'=>'2026-12-01','ends_on'=>null,'responsibilities'=>'Basic profile']]];
        $records=['horses'=>[$horse],'shared'=>[],'received'=>[],'locations'=>[]];
        $list=$this->page('horses',['screen'=>'sharing','entity'=>7,'data'=>['horses'=>$records]]);
        self::assertStringContainsString('view=arrangement&amp;id=11',$list);
        $this->assertNoEditingFormsInMain($list);
        $end=$this->page('horses',['screen'=>'arrangement-end','entity'=>11,'data'=>['horses'=>$records]]);
        self::assertStringContainsString('End this grant',$end);
        self::assertStringContainsString('>Cancel</a>',$end);
        self::assertStringContainsString('view=arrangement&amp;id=11',$end);
        $missing=$this->page('horses',['screen'=>'arrangement-end','entity'=>12,'data'=>['horses'=>$records]]);
        self::assertStringContainsString('arrangement is unavailable',$missing);
        self::assertStringNotContainsString('Fictional borrower',$missing);
    }
    private function page(string $page,array $changes=[]):string
    {
        return (new Renderer(dirname(__DIR__,2).'/views'))->with(['organisationShell'=>$changes['organisationShell']??null])->render('account',array_replace(['page'=>$page,'surface'=>'my','environment'=>'test','developmentPages'=>true,'actor'=>['display_name'=>'Fictional actor'],'data'=>[],'error'=>null,'fieldErrors'=>[],'postedAction'=>'','values'=>[],'notice'=>null,'csrf'=>str_repeat('a',64),'operation'=>str_repeat('b',32)],$changes));
    }
    public function testStableRegisteredNamesAndContextualHorseActions():void
    {
        $horse=['id'=>7,'name'=>'Willow','registered_name'=>'Oakbrook Summer Breeze','breed'=>'Cob','sex'=>'mare','birth_year'=>2015,'version'=>1,'stays'=>[],'yard_history'=>[],'arrangements'=>[]];
        $data=['horses'=>['horses'=>[$horse],'shared'=>[],'received'=>[],'locations'=>[]]];
        $list=$this->page('horses',['screen'=>'list','search'=>'summer','data'=>$data]);self::assertStringContainsString('Willow',$list);self::assertStringContainsString('Oakbrook Summer Breeze',$list);
        $list=$this->page('horses',['screen'=>'list','search'=>'unknown name','data'=>$data]);self::assertStringNotContainsString('Oakbrook Summer Breeze',$list);
        $detail=$this->page('horses',['screen'=>'detail','entity'=>7,'data'=>$data]);self::assertStringContainsString('Stable name',$detail);self::assertStringContainsString('Registered name',$detail);self::assertStringContainsString('view=share-new&amp;id=7',$detail);self::assertStringContainsString('<summary>Sharing and loans</summary>',$detail);self::assertStringNotContainsString('canonical identity',$detail);
        $edit=$this->page('horses',['screen'=>'edit','entity'=>7,'data'=>$data]);self::assertStringContainsString('name="registered_name"',$edit);
    }
    private function assertNoEditingFormsInMain(string $html):void
    {
        $dom=new \DOMDocument();@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$x=new \DOMXPath($dom);self::assertSame(0,$x->query('//main//form[@method="post"]')->length);
    }
    public function testSignoutUsesDirectProtectedFormsOnBothPortals():void
    {
        foreach(['my','app'] as $surface){
            $dom=new \DOMDocument();@$dom->loadHTML($this->page('settings',['surface'=>$surface]),LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$x=new \DOMXPath($dom);
            self::assertSame(0,$x->query('//a[@href="/index.php/account/logout"]')->length);
            self::assertSame(1,$x->query('//aside//form[@method="post" and @action="/index.php/account/logout"]')->length);
            self::assertSame(str_repeat('a',64),$x->evaluate('string(//aside//form/input[@name="_csrf"]/@value)'));
            self::assertSame(0,$x->query('//aside//form/input[@name="everywhere"]')->length);
            self::assertSame('1',$x->evaluate('string(//main//form[@action="/index.php/account/logout"]/input[@name="everywhere"]/@value)'));
            self::assertStringContainsString('Sign out everywhere',$x->evaluate('string(//main)'));
        }
    }
    public function testSharedPortalNavigationAndHeaderHaveOnePrincipalHeading():void
    {
        $records=['horses'=>[],'shared'=>[],'received'=>[],'locations'=>[]];
        $html=$this->page('horses',['screen'=>'locations','data'=>['horses'=>$records]]);
        $dom=new \DOMDocument();@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$x=new \DOMXPath($dom);
        self::assertSame(1,$x->query('//h1')->length);
        self::assertSame('My locations',$x->evaluate('string(//h1)'));
        self::assertSame(0,$x->query('//main//nav[contains(@class,"nav-pills") or contains(@class,"nav-tabs")]')->length);
        self::assertSame(1,$x->query('//aside//a[@aria-current="page"]')->length);
        self::assertSame('/index.php/account/horses?view=locations',$x->evaluate('string(//aside//a[@aria-current="page"]/@href)'));
        self::assertSame(1,substr_count($html,'Fictional actor'));
        self::assertSame(1,$x->query('//header//a[@href="/index.php/account/settings"]')->length);
        self::assertSame(0,$x->query('//aside//a[@href="/index.php/account/password" or @href="/index.php/account/email"]')->length);
        self::assertSame(1,$x->query('//aside[contains(@class,"offcanvas-lg")]')->length);
        self::assertSame(0,$x->query('//aside//section[@aria-label="Development tools"]')->length);self::assertSame(0,$x->query('//main//*[@class="hl-reference-notice mb-4"]')->length);
        $html=$this->page('settings');
        self::assertStringContainsString('Design reference',$html);self::assertStringContainsString('Change password',$html);self::assertStringContainsString('Change login email',$html);
        $shell=['organisation'=>['id'=>1,'name'=>'Fictional yard'],'types'=>['livery'],'sites'=>['horse.read'=>[1]],'capabilities'=>['organisation.manage'=>false,'activity.read'=>false,'contact.read'=>false],'facilities'=>[]];
        $html=$this->page('password',['surface'=>'app','organisationShell'=>$shell]);
        @$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$x=new \DOMXPath($dom);
        self::assertSame('/index.php/account/settings',$x->evaluate('string(//aside//a[@aria-current="page"]/@href)'));
        self::assertSame(1,$x->query('//aside//a[contains(@href,"view=horses")]')->length);
    }
    public function testInvitationHasSpecificScopeUniqueIdsAndNoCodeEcho():void
    {
        $html=$this->page('invitation',['data'=>['offer'=>['id'=>42,'organisation'=>'Estate <synthetic>','contact'=>'Fictional customer','role_code'=>'location_manager','location'=>'North Yard']]]);
        self::assertStringContainsString('Estate &lt;synthetic&gt;',$html);self::assertStringContainsString('Location manager',$html);self::assertStringContainsString('North Yard',$html);
        $dom=new \DOMDocument();@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xpath=new \DOMXPath($dom);$ids=[];foreach($xpath->query('//*[@id]') as $node){$ids[]=$node->getAttribute('id');}self::assertSame(count($ids),count(array_unique($ids)));self::assertSame(1,$xpath->query('//input[@name="code"]')->length);self::assertSame('', $xpath->evaluate('string(//input[@name="code"]/@value)'));
    }
    public function testCustomerOnlyInvitationShowsConsentWithoutStaffGrant():void
    {
        $html=$this->page('invitation',['data'=>['offer'=>['id'=>42,'organisation'=>'Oakbrook','contact'=>'Emma Carter','role_code'=>null,'location'=>null]]]);
        self::assertStringContainsString('name="invitation_id" value="42"',$html);self::assertStringNotContainsString('name="grant_consent"',$html);
    }
    public function testReadonlyStaffSeeRecordsWithoutMutationControls():void
    {
        $tenant=['organisation'=>['id'=>1,'name'=>'Fictional club'],'can_manage'=>false,'activities'=>[],'facilities'=>[['id'=>3,'location_id'=>2,'name'=>'Visible School','can_manage'=>false]],'locations'=>[['id'=>2,'name'=>'Visible Yard','version'=>1,'can_manage'=>false,'can_manage_facilities'=>false]],'contacts'=>[],'invitations'=>[],'staff'=>[],'associations'=>[]];
        $html=$this->page('organisation',['surface'=>'app','data'=>['tenant'=>$tenant,'organisations'=>[['id'=>1,'name'=>'Fictional club']]]]);self::assertStringContainsString('Visible School',$html);self::assertStringNotContainsString('form-rename',$html);self::assertStringNotContainsString('id="form-facilities"',$html);self::assertStringNotContainsString('id="form-contact"',$html);self::assertStringContainsString('Leave staff access',$html);
    }
}
