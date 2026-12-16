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
        self::assertStringContainsString('Save profile',$edit);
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
        self::assertStringContainsString('Register horse',$html);
        self::assertStringNotContainsString('name="customer_name"',$html);
        $html=$this->page('livery',['surface'=>'app','screen'=>'horses','siteFilter'=>99,'data'=>$data]);
        self::assertStringContainsString('unavailable in your current scope',$html);
    }
    private function page(string $page,array $changes=[]):string
    {
        return (new Renderer(dirname(__DIR__,2).'/views'))->render('account',array_replace(['page'=>$page,'surface'=>'my','environment'=>'test','actor'=>['display_name'=>'Fictional actor'],'data'=>[],'error'=>null,'fieldErrors'=>[],'postedAction'=>'','values'=>[],'notice'=>null,'csrf'=>str_repeat('a',64),'operation'=>str_repeat('b',32)],$changes));
    }
    public function testInvitationHasSpecificScopeUniqueIdsAndNoCodeEcho():void
    {
        $html=$this->page('invitation',['data'=>['offer'=>['id'=>42,'organisation'=>'Estate <synthetic>','contact'=>'Fictional customer','role_code'=>'location_manager','location'=>'North Yard']]]);
        self::assertStringContainsString('Estate &lt;synthetic&gt;',$html);self::assertStringContainsString('Location manager',$html);self::assertStringContainsString('North Yard',$html);
        $dom=new \DOMDocument();@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xpath=new \DOMXPath($dom);$ids=[];foreach($xpath->query('//*[@id]') as $node){$ids[]=$node->getAttribute('id');}self::assertSame(count($ids),count(array_unique($ids)));self::assertSame(1,$xpath->query('//input[@name="code"]')->length);self::assertSame('', $xpath->evaluate('string(//input[@name="code"]/@value)'));
    }
    public function testReadonlyStaffSeeRecordsWithoutMutationControls():void
    {
        $tenant=['organisation'=>['id'=>1,'name'=>'Fictional club'],'can_manage'=>false,'activities'=>[],'facilities'=>[['id'=>3,'location_id'=>2,'name'=>'Visible School','can_manage'=>false]],'locations'=>[['id'=>2,'name'=>'Visible Yard','version'=>1,'can_manage'=>false,'can_manage_facilities'=>false]],'contacts'=>[],'invitations'=>[],'staff'=>[],'associations'=>[]];
        $html=$this->page('organisation',['surface'=>'app','data'=>['tenant'=>$tenant,'organisations'=>[['id'=>1,'name'=>'Fictional club']]]]);self::assertStringContainsString('Visible School',$html);self::assertStringNotContainsString('form-rename',$html);self::assertStringNotContainsString('id="form-facilities"',$html);self::assertStringNotContainsString('id="form-contact"',$html);self::assertStringContainsString('Leave staff access',$html);
    }
}
