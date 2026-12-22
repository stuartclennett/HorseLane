<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;

use HorseLane\View\Renderer;
use HorseLane\Records\RecordFields;
use HorseLane\Identity\ThemePreference;
use PHPUnit\Framework\TestCase;

final class UxEditorsTest extends TestCase
{
    private function xpath(string $html):\DOMXPath{$dom=new \DOMDocument();@$dom->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);return new \DOMXPath($dom);}
    public function testThemeTilesUseStableKeysAndShowTheSavedSelectionAndDefault():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');$html=$view->render('components/theme-settings',['theme'=>'pine','csrf'=>'synthetic','surface'=>'app']);$x=$this->xpath($html);
        self::assertSame(5,$x->query('//button[@name="theme"]')->length);self::assertSame('pine',$x->evaluate('string(//button[@aria-pressed="true"]/@value)'));self::assertStringContainsString('Default',$html);self::assertStringContainsString('across devices and portals',$html);self::assertSame('oak-gold',ThemePreference::resolve('unknown'));self::assertSame('oak-gold',ThemePreference::resolve(null));
        $html=$view->render('components/theme-settings',['theme'=>'pine','csrf'=>'synthetic','fieldErrors'=>['theme'=>'Choose one of the listed themes.']]);$x=$this->xpath($html);self::assertSame(1,$x->query('//*[@id="form-settings-theme" and @aria-invalid="true" and @aria-describedby="form-settings-theme-error"]')->length);self::assertSame(1,$x->query('//*[@id="form-settings-theme-error"]')->length);
    }
    public function testHorseEditorRetainsTheCompleteFieldCatalogueAndOpensInvalidIdentity():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');$row=['id'=>7,'name'=>'Willow <horse>','media_id'=>12,'profile_revision'=>4,'profile'=>['sex'=>'unknown','birth_date'=>'2018-05-12','birth_year'=>'2018','ueln'=>'retained UELN','notes'=>'Keep this history']];
        $html=$view->render('records',['surface'=>'my','actor'=>['display_name'=>'Olivia Banks','person_id'=>1],'csrf'=>'synthetic','kind'=>'horse','org'=>null,'site'=>null,'id'=>7,'mode'=>'edit','row'=>$row,'rows'=>[],'providers'=>[],'base'=>'/index.php/account/records?kind=horse','data'=>['can_edit'=>true],'error'=>'Check the life number.','fieldErrors'=>['ueln'=>'Check the life number.'],'notice'=>null,'input'=>[],'values'=>null]);$x=$this->xpath($html);
        foreach(RecordFields::groups('horse') as $fields){foreach(array_keys($fields) as $key){self::assertGreaterThan(0,$x->query('//*[@name="'.$key.'"]')->length,$key);}}
        self::assertSame('2018-05-12',$x->evaluate('string(//input[@name="birth_date"]/@value)'));self::assertSame('unknown',$x->evaluate('string(//input[@name="sex" and @checked]/@value)'));self::assertSame(4,$x->query('//input[@name="sex"]')->length);self::assertSame(1,$x->query('//details[@open][.//input[@name="ueln"]]')->length);
        self::assertSame(1,$x->query('//form[@data-horse-editor]')->length);self::assertSame(1,$x->query('//input[@name="photo"]')->length);self::assertSame(1,$x->query('//input[@name="remove_photo"]')->length);self::assertStringContainsString('8 MiB',$html);self::assertStringContainsString('Keep this history',$html);self::assertSame(1,$x->query('//h1')->length);self::assertStringNotContainsString('newHorsePic',$html);
    }
    public function testDiaryUsesNativeChoicesAndKeepsEditedHorseFixed():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');$base=['surface'=>'my','actor'=>['display_name'=>'Olivia'],'csrf'=>'synthetic','input'=>['horse'=>'1'],'mode'=>'new','row'=>null,'rows'=>[],'total'=>0,'page'=>1,'filter'=>[],'horses'=>[['id'=>1,'name'=>'Willow','can_write'=>true],['id'=>2,'name'=>'Bramble','can_write'=>true]],'graph'=>[],'graphHorse'=>null,'error'=>null,'fieldErrors'=>[],'notice'=>null,'url'=>static fn($q=[])=>'/index.php/account/diary?'.http_build_query($q),'id'=>null];
        $html=$view->render('diary',$base);$x=$this->xpath($html);self::assertSame(2,$x->query('//input[@type="radio" and @name="horse"]')->length);self::assertSame('1',$x->evaluate('string(//input[@name="horse" and @checked]/@value)'));self::assertSame(5,$x->query('//input[@type="radio" and @name="activity"]')->length);self::assertSame(2,$x->query('//input[@type="range" and @min="1" and @max="10" and @step="1"]')->length);self::assertSame('0',$x->evaluate('string(//input[@name="condition_chosen"]/@value)'));
        $row=['id'=>3,'horse_id'=>1,'horse_name'=>'Willow','local_date'=>'2026-12-18','local_time'=>'14:30:00','timezone'=>'Europe/London','body'=>"First paragraph.\n\nSecond paragraph.",'activity'=>'Hacking','condition_score'=>8,'behaviour_score'=>9,'revision'=>4];$html=$view->render('diary',array_replace($base,['row'=>$row,'mode'=>'edit','id'=>3,'input'=>[]]));$x=$this->xpath($html);
        self::assertSame(0,$x->query('//input[@name="horse"]')->length);self::assertSame('2026-12-18',$x->evaluate('string(//input[@name="date"]/@value)'));self::assertSame('8',$x->evaluate('string(//input[@name="condition"]/@value)'));self::assertStringContainsString("First paragraph.\n\nSecond paragraph.",$html);self::assertSame(1,$x->query('//h1')->length);
    }
    public function testHomeStripIsOnlyForMultipleHorsesAndProfileNeedsNoSearchBox():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');foreach([0,1,3] as $count){$horses=[];for($i=1;$i<=$count;$i++)$horses[]=['id'=>$i,'name'=>'Willow '.$i];$html=$view->render('personal-home',['data'=>['personal_overview'=>['horses'=>$horses,'agenda'=>[],'attention'=>[],'diary'=>[],'results'=>[]]]]);self::assertSame($count>1,str_contains($html,'hl-stable-strip'));self::assertStringNotContainsString('hl-horse-initial',$html);}
        $choices=[];for($i=1;$i<=5;$i++)$choices[]=['id'=>$i,'name'=>'Willow '.$i];$html=$view->render('components/horse-filter',['choices'=>$choices,'profile'=>true]);self::assertStringContainsString('data-horse-picker',$html);self::assertStringNotContainsString('data-horse-search',$html);
    }
}
