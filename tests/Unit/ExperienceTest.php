<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;

use HorseLane\View\{Experience,Renderer};
use PHPUnit\Framework\TestCase;

final class ExperienceTest extends TestCase
{
    public function testSeasonsUseTheCurrentUkDateAndAllowlistedScenes():void
    {
        foreach(['2027-02-28 23:59'=>'winter','2027-03-01 00:00'=>'spring','2027-06-01 00:00'=>'summer','2027-09-01 00:00'=>'autumn','2027-12-01 00:00'=>'winter'] as $date=>$season){self::assertSame($season,Experience::season(new \DateTimeImmutable($date,new \DateTimeZone('Europe/London'))));}
        self::assertNull(Experience::scene('../../private'));
        foreach(Experience::SCENES as $scene){foreach(['03'=>'spring','06'=>'summer','09'=>'autumn','12'=>'winter'] as $month=>$season){self::assertSame('/assets/banners/'.$scene.'/'.$season.'.webp',Experience::scene($scene,new \DateTimeImmutable('2027-'.$month.'-15')));}}
    }
    public function testRememberedChoiceNeverGrantsAccessAndAllExplicitlyResets():void
    {
        $session=[];$horses=[['id'=>1,'name'=>'Willow'],['id'=>2,'name'=>'Willow']];
        self::assertNull(Experience::selection($session,[],$horses)['id']);
        self::assertSame(2,Experience::selection($session,['horse'=>'2'],$horses)['id']);
        self::assertSame(2,Experience::selection($session,[],$horses)['id']);
        self::assertTrue(Experience::selection($session,[],[$horses[0]])['stale']);self::assertArrayNotHasKey('personal_horse',$session);
        Experience::selection($session,['horse'=>'1'],$horses);self::assertNull(Experience::selection($session,['horse'=>'all'],$horses)['id']);self::assertArrayNotHasKey('personal_horse',$session);
        $this->expectException(\DomainException::class);Experience::selection($session,['horse'=>'99'],$horses);
    }
    public function testHorseChooserAdaptsWithoutExposingTechnicalIdsAsLabels():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');
        foreach([0,1,2,4,5] as $count){$horses=[];for($i=1;$i<=$count;$i++){$horses[]=['id'=>$i,'name'=>'Willow '.$i,'registered_name'=>'Oakfield Willow '.$i];}$html=$view->render('components/horse-filter',['choices'=>$horses]);
            self::assertSame($count>=5,str_contains($html,'data-horse-search'));self::assertSame($count>1,str_contains($html,'Choose a horse'));
            if($count>1&&$count<5){self::assertStringContainsString('All horses',$html);}
        }
    }
    public function testSceneRemainsDecorativeAndResultNeverInventsAPrize():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');$html=$view->render('components/scenic-heading',['title'=>'Willow <script>','scene'=>'horse-profile','portrait'=>['name'=>'Willow','src'=>null]]);
        self::assertStringContainsString('Willow &lt;script&gt;',$html);self::assertStringContainsString('alt="" aria-hidden="true"',$html);self::assertStringContainsString('No photo yet',$html);self::assertSame(1,substr_count($html,'<h1>'));
        $html=$view->render('components/result-card',['entry'=>['horse_name'=>'Willow'],'result'=>['status'=>'eliminated','placing'=>'']]);self::assertStringNotContainsString('bi-award',$html);self::assertStringContainsString('Eliminated',$html);
        $html=$view->render('components/result-card',['entry'=>['horse_name'=>'Willow'],'result'=>['status'=>'placed','placing'=>'2=']]);self::assertStringContainsString('Placing: 2=',$html);
    }
}
