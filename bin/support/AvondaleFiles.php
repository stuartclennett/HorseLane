<?php
declare(strict_types=1);

final class AvondaleFiles
{
    public static function candidates(string $root,array $tables,array $plan):array
    {
        $out=[];
        foreach($tables['record_media']['rows']??[] as $r){if(!isset($plan['record_media'][AvondaleStore::rowKey($r,$tables['record_media']['keys'])])){continue;}$id=$r['id'];if(!preg_match('/\A[a-f0-9]{32}\z/D',$id)){throw new RuntimeException('Invalid media identifier.');}foreach(['','media/local/'] as $prefix){foreach(['primary','card'] as $size){$path=$prefix.$id.'-'.$size.'.jpg';if(is_file($root.'/'.$path)){$out[$path]=['sha256'=>hash_file('sha256',$root.'/'.$path),'kind'=>'media','id'=>$id];}}}}
        foreach($tables['care_documents']['rows']??[] as $r){if(!isset($plan['care_documents'][AvondaleStore::rowKey($r,$tables['care_documents']['keys'])])){continue;}$id=$r['storage_id'];$path='care-documents/local/'.$id.'.bin';if(is_file($root.'/'.$path)){$out[$path]=['sha256'=>hash_file('sha256',$root.'/'.$path),'kind'=>'document','id'=>$id];}}
        return $out;
    }
    private static function path(string $root,string $relative):string
    {
        if(!preg_match('~\A(?:(?:media/local/)?[a-f0-9]{32}-(?:primary|card)\.jpg|care-documents/local/[a-f0-9]{32}\.bin|delivery/[a-zA-Z0-9-]+\.json)\z~D',$relative)){throw new RuntimeException('Cleanup path rejected.');}
        $path=$root.'/'.$relative;$real=realpath($path);$base=realpath($root);
        if($real!==false&&($base===false||!str_starts_with(strtolower(str_replace('\\','/',$real)),strtolower(str_replace('\\','/',$base)).'/'))){throw new RuntimeException('Cleanup escaped private root.');}return $path;
    }
    public static function backup(string $root,string $backup,array $files):void
    {
        foreach($files as $relative=>$r){$path=self::path($root,$relative);if(!is_file($path)){continue;}if(!hash_equals($r['sha256'],hash_file('sha256',$path))){throw new RuntimeException('Cleanup candidate changed.');}$dest=$backup.'/obsolete/'.$relative;if(!is_dir(dirname($dest))){mkdir(dirname($dest),0700,true);}if(!copy($path,$dest)||!hash_equals($r['sha256'],hash_file('sha256',$dest))){throw new RuntimeException('Obsolete file backup failed.');}}
    }
    public static function clean(PDO $pdo,string $root,array $files):int
    {
        $count=0;
        foreach($files as $relative=>$r){$path=self::path($root,$relative);if(!is_file($path)){continue;}
            if(!hash_equals($r['sha256'],hash_file('sha256',$path))){throw new RuntimeException('Cleanup candidate changed; retained.');}
            if($r['kind']==='media'){$q=$pdo->prepare('SELECT COUNT(*) FROM record_media WHERE id=?');$q->execute([$r['id']]);if((int)$q->fetchColumn()!==0){continue;}}
            elseif($r['kind']==='document'){$q=$pdo->prepare('SELECT COUNT(*) FROM care_documents WHERE storage_id=?');$q->execute([$r['id']]);if((int)$q->fetchColumn()!==0){continue;}}
            elseif($r['kind']==='delivery'){$data=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);if(!preg_match('/@m[23456]-uat\.example\z/D',$data['recipient']??'')){throw new RuntimeException('Uncertain recipient retained.');}}
            else{throw new RuntimeException('Unknown cleanup kind.');}
            if(!unlink($path)){throw new RuntimeException('Obsolete file cleanup failed.');}++$count;
        }return $count;
    }
}
