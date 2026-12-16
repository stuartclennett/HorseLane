<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class AccountViewTest extends TestCase
{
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
