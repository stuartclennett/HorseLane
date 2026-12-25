<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class RecordListsTest extends TestCase
{
    private function view():Renderer{return new Renderer(dirname(__DIR__,2).'/views');}
    private function customers(array $input=[]):string
    {
        $records=['contacts'=>[],'horses'=>[],'can_link'=>true];for($id=1;$id<=35;$id++){$records['contacts'][]=['id'=>$id,'name'=>$id<3?'Duplicate Name':'Other '.sprintf('%02d',$id),'email'=>'contact'.$id.'@layout.example','active_link_id'=>null,'profile'=>[]];}
        $records['horses']=[['id'=>11,'contact_id'=>1,'location_id'=>7,'name'=>'First horse'],['id'=>12,'contact_id'=>1,'location_id'=>7,'name'=>'Second horse']];
        return $this->view()->render('components/customers-collection',['records'=>$records,'contacts'=>$records['contacts'],'sites'=>[7=>'North Yard'],'orgId'=>9,'collectionInput'=>$input,'collectionErrors'=>[],'url'=>static fn($view,$id)=>'/index.php/account/livery?'.http_build_query(['organisation'=>9,'view'=>$view,'id'=>$id,'return'=>http_build_query($input)])]);
    }
    private function xpath(string $html):\DOMXPath{$dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);return new \DOMXPath($dom);}
    public function testDuplicateCustomersUseDistinctIdentityLinksAndKeepRelatedHorses():void
    {
        $html=$this->customers(['q'=>'Duplicate','sort'=>'name-desc']);$xp=$this->xpath($html);self::assertStringNotContainsString('hl-record-action',$html);self::assertStringNotContainsString('>Action<',$html);$links=$xp->query('//tbody/tr/th[@scope="row"]//a');self::assertCount(2,$links);self::assertNotSame($links[0]->getAttribute('href'),$links[1]->getAttribute('href'));self::assertStringContainsString('organisation=9',$links[0]->getAttribute('href'));self::assertStringContainsString('return=q%3DDuplicate%26sort%3Dname-desc',$links[0]->getAttribute('href'));self::assertCount(2,$xp->query('//td[contains(@class,"hl-record-horses")]//a'));self::assertStringNotContainsString('onclick',$html);
    }
    public function testSearchPaginationAndNoScriptControlsUseTheSameRecordProjection():void
    {
        self::assertCount(30,$this->xpath($this->customers())->query('//tbody/tr'));self::assertCount(5,$this->xpath($this->customers(['page'=>'2']))->query('//tbody/tr'));$html=$this->customers(['q'=>'Second horse']);self::assertCount(1,$this->xpath($html)->query('//tbody/tr'));self::assertStringContainsString('type="search"',$html);self::assertStringContainsString('<details',$html);self::assertStringContainsString('type="submit" data-search-submit',$html);
    }
    public function testSharedTableNeedsNoActionColumnAndKeepsExplicitOperations():void
    {
        $rows=[['name'=>'<a href="/detail">Named record</a>','amount'=>'£20.00','operations'=>'<form method="post"><button name="action" value="approve">Approve</button><button name="action" value="decline">Decline</button></form>']];
        $columns=[['key'=>'name','label'=>'Record','primary'=>true,'size'=>'primary'],['key'=>'amount','label'=>'Amount','size'=>'number']];$html=$this->view()->render('components/responsive-records',['caption'=>'Records','columns'=>$columns,'rows'=>$rows]);self::assertCount(2,$this->xpath($html)->query('//thead//th'));self::assertStringContainsString('role="rowheader"',$html);self::assertStringContainsString('hl-col-number',$html);
        $columns[]=['key'=>'operations','label'=>'Decisions','size'=>'compact'];$html=$this->view()->render('components/responsive-records',['caption'=>'Records','columns'=>$columns,'rows'=>$rows]);self::assertCount(2,$this->xpath($html)->query('//form/button'));self::assertStringContainsString('method="post"',$html);
    }
    public function testHorseCardHasIndependentNativeProfileAndRelationshipLinks():void
    {
        $html=$this->view()->render('components/horse-card',['name'=>'Horse <name>','href'=>'/horse','relationships'=>[['type'=>'Customer','label'=>'Customer','href'=>'/customer'],['type'=>'Package','label'=>'Package','href'=>'/package']]]);self::assertStringNotContainsString('stretched-link',$html);self::assertStringNotContainsString('onclick',$html);self::assertStringContainsString('Horse &lt;name&gt;',$html);self::assertCount(3,$this->xpath($html)->query('//a'));
    }
}
