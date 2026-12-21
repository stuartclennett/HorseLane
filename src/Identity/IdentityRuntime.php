<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use HorseLane\Core\Config;
use HorseLane\Database\{Credentials,TestTarget};
use HorseLane\Organisations\OrganisationService;
use RuntimeException;

final readonly class IdentityRuntime
{
    public function __construct(public IdentityService $identity, public OrganisationService $organisations,public \HorseLane\Horses\HorseService $horses,public ?\HorseLane\Records\CoreRecords $records=null,public ?\HorseLane\Care\CareService $care=null,public ?\HorseLane\Booking\BookingService $bookings=null,public ?\HorseLane\Booking\GuestAccess $guests=null,public ?\HorseLane\Diary\DiaryService $diary=null) {}
    public static function load(Config $config): self
    {
        $path=realpath($config->identityConfig??'');$root=(string)realpath(dirname(__DIR__,2));
        if(!$config->identityEnabled||$path===false||str_starts_with(strtolower(str_replace('\\','/',$path)),strtolower(str_replace('\\','/',$root)).'/')){throw new RuntimeException('Private identity runtime unavailable.');}
        $values=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
        $credential=$values['database_config']??'';
        $credentials=$config->environment==='test'?TestTarget::load($credential):Credentials::fromFile($credential);
        if($credentials->host!=='127.0.0.1'||$credentials->port!==3307||($config->environment==='local'&&$credentials->environment!=='dev')){throw new RuntimeException('Local identity target rejected.');}
        $pdo=$credentials->connect($config->environment==='test'?'test':'runtime');
        $private=realpath($config->privateRoot);
        $keyFile=realpath($values['rate_key_file']??'');$delivery=realpath($values['delivery_directory']??'');
        foreach([$keyFile,$delivery] as $child){if($private===false||$child===false||!str_starts_with(strtolower(str_replace('\\','/',$child)).'/',strtolower(str_replace('\\','/',$private)).'/')){throw new RuntimeException('Identity private boundary rejected.');}}
        $key=file_get_contents($keyFile);if(!is_string($key)||strlen($key)!==32){throw new RuntimeException('Private identity key unavailable.');}
        $transport=new FileSyntheticDelivery($delivery,$config->environment);
        $identity=new IdentityService($pdo,$transport,$key);
        $limit=$values['organisation_creation_limit']??25;
        if(!is_int($limit)||$limit<0||$limit>10000){throw new RuntimeException('Invalid development organisation creation allowance.');}
        $organisations=new OrganisationService($pdo,$identity,$transport,null,in_array($config->environment,['local','test'],true)?$limit:null);
        $horses=new \HorseLane\Horses\HorseService($pdo,$identity,$organisations);
        $bookings=new \HorseLane\Booking\BookingService($pdo,$identity);
        return new self($identity,$organisations,$horses,new \HorseLane\Records\CoreRecords($pdo,$identity,$organisations,$horses),new \HorseLane\Care\CareService($pdo,$identity,$organisations),$bookings,new \HorseLane\Booking\GuestAccess($bookings,$transport,new Throttle($pdo,$key)),new \HorseLane\Diary\DiaryService($pdo,$identity,$organisations));
    }
}
