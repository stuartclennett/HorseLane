<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}$options=getopt('',['config:','ca:']);\HorseLane\Database\TestTarget::load($options['config']??'');$config=\HorseLane\Core\Config::load(dirname(__DIR__));if($config->environment!=='test'||!is_file($options['ca']??'')){throw new RuntimeException('Guarded test web mode and trusted CA required.');}
    putenv('HORSELANE_TEST_CONFIG='.$options['config']);putenv('HORSELANE_TEST_CA='.$options['ca']);putenv('HORSELANE_M5_HTTPS=test');
    $process=proc_open([PHP_BINARY,'-d','xdebug.mode=off',dirname(__DIR__).'/vendor/bin/phpunit','--filter','testHttpsEndToEndCareDocumentsCalendarAndRota|testOrganisationLoginChoosesOnlyWhenNecessary',dirname(__DIR__).'/tests/Http/CareHttpsTest.php'],[0=>STDIN,1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__),null,['bypass_shell'=>true]);if(!is_resource($process)){throw new RuntimeException();}exit(proc_close($process));
}catch(Throwable){fwrite(STDERR,"M5 HTTPS verification refused; check guarded test-only configuration.\n");exit(1);}
