<?php
declare(strict_types=1);

// Owner-operated local console utility, never an HTTP mailbox or ordinary log.
use HorseLane\Core\Config;
use HorseLane\Identity\{IdentityRuntime,LoginEmail};
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}
    $options=getopt('',['email:','purpose:']);$address=new LoginEmail($options['email']??'');$purpose=$options['purpose']??'';
    if(!str_ends_with($address->key,'.example')||!in_array($purpose,['registration','recovery','email-change','invitation','horse-sharing','horse-link'],true)){throw new RuntimeException();}
    $config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException();}
    IdentityRuntime::load($config); // Reuse canonical private-path/key and dev-target validation.
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$directory=realpath($settings['delivery_directory']);$latest=null;
    foreach(new DirectoryIterator($directory) as $file){
        if(!$file->isFile()||$file->isLink()||!preg_match('/\A[0-9a-f]{32}\.json\z/D',$file->getFilename())){continue;}
        $row=json_decode(file_get_contents($file->getPathname()),true,8,JSON_THROW_ON_ERROR);
        if(($row['purpose']??null)!==$purpose||strtolower($row['recipient']??'')!==$address->key){continue;}
        $time=(float)(new DateTimeImmutable($row['created_at']))->format('U.u');
        if($latest===null||$time>$latest['time']){$latest=['time'=>$time,'row'=>$row];}
    }
    if($latest===null){echo "No matching synthetic delivery.\n";exit(0);}
    $row=$latest['row'];if(!preg_match('/\A[0-9a-f]{64}\z/D',$row['code']??'')){throw new RuntimeException();}
    echo "PRIVATE SYNTHETIC DELIVERY — do not copy into logs or Git\n".$row['purpose']." | ".$row['created_at']."\nCode: ".$row['code']."\n";
}catch(Throwable){fwrite(STDERR,"Use the local private runtime and --email=<fictional .example address> --purpose=registration|recovery|email-change|invitation|horse-sharing|horse-link.\n");exit(1);}
