<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use RuntimeException;

/** Private development mailbox; no SMTP/provider and no public code-list endpoint. */
final readonly class FileSyntheticDelivery implements SyntheticDelivery
{
    public function sendReminder(#[\SensitiveParameter]string $email,array $payload,string $key):void
    {
        $address=new LoginEmail($email);if(!str_ends_with($address->key,'.example')||!preg_match('/\A[a-f0-9]{64}\z/D',$key)){throw new \HorseLane\Care\UndeliveredReminder('Synthetic recipient required.');}
        $safe=array_intersect_key($payload,array_flip(['title','category','date','time','surface','organisation','kind','id','status','reference','price_pence','terms','cancellation','expires_at','body','order_id','instructor_item_id']));
        $safe['url']='https://'.($safe['surface']==='app'?'app':'my').'.horselane.test/index.php/account/care?'.http_build_query(array_filter(['kind'=>$safe['kind'],'id'=>$safe['id'],'organisation'=>$safe['organisation'],'view'=>'detail']));
        if(($safe['kind']??'')==='booking'){$safe['url']='https://'.($safe['surface']==='book'?'book':($safe['surface']==='app'?'app':'my')).'.horselane.test/index.php/'.($safe['surface']==='book'?'hire':'account/bookings').'?'.http_build_query(['organisation'=>$safe['organisation'],'id'=>$safe['id'],'view'=>'detail']);}
        if(in_array($safe['kind']??'', ['entry','membership','club-message'],true)){$surface=$safe['surface'];$section=isset($safe['instructor_item_id'])?'teaching':($safe['kind']==='entry'?'order':($surface==='book'?'events':'personal'));if($safe['kind']==='club-message'){$safe['url']='https://my.horselane.test/index.php/account/care?section=notifications';}else{$safe['url']='https://'.($surface==='book'?'book':($surface==='app'?'app':'my')).'.horselane.test/index.php/'.($surface==='book'?'events':'account/events').'?'.http_build_query(array_filter(['organisation'=>$safe['organisation'],'section'=>$section,'view'=>in_array($section,['order','teaching'],true)?'detail':'list','id'=>$safe['instructor_item_id']??$safe['order_id']??null]));}}
        $bytes=json_encode(['purpose'=>($safe['kind']??'')==='booking'?'booking-notification':'care-reminder','recipient'=>$address->address,'payload'=>$safe],JSON_THROW_ON_ERROR);$path=$this->directory.'/reminder-'.$key.'.json';
        if(is_file($path)){if(hash_equals(hash('sha256',$bytes),hash_file('sha256',$path))){return;}throw new \RuntimeException('Synthetic delivery outcome needs review.');}
        $mask=umask(0077);try{$file=fopen($path,'xb');if($file===false){throw new \HorseLane\Care\UndeliveredReminder('Synthetic mailbox unavailable.');}try{if(fwrite($file,$bytes)!==strlen($bytes)||!fflush($file)){throw new \RuntimeException('Synthetic delivery outcome uncertain.');}}finally{fclose($file);}}finally{umask($mask);}
    }
    private string $directory;
    public function __construct(string $directory, string $environment)
    {
        $canonical=realpath($directory);$repo=(string)realpath(dirname(__DIR__,2));
        if(!in_array($environment,['local','test'],true)||$canonical===false||!is_dir($canonical)||!is_writable($canonical)
            ||str_starts_with(strtolower(str_replace('\\','/',$canonical)).'/',strtolower(str_replace('\\','/',$repo)).'/')){
            throw new RuntimeException('Private synthetic transport unavailable.');
        }
        $this->directory=$canonical;
    }
    public function send(string $purpose, #[\SensitiveParameter] string $email, #[\SensitiveParameter] string $code): void
    {
        $address=new LoginEmail($email);
        if(!str_ends_with($address->key,'.example')||!in_array($purpose,['registration','recovery','email-change','invitation','booking-guest','horse-sharing','horse-link','password-changed','email-change-notice','email-changed'],true)
            ||($code!==''&&!preg_match('/\A[0-9a-f]{64}\z/D',$code))){throw new RuntimeException('Only fictional .example delivery is enabled locally.');}
        $payload=json_encode(['purpose'=>$purpose,'recipient'=>$address->address,'code'=>$code,'created_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z')],JSON_THROW_ON_ERROR);
        $mask=umask(0077);
        try{
            $path=$this->directory.'/'.bin2hex(random_bytes(16)).'.json';$file=fopen($path,'xb');
            if($file===false){throw new RuntimeException('Synthetic delivery failed.');}
            try{if(fwrite($file,$payload)!==strlen($payload)||!fflush($file)){throw new RuntimeException('Synthetic delivery failed.');}}finally{fclose($file);}
        }finally{umask($mask);}
    }
}
