<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\ShowWorkspace;
final class BusinessWorkspaceTest extends \PHPUnit\Framework\TestCase
{
    private function data():array{return ['can_manage'=>true,'event'=>['kind'=>'competition'],'items'=>[['id'=>1,'name'=>'In hand','starts_at'=>'2026-12-26 09:00:00','area'=>'Oak'],['id'=>2,'name'=>'Ridden','starts_at'=>'2026-12-26 09:00:00','area'=>'Meadow']],'entries'=>[['id'=>10,'item_id'=>1,'rider_name'=>'Nina Ward','horse_name'=>'Willow','registered_name'=>'','booker_name'=>'Olivia','status'=>'confirmed','start_at'=>null,'position'=>null],['id'=>11,'item_id'=>1,'rider_name'=>'Nina Ward','horse_name'=>'Bramble','registered_name'=>'Amber Bramble','booker_name'=>'Alex','status'=>'confirmed','start_at'=>'2026-12-26 09:15:00','position'=>2]]];}
    public function testRunningOrderNeverUsesRegistrationOrderAndSearchDisambiguatesHorses():void{$d=$this->data();$all=ShowWorkspace::build($d,['class'=>1]);self::assertSame(2,$all['total']);self::assertCount(2,$all['items']);$running=ShowWorkspace::build($d,['class'=>1,'entry_view'=>'running']);self::assertSame([11],array_column($running['entries'],'id'));$found=ShowWorkspace::build($d,['class'=>1,'q'=>'Willow']);self::assertSame([10],array_column($found['entries'],'id'));self::assertSame([],ShowWorkspace::build($d,['class'=>2])['entries']);self::assertSame(1,ShowWorkspace::build($d,['page'=>99])['page']);}
    public function testWorkspaceRendersRealPrintAndDetailReturnsWithoutUninitialisedState():void
    {
        $d=$this->data();$d['event']+=['id'=>9,'timezone'=>'Europe/London','title'=>'Birchwood Show','starts_at'=>'2026-12-26 09:00:00','venue_name'=>'Meadow'];foreach($d['items'] as &$i){$i+=['confirmed'=>2,'held'=>0,'remaining'=>10];}unset($i);foreach($d['entries'] as &$x){$x+=['start_published'=>0];}unset($x);
        $url=static fn($q=[])=>'/index.php/account/events?'.http_build_query(['organisation'=>7]+$q);$html=(new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views'))->render('components/show-workspace',['detail'=>$d,'input'=>['class'=>1,'q'=>'Nina'],'org'=>7,'url'=>$url]);self::assertStringContainsString('Print entries',$html);self::assertStringContainsString('show_return=',$html);self::assertSame(2,substr_count($html,'Booked by '));self::assertStringContainsString('Willow',$html);self::assertStringContainsString('Bramble',$html);
    }

    public function testManagementAndParentClassRemainMandatory():void{$d=$this->data();$this->expectException(\DomainException::class);ShowWorkspace::build($d,['class'=>99]);}
    public function testPublicResultsAreNeverAnOrganiserWorkspace():void{$d=$this->data();$d['can_manage']=false;$this->expectException(\DomainException::class);ShowWorkspace::build($d,[]);}
}
