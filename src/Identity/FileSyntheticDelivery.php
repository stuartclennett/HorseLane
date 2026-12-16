<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use RuntimeException;

/** Private development mailbox; no SMTP/provider and no public code-list endpoint. */
final readonly class FileSyntheticDelivery implements SyntheticDelivery
{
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
        if(!str_ends_with($address->key,'.example')||!in_array($purpose,['registration','recovery','email-change','invitation','horse-sharing','horse-link','password-changed','email-change-notice','email-changed'],true)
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
