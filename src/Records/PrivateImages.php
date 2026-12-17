<?php
declare(strict_types=1);
namespace HorseLane\Records;

final readonly class PrivateImages
{
    public function __construct(private string $directory){}
    public function process(array $upload):string
    {
        if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($upload['tmp_name']??null)||!is_uploaded_file($upload['tmp_name'])){throw new \InvalidArgumentException('Choose a JPEG, PNG or WebP photograph.');}
        return $this->decode($upload['tmp_name']);
    }
    /** Also used by isolated image-decoding tests; HTTP entry insists on a genuine PHP upload. */
    public function decode(string $path):string
    {
        if(!extension_loaded('gd')){throw new \RuntimeException('Image processing unavailable.');}
        if(!is_file($path)||filesize($path)>8*1024*1024){throw new \InvalidArgumentException('Photographs must be at most 8 MiB.');}
        $bytes=file_get_contents($path);$info=@getimagesizefromstring($bytes);
        if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]<1||$info[1]<1||$info[0]*$info[1]>24000000){throw new \InvalidArgumentException('Use a supported photograph of at most 24 megapixels.');}
        $complete=match($info[2]){IMAGETYPE_JPEG=>str_starts_with($bytes,"\xff\xd8")&&str_ends_with($bytes,"\xff\xd9"),IMAGETYPE_PNG=>str_ends_with($bytes,"\x00\x00\x00\x00IEND\xae\x42\x60\x82"),IMAGETYPE_WEBP=>strlen($bytes)>=12&&(unpack('V',substr($bytes,4,4))[1]+8)===strlen($bytes),default=>false};
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);if(!$complete||$mime!==$info['mime']){throw new \InvalidArgumentException('Incomplete or mixed-format photograph.');}
        $limit=ini_get('memory_limit');if($limit!=='-1'){$unit=strtolower(substr($limit,-1));$available=(int)$limit*match($unit){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1};if($info[0]*$info[1]*8+48*1024*1024+memory_get_usage(true)>$available){throw new \InvalidArgumentException('This photograph is too large for available image-processing memory. Resize it and try again.');}}
        // Reject appended script/HTML and mixed-format payloads, then write only freshly decoded pixels.
        if(preg_match('/<\?(?:php|=)|<script\b|<svg\b/i',$bytes)){throw new \InvalidArgumentException('Mixed or executable image content is not accepted.');}
        $source=@imagecreatefromstring($bytes);if(!$source){throw new \InvalidArgumentException('The photograph could not be decoded.');}
        try{
            if($info[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){$exif=@exif_read_data($path);$orientation=(int)($exif['Orientation']??1);if(in_array($orientation,[2,4,5,7],true)){imageflip($source,in_array($orientation,[2,5,7],true)?IMG_FLIP_HORIZONTAL:IMG_FLIP_VERTICAL);} $angle=match($orientation){3=>180,5,6=>-90,7,8=>90,default=>0};if($angle!==0){$rotated=imagerotate($source,$angle,0);if($rotated===false){throw new \InvalidArgumentException('Unable to orient photograph.');}unset($source);$source=$rotated;}}
            if(!is_dir($this->directory)&&!mkdir($this->directory,0700,true)&&!is_dir($this->directory)){throw new \RuntimeException('Private image storage unavailable.');}
            $id=bin2hex(random_bytes(16));
            try{foreach(['primary'=>2048,'card'=>480] as $rendition=>$bound){$width=imagesx($source);$height=imagesy($source);$scale=min(1,$bound/max($width,$height));$image=imagecreatetruecolor(max(1,(int)round($width*$scale)),max(1,(int)round($height*$scale)));$white=imagecolorallocate($image,255,255,255);imagefill($image,0,0,$white);imagecopyresampled($image,$source,0,0,0,0,imagesx($image),imagesy($image),$width,$height);try{if(!imagejpeg($image,$this->path($id,$rendition),88)){throw new \RuntimeException('Unable to store photograph.');}}finally{unset($image);}}}catch(\Throwable $e){$this->discard($id);throw $e;}
            return $id;
        }finally{unset($source);}
    }
    public function path(string $id,string $rendition='primary'):string
    {if(!preg_match('/\A[0-9a-f]{32}\z/D',$id)||!in_array($rendition,['primary','card'],true)){throw new \InvalidArgumentException('Image unavailable.');}return $this->directory.'/'.$id.'-'.$rendition.'.jpg';}
    /** Only call for this operation's newly created, unreferenced files, never replaced user media. */
    public function discard(string $newId):void{foreach(['primary','card'] as $size){$path=$this->path($newId,$size);if(is_file($path)){unlink($path);}}}
}
