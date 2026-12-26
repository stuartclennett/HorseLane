<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;

use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class UxPreservationTest extends TestCase
{
    private function heading(string $page,string $screen,array $data,?int $id=null):string
    {
        return (new Renderer(dirname(__DIR__,2).'/views'))->render('components/account-heading',['titles'=>[$page=>'Horses'],'page'=>$page,'screen'=>$screen,'entity'=>$id,'data'=>$data,'surface'=>$page==='horses'?'my':'app','actor'=>[],'siteFilter'=>null]);
    }
    public function testBusinessHorseHeadingsKeepSeasonalArtContextPhotoAndSinglePrimaryAction():void
    {
        $data=['tenant'=>['organisation'=>['id'=>7,'name'=>'Synthetic yard']],'livery'=>['locations'=>[['id'=>3,'name'=>'North field']],'horses'=>[['id'=>11,'name'=>'Milan','location_id'=>3,'media_id'=>2]]]];
        $list=$this->heading('livery','horses',$data);
        self::assertStringContainsString('data-scene="my-horses"',$list);self::assertStringContainsString('<h1>Horses</h1>',$list);
        self::assertStringContainsString('data-record-action="Add horse"',$list);self::assertStringContainsString('view=horse-new',$list);
        $detail=$this->heading('livery','horse',$data,11);
        self::assertStringContainsString('data-scene="horse-profile"',$detail);self::assertStringContainsString('<h1>Milan</h1>',$detail);
        self::assertStringContainsString('North field',$detail);self::assertStringContainsString('Synthetic yard',$detail);
        self::assertStringContainsString('kind=yard-horse&amp;view=media&amp;size=detail&amp;organisation=7&amp;location=3&amp;id=11',$detail);
        self::assertSame(1,substr_count($detail,'>Edit horse<i'));
        $data['livery']['locations']=[];self::assertStringNotContainsString('view=horse-new',$this->heading('livery','horses',$data));
        $data['livery']['horses'][0]['media_id']=null;self::assertStringContainsString('No photo yet',$this->heading('livery','horse',$data,11));
    }
    public function testSharedHorseNeverAcquiresEditOrPrivatePhotoAuthority():void
    {
        $horse=['id'=>11,'name'=>'Shared horse','breed'=>'','sex'=>'unknown','editable'=>false,'care_read'=>true];
        $data=['horses'=>['horses'=>[],'shared'=>[$horse]]];
        $html=$this->heading('horses','detail',$data,11);
        self::assertStringContainsString('No photo yet',$html);self::assertStringNotContainsString('data-record-action=',$html);
        self::assertStringNotContainsString('view=edit',$html);self::assertStringNotContainsString('view=media',$html);
        $data['horses']['shared'][0]['editable']=true;$html=$this->heading('horses','detail',$data,11);
        self::assertStringContainsString('data-record-action="Edit horse"',$html);self::assertStringNotContainsString('view=media',$html);
        $html=$this->heading('horses','detail',$data,999);
        self::assertStringNotContainsString('data-record-action=',$html);self::assertStringNotContainsString('view=edit',$html);
    }
    public function testCareGroupRetainsReadOnlyAndWriteCapabilitiesWithoutGenericPermissionCopy():void
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');
        foreach([false,true] as $canRecord){$html=$view->render('components/horse-care-actions',['horse'=>11,'organisation'=>7,'location'=>3,'canRecord'=>$canRecord]);
            self::assertStringContainsString('data-record-actions',$html);self::assertStringContainsString('Care history',$html);self::assertStringContainsString('Documents',$html);
            self::assertSame($canRecord,str_contains($html,'>Record care<'));self::assertSame($canRecord,str_contains($html,'>Arrange appointment<'));
            self::assertStringNotContainsString('Access follows',$html);self::assertStringContainsString('organisation=7&amp;location=3&amp;horse=11',$html);
        }
    }
}
