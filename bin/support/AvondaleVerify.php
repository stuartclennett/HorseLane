<?php
declare(strict_types=1);

final class AvondaleVerify
{
    public static function fingerprint(array $state,string $mediaRoot):string
    {
        $parts=array_intersect_key($state,array_flip(['ids','row_ids','tokens','people','media','source_hashes','reset_date']));
        foreach($state['media'] as $key=>$id){foreach(['primary','card'] as $size){$parts['rendition_hashes'][$key.'/'.$size]=hash_file('sha256',$mediaRoot.'/'.$id.'-'.$size.'.jpg');}}
        $sort=static function(array &$v)use(&$sort):void{ksort($v);foreach($v as &$x){if(is_array($x)){$sort($x);}}};$sort($parts);
        return hash('sha256',json_encode($parts,JSON_THROW_ON_ERROR));
    }
    public static function database(PDO $pdo,array $state,array $ids,string $mediaRoot):int
    {
        $checks=0;$ok=static function(bool $value,string $label)use(&$checks){if(!$value){throw new RuntimeException('Avondale verification: '.$label);}++$checks;};
        $ok(count(array_intersect_key($ids['persons'],AvondaleSource::CAST))===25,'25 named characters');$ok(count($ids['persons'])===49,'24 separate supporting people');$ok(count($ids['accounts'])===48&&!isset($ids['accounts']['c08']),'one identity per adult, no Madison account');
        foreach(['horse_identities'=>22,'personal_horses'=>21,'organisation_horses'=>22] as $table=>$expected){$ok(count($ids[$table])===$expected,$table.' context count');}
        $ok(count($ids['record_media'])===43,'one private photo per supported context');
        $ok(count(array_filter(array_keys($ids['organisation_access_assignments']),fn($k)=>str_starts_with($k,'club/')))===4,'exactly four club committee grants');
        $org=$ids['organisations']['club'];$q=$pdo->prepare("SELECT COUNT(DISTINCT contact_id) FROM club_memberships WHERE organisation_id=? AND status='active' AND starts_on<=? AND ends_on>=?");$q->execute([$org,$state['reset_date'],$state['reset_date']]);$ok((int)$q->fetchColumn()===40,'40 current members');
        $q=$pdo->prepare('SELECT COUNT(*) FROM club_memberships WHERE organisation_id=? AND contact_id=?');$q->execute([$org,$ids['contacts']['club/c06']]);$ok((int)$q->fetchColumn()===0,'Kelsey undecided');
        $q=$pdo->prepare('SELECT COUNT(*) FROM club_memberships WHERE organisation_id=? AND contact_id=?');$q->execute([$org,$ids['contacts']['club/c04']]);$ok((int)$q->fetchColumn()===0,'Ellie non-member');
        $q=$pdo->prepare('SELECT COUNT(*) FROM organisation_horses WHERE identity_id=?');$q->execute([$ids['horse_identities']['h04']]);$ok((int)$q->fetchColumn()===1,'one Chance yard context');
        $q=$pdo->prepare("SELECT COUNT(*) FROM horse_shares WHERE horse_id=? AND recipient_account_id=? AND kind='loan' AND state='accepted'");$q->execute([$ids['personal_horses']['h04'],$ids['accounts']['c09']]);$ok((int)$q->fetchColumn()===1,'Jade accepted loan');
        $q=$pdo->prepare('SELECT COUNT(*) FROM horse_primary_residencies WHERE identity_id IN ('.implode(',',array_fill(0,22,'?')).')');$q->execute(array_values($ids['horse_identities']));$ok((int)$q->fetchColumn()===22,'single primary residency per horse');
        $ok((int)$pdo->query('SELECT COUNT(*) FROM livery_packages p JOIN (SELECT package_id,COUNT(*) n FROM horse_residencies WHERE ends_at IS NULL GROUP BY package_id) r ON r.package_id=p.id WHERE r.n>p.capacity')->fetchColumn()===0,'package capacity');
        $ok((int)$pdo->query("SELECT COUNT(*) FROM hire_bookings a JOIN hire_bookings b ON b.facility_id=a.facility_id AND b.organisation_id=a.organisation_id AND b.id>a.id AND b.starts_at<a.ends_at AND b.ends_at>a.starts_at WHERE a.status='confirmed' AND b.status='confirmed'")->fetchColumn()===0,'no conflicting confirmed hire');
        $ok((int)$pdo->query("SELECT COUNT(*) FROM event_orders o LEFT JOIN (SELECT order_id,SUM(price_pence) total FROM event_entries WHERE status IN ('confirmed','pending') GROUP BY order_id) x ON x.order_id=o.id WHERE o.status='confirmed' AND o.total_pence<>COALESCE(x.total,0)")->fetchColumn()===0,'order totals reconcile');
        $ok((int)$pdo->query("SELECT COUNT(*) FROM event_items i JOIN (SELECT item_id,COUNT(*) n FROM event_entries WHERE status IN ('confirmed','pending') GROUP BY item_id) x ON x.item_id=i.id WHERE i.capacity IS NOT NULL AND x.n>i.capacity")->fetchColumn()===0,'entry capacities');
        $ok((int)$pdo->query('SELECT COUNT(*) FROM event_entries WHERE junior=1 AND (public_consent=1 OR result_published=1 OR start_published=1)')->fetchColumn()===0,'junior participant privacy');
        $ok((int)$pdo->query('SELECT COUNT(*) FROM (SELECT item_id,position FROM event_entries WHERE position IS NOT NULL GROUP BY item_id,position HAVING COUNT(*)>1) duplicates')->fetchColumn()===0,'unique running positions');
        $ok((int)$pdo->query("SELECT COUNT(*) FROM event_entries x JOIN event_items i ON i.id=x.item_id JOIN event_orders o ON o.id=x.order_id WHERE x.status='confirmed' AND i.eligibility='members' AND NOT EXISTS(SELECT 1 FROM club_memberships m WHERE m.organisation_id=x.organisation_id AND m.contact_id=COALESCE(x.represented_contact_id,o.contact_id) AND m.status='active' AND m.starts_on<=DATE(i.starts_at) AND m.ends_on>=DATE(i.starts_at))")->fetchColumn()===0,'actual rider membership at event date');
        $q=$pdo->prepare('SELECT COUNT(*) FROM event_entries x JOIN event_items i ON i.id=x.item_id WHERE x.rider_account_id IN (?,?) AND i.horse_required=1');$q->execute([$ids['accounts']['c12'],$ids['accounts']['c17']]);$ok((int)$q->fetchColumn()===0,'non-riding members have no mounted entry');
        foreach($ids['hire_bookings'] as $id){$q=$pdo->prepare('SELECT total_pence,snapshot_json FROM hire_bookings WHERE id=?');$q->execute([$id]);$row=$q->fetch();$snapshot=json_decode($row['snapshot_json'],true,32,JSON_THROW_ON_ERROR);$ok(isset($snapshot['facility']['name'],$snapshot['facility']['location_name'])&&array_sum(array_column($snapshot['slots'],'price_pence'))===(int)$row['total_pence'],'complete reconciled booking snapshot');}
        foreach($ids['organised_events'] as $id){$q=$pdo->prepare('SELECT * FROM organised_events WHERE id=?');$q->execute([$id]);$event=$q->fetch();if(!preg_match('/\AVenue booking ([0-9]+)\z/D',$event['hire_reference'],$m)){continue;}$q=$pdo->prepare('SELECT * FROM hire_bookings WHERE id=?');$q->execute([$m[1]]);$booking=$q->fetch();$ok($booking&&(int)$booking['total_pence']===(int)$event['hire_pence']&&$booking['starts_at']<=$event['starts_at']&&$booking['ends_at']>=$event['ends_at'],'single shared venue hire agreement');}
        foreach($state['media'] as $key=>$id){foreach(['primary','card'] as $r){$p=$mediaRoot.'/'.$id.'-'.$r.'.jpg';$image=is_file($p)?getimagesize($p):false;$ok($image!==false&&$image[2]===IMAGETYPE_JPEG,'valid private rendition');}}
        foreach($state['people'] as $key=>$a){if($key==='c08'){continue;}$q=$pdo->prepare('SELECT password_hash,person_id FROM accounts WHERE id=? AND status=\'active\'');$q->execute([$ids['accounts'][$key]]);$row=$q->fetch();$ok($row&&password_verify($a['password'],$row['password_hash'])&&(int)$row['person_id']===$ids['persons'][$key],'single valid fixture credential');}
        return $checks;
    }
}
