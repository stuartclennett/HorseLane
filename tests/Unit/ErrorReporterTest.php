<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;

use HorseLane\Support\ErrorReporter;
use PHPUnit\Framework\TestCase;

final class ErrorReporterTest extends TestCase
{
    public function testStructuredErrorRetainsCorrelationWithoutRawMessageOrHeaderFields(): void
    {
        $dir=sys_get_temp_dir().'/hl-errors-'.bin2hex(random_bytes(8));mkdir($dir,0700);
        try{
            $reporter=new ErrorReporter($dir,str_repeat('a',32));$reporter->record('exception',\RuntimeException::class);
            $file=glob($dir.'/*')[0];$entry=json_decode(file_get_contents($file),true,8,JSON_THROW_ON_ERROR);
            self::assertSame(['time','request_id','category','exception_class'],array_keys($entry));
            self::assertSame(str_repeat('a',32),$entry['request_id']);self::assertSame('RuntimeException',$entry['exception_class']);
            try{$reporter->record('URL?token=UNSAFE');self::fail('Untrusted event accepted.');}catch(\RuntimeException){self::assertStringNotContainsString('UNSAFE',file_get_contents($file));}
        }finally{foreach(glob($dir.'/*') as $file){unlink($file);}rmdir($dir);}
    }

    public function testRealFatalSupplementPreservesNativeDiagnosticWhileStructuredEventExcludesIt(): void
    {
        $dir=sys_get_temp_dir().'/hl-errors-'.bin2hex(random_bytes(8));mkdir($dir,0700);$pipes=[];$native=$dir.'/native.log';
        try{
            $process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','xdebug.log=','-d','display_errors=0','-d','log_errors=1','-d','error_log='.$native,dirname(__DIR__).'/Support/error-worker.php',$dir],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($process);fclose($pipes[0]);stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($process);
            self::assertNotSame(0,$status);self::assertStringContainsString('M2_SYNTHETIC_NATIVE_DIAGNOSTIC',file_get_contents($native));
            $structured=glob($dir.'/errors-*.jsonl');self::assertCount(1,$structured);$entry=file_get_contents($structured[0]);self::assertStringContainsString('fatal',$entry);self::assertStringNotContainsString('M2_SYNTHETIC_NATIVE_DIAGNOSTIC',$entry);
        }finally{foreach(glob($dir.'/*') as $file){unlink($file);}rmdir($dir);}
    }
}
