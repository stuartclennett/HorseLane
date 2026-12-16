<?php
declare(strict_types=1);
namespace HorseLane\Identity;

use PDO;

/** Bounded cleanup of new application-owned ephemeral synthetic artefacts only. */
final class Maintenance
{
    public static function sweep(PDO $pdo,string $deliveryDirectory,int $now): void
    {
        $day=gmdate('Y-m-d H:i:s',$now-86400);$month=gmdate('Y-m-d H:i:s',$now-30*86400);
        foreach(['authentication_rate_buckets','registration_requests','account_challenges'] as $table){$pdo->prepare('DELETE FROM '.$table.' WHERE expires_at<? LIMIT 100')->execute([$day]);}
        $pdo->prepare('DELETE FROM identity_audit_events WHERE created_at<? LIMIT 100')->execute([$month]);
        $pdo->prepare('DELETE FROM authentication_sessions WHERE created_at<? LIMIT 100')->execute([gmdate('Y-m-d H:i:s',$now-86400-43200)]);
        $files=0;$directory=realpath($deliveryDirectory);
        if($directory!==false){foreach(glob($directory.'/*.json')?:[] as $path){
            if($files>=100){break;}if(is_link($path)||!preg_match('/\A[0-9a-f]{32}\.json\z/D',basename($path))||filemtime($path)>=$now-86400){continue;}
            $canonical=realpath($path);if($canonical!==false&&dirname($canonical)===$directory){unlink($canonical);$files++;}
        }}
    }
}
