<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Identity\FileSyntheticDelivery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SyntheticDeliveryTest extends TestCase
{
    public function testPrivateFictionalOnlyTransportAndProductionRejection(): void
    {
        $dir=sys_get_temp_dir().'/hl-delivery-'.bin2hex(random_bytes(8));mkdir($dir,0700);
        try{
            $delivery=new FileSyntheticDelivery($dir,'test');$code=bin2hex(random_bytes(32));$delivery->send('registration','fictional@m2-fixture.example',$code);
            $files=glob($dir.'/*.json');self::assertCount(1,$files);$row=json_decode(file_get_contents($files[0]),true,8,JSON_THROW_ON_ERROR);self::assertSame($code,$row['code']);
            foreach([fn()=>$delivery->send('registration','fictional@example.com',$code),fn()=>$delivery->send('unapproved','fictional@m2-fixture.example',$code),fn()=>new FileSyntheticDelivery($dir,'production'),fn()=>new FileSyntheticDelivery(dirname(__DIR__,2).'/public/app','test')] as $action){try{$action();self::fail('Unsafe transport accepted.');}catch(RuntimeException){self::assertTrue(true);}}
            self::assertCount(1,glob($dir.'/*.json'));
        }finally{foreach(glob($dir.'/*')?:[] as $file){unlink($file);}rmdir($dir);}
    }
}
