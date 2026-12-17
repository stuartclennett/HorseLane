<?php
declare(strict_types=1);
namespace HorseLane\Care;
use InvalidArgumentException;

/** Original files, not primary-photo renditions. Bounded validation is not malware certification. */
final readonly class PrivateDocuments
{
    public const MAX_BYTES=2*1024*1024; // Verified Apache upload_max_filesize; no system INI changes.
    public function __construct(private string $directory){}
    public function upload(array $file):array
    {if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])){throw new InvalidArgumentException('Choose a PDF, JPEG, PNG or WebP attachment, up to 2 MiB.');}return $this->store($file['tmp_name']);}
    public function store(string $path):array
    {
        if(!is_file($path)||filesize($path)>self::MAX_BYTES||filesize($path)<8){throw new InvalidArgumentException('Attachments must be non-empty and at most 2 MiB.');}$bytes=file_get_contents($path);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if($mime==='application/pdf'){
            if(!preg_match('/\A%PDF-1\.[0-7][\r\n]/',$bytes)||!preg_match('/startxref\s+(\d+)\s+%%EOF\s*\z/sD',$bytes,$xref)||!preg_match('/\/Type\s*\/Catalog\b/',$bytes)||!preg_match('/\bendobj\b/',$bytes)){throw new InvalidArgumentException('Use a complete, unencrypted PDF 1.x document.');}
            $offset=(int)$xref[1];if($offset<0||$offset>=strlen($bytes)||!str_starts_with(substr($bytes,$offset),'xref')){throw new InvalidArgumentException('This PDF structure is unsupported; use an ordinary non-encrypted PDF export.');}
            $names=preg_replace_callback('/#([0-9a-f]{2})/i',static fn($m)=>chr(hexdec($m[1])),$bytes);
            if(preg_match('~/\s*(?:Encrypt|JavaScript|JS|OpenAction|AA|Launch|EmbeddedFile|Filespec|RichMedia|XFA|AcroForm|ObjStm|URI|GoToR|SubmitForm|ImportData)\b|<\?(?:php|=)|<script\b~i',$names)){throw new InvalidArgumentException('Encrypted, active, embedded-file or object-stream PDFs are not accepted. Export a plain PDF or supported image.');}
        }elseif(in_array($mime,['image/jpeg','image/png','image/webp'],true)){
            $info=@getimagesizefromstring($bytes);if(!$info||$info['mime']!==$mime||$info[0]*$info[1]>24000000){throw new InvalidArgumentException('Use a supported raster image of at most 24 megapixels.');}
            $memory=ini_get('memory_limit');if($memory!=='-1'){$limit=(int)$memory*match(strtolower(substr($memory,-1))){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1};if($info[0]*$info[1]*8+48*1024*1024+memory_get_usage(true)>$limit){throw new InvalidArgumentException('Image exceeds available decoding memory; use a smaller original.');}}$decoded=@imagecreatefromstring($bytes);if($decoded===false){throw new InvalidArgumentException('Image could not be decoded.');}unset($decoded);$complete=match($mime){'image/jpeg'=>str_ends_with($bytes,"\xff\xd9"),'image/png'=>str_ends_with($bytes,"\x00\x00\x00\x00IEND\xae\x42\x60\x82"),default=>strlen($bytes)>=12&&(unpack('V',substr($bytes,4,4))[1]+8)===strlen($bytes)};
            if(!$complete||preg_match('/<\?(?:php|=)|<script\b|<svg\b/i',$bytes)){throw new InvalidArgumentException('Incomplete or mixed executable image content is not accepted.');}
        }else{throw new InvalidArgumentException('Supported attachments: plain PDF, JPEG, PNG and WebP.');}
        if(!is_dir($this->directory)&&!mkdir($this->directory,0700,true)&&!is_dir($this->directory)){throw new \RuntimeException('Private document storage unavailable.');}
        $id=bin2hex(random_bytes(16));$mask=umask(0077);try{$file=fopen($this->path($id),'xb');if($file===false){throw new \RuntimeException('Private document storage unavailable.');}try{if(fwrite($file,$bytes)!==strlen($bytes)||!fflush($file)){throw new \RuntimeException('Unable to store document.');}}catch(\Throwable $e){fclose($file);$this->discard($id);throw $e;}fclose($file);}finally{umask($mask);}
        return ['storage_id'=>$id,'mime'=>$mime,'byte_size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes)];
    }
    public function path(string $id):string{if(!preg_match('/\A[a-f0-9]{32}\z/D',$id)){throw new InvalidArgumentException('Document unavailable.');}return $this->directory.'/'.$id.'.bin';}
    public function discard(string $id):void{$p=$this->path($id);if(is_file($p)){unlink($p);}}
}
