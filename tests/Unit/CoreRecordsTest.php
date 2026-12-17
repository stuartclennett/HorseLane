<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Records\{RecordFields,PrivateImages};
use PHPUnit\Framework\TestCase;

final class CoreRecordsTest extends TestCase
{
    public function testContactTypeIsInferredRatherThanTrustedFromInput():void
    {
        $p=RecordFields::validate('person',['first_name'=>'Lucy','surname'=>'Hart','methods'=>[['label'=>'Work','value'=>'lucy@fiction.example','type'=>'phone'],['label'=>'Mobile','value'=>'+44 (0) 7700 900123']]]);
        self::assertSame(['email','phone'],array_column($p['methods'],'type'));
        $this->expectException(\InvalidArgumentException::class);
        RecordFields::validate('person',['first_name'=>'Lucy','surname'=>'Hart','methods'=>[['label'=>'Work','value'=>'not a contact value']]]);
    }
    public function testRelationshipLookupPreservesLegacyDescriptionAndRequiresOtherText():void
    {
        $legacy=RecordFields::relationshipEntry(['name'=>'Oliver','relationship'=>'Family friend','telephone'=>'01632 960123']);
        $p=RecordFields::validate('person',['first_name'=>'Lucy','surname'=>'Hart','emergency'=>[$legacy]]);
        self::assertSame('Other',$p['emergency'][0]['relationship']);self::assertSame('Family friend',$p['emergency'][0]['relationship_description']);
        self::assertCount(9,RecordFields::RELATIONSHIPS);
        $this->expectException(\InvalidArgumentException::class);
        RecordFields::validate('person',['first_name'=>'Lucy','surname'=>'Hart','emergency'=>[['name'=>'Oliver','relationship'=>'Other','telephone'=>'01632 960123']]]);
    }
    public function testArbitraryRelationshipsAreRejected():void
    {
        $this->expectException(\InvalidArgumentException::class);
        RecordFields::validate('person',['first_name'=>'Lucy','surname'=>'Hart','emergency'=>[['name'=>'Oliver','relationship'=>'Unlisted value','telephone'=>'01632 960123']]]);
    }
    public function testProfilePresentationKeepsStructuredAndLegacyNamesAndLiveCustomerContext():void
    {
        $view=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');
        $base=['surface'=>'my','actor'=>['person_id'=>1,'display_name'=>'Lucy Hart'],'csrf'=>'synthetic','kind'=>'person','org'=>null,'site'=>null,'id'=>1,'mode'=>'edit','rows'=>[],'providers'=>[],'base'=>'/index.php/account/records?kind=person','data'=>['can_edit'=>true],'error'=>null,'notice'=>null,'input'=>[],'values'=>null];
        $row=['id'=>1,'name'=>'Dr Lucy Hart','profile_revision'=>1,'profile'=>['first_name'=>'Lucy','middle_names'=>'Jane','surname'=>'Hart']];
        $html=$view->render('records',$base+['row'=>$row]);
        self::assertMatchesRegularExpression('/id="record-first_name"[^>]+value="Lucy"/',$html);self::assertMatchesRegularExpression('/id="record-surname"[^>]+value="Hart"/',$html);
        $row['profile']=[];$html=$view->render('records',$base+['row'=>$row]);self::assertStringContainsString('Existing display name: <strong>Dr Lucy Hart</strong>',$html);self::assertMatchesRegularExpression('/id="record-first_name"[^>]+value=""/',$html);
        $row['contact_source']='live';$row['profile']=['first_name'=>'Lucy','surname'=>'Hart','telephone'=>'01632 960123','customer_status'=>'active'];
        $html=$view->render('records',array_replace($base,['surface'=>'app','kind'=>'contact','org'=>2,'row'=>$row,'data'=>['can_edit'=>true,'record_contacts'=>[['id'=>9,'name'=>'Unrelated customer']]]]));
        self::assertStringContainsString('01632 960123',$html);self::assertStringContainsString('Read-only personal information',$html);self::assertStringNotContainsString('name="first_name"',$html);self::assertStringNotContainsString('business-contact-ids',$html);self::assertStringContainsString('name="customer_status"',$html);
    }
    public function testHorseIdentifiersAndHandsRemainExact():void
    {$p=RecordFields::validate('horse',['height'=>'16.2','passport_number'=>'000-AB/01','ueln'=>'000123','birth_year'=>'2015']);self::assertSame('16.2',$p['height']);self::assertSame('000-AB/01',$p['passport_number']);self::assertSame('000123',$p['ueln']);$this->expectException(\InvalidArgumentException::class);RecordFields::validate('horse',['height'=>'16.4']);}
    public function testStructuredPersonAndEmergencyDataAreValidated():void
    {$p=RecordFields::validate('contact',['first_name'=>'Emily','surname'=>'Carter','methods'=>[['label'=>'Work','type'=>'email','value'=>'work@fiction.example','primary'=>'1']],'emergency'=>[['name'=>'James Carter','relationship'=>'Sibling','telephone'=>'+44 1632 960001','next_of_kin'=>'1']]]);self::assertSame('James Carter',$p['emergency'][0]['name']);self::assertSame('1',$p['emergency'][0]['next_of_kin']);$this->expectException(\InvalidArgumentException::class);RecordFields::validate('contact',['first_name'=>'Emily','surname'=>'Carter','methods'=>[['type'=>'email','value'=>'a@fiction.example','primary'=>'1'],['type'=>'email','value'=>'b@fiction.example','primary'=>'1']]]);}
    public function testImagePipelineReencodesResizesAndRejectsMixedUploads():void
    {
        $directory=sys_get_temp_dir().'/horselane-m4-image-'.bin2hex(random_bytes(8));mkdir($directory,0700);$input=$directory.'/source.png';$images=new PrivateImages($directory);$new=null;
        try{$image=imagecreatetruecolor(2200,1100);imagepng($image,$input);unset($image);$new=$images->decode($input);self::assertSame([2048,1024],array_slice(getimagesize($images->path($new)),0,2));self::assertSame([480,240],array_slice(getimagesize($images->path($new,'card')),0,2));self::assertSame('image/jpeg',(new \finfo(FILEINFO_MIME_TYPE))->file($images->path($new)));file_put_contents($input,'<script>alert(1)</script>',FILE_APPEND);$this->expectException(\InvalidArgumentException::class);$images->decode($input);}finally{if($new!==null){$images->discard($new);}unlink($input);rmdir($directory);}
    }
    public function testPathTraversalIsRejected():void
    {$images=new PrivateImages(sys_get_temp_dir());$this->expectException(\InvalidArgumentException::class);$images->path('../private');}
    public function testOversizedByteAndPixelInputsAreRejectedBeforeDecoding():void
    {
        $path=tempnam(sys_get_temp_dir(),'hl-image-limit-');$images=new PrivateImages(sys_get_temp_dir());
        try{
            file_put_contents($path,str_repeat('x',8*1024*1024+1));try{$images->decode($path);self::fail('Oversized file accepted.');}catch(\InvalidArgumentException $e){self::assertStringContainsString('8 MiB',$e->getMessage());}
            $image=imagecreatetruecolor(1,1);imagepng($image,$path);unset($image);$bytes=file_get_contents($path);$bytes=substr_replace($bytes,pack('NN',6000,5000),16,8);$bytes=substr_replace($bytes,pack('N',crc32(substr($bytes,12,17))),29,4);file_put_contents($path,$bytes);try{$images->decode($path);self::fail('Oversized dimensions accepted.');}catch(\InvalidArgumentException $e){self::assertStringContainsString('24 megapixels',$e->getMessage());}
        }finally{unlink($path);}
    }
}
