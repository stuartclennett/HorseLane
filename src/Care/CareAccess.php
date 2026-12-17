<?php
declare(strict_types=1);
namespace HorseLane\Care;
use DomainException;
use PDO;
use HorseLane\Organisations\OrganisationService;

/** Used inside the existing authenticated actor transaction, also by the scoped worker. */
final readonly class CareAccess
{
    public function __construct(private PDO $pdo,private OrganisationService $organisations,private string $today){}
    public function rows(string $sql,array $args=[]):array{$q=$this->pdo->prepare($sql);$q->execute($args);return $q->fetchAll();}
    public function root(int $id):int
    {for($i=0;$i<32;$i++){$r=$this->rows('SELECT canonical_id FROM horse_identities WHERE id=?',[$id])[0]??throw new DomainException('Horse unavailable.');if($r['canonical_id']===null){return $id;}$id=(int)$r['canonical_id'];}throw new DomainException('Horse identity requires review.');}
    public function capability(array $c,string $cap,?int $site):void
    {$this->organisations->assertInTransaction($c['org'],(int)$c['actor']['account_id'],$cap,$site??0);}
    public function horse(array $c,int $id,bool $write=false):array
    {
        if($c['surface']==='my'){
            $h=$this->rows('SELECT * FROM personal_horses WHERE id=?',[$id])[0]??throw new DomainException('Horse unavailable.');
            $own=(int)$h['person_id']===(int)$c['actor']['person_id'];
            if(!$own&&!$this->rows("SELECT id FROM horse_shares WHERE horse_id=? AND recipient_account_id=? AND state='accepted' AND starts_on<=? AND (ends_on IS NULL OR ends_on>=?) AND can_read_care=1 AND (?=0 OR can_record_care=1)",[$id,$c['actor']['account_id'],$this->today,$this->today,(int)$write])){throw new DomainException('Care access unavailable.');}
            $h['own']=$own;
        }else{
            $h=$this->rows('SELECT * FROM organisation_horses WHERE organisation_id=? AND id=?',[$c['org'],$id])[0]??throw new DomainException('Horse unavailable.');
            if($c['site']!==null&&(int)$h['location_id']!==$c['site']){throw new DomainException('Horse unavailable at this location.');}
            $this->capability($c,$write?'horse.manage':'horse.read',(int)$h['location_id']);$h['own']=true;
        }
        $h['root']=$this->root((int)$h['identity_id']);$h['surface']=$c['surface'];return $h;
    }
    public function horses(array $c,bool $write=false):array
    {
        $rows=$c['surface']==='my'?$this->rows('SELECT DISTINCT h.id,h.name FROM personal_horses h LEFT JOIN horse_shares s ON s.horse_id=h.id AND s.recipient_account_id=? WHERE h.person_id=? OR s.can_read_care=1 ORDER BY h.name,h.id',[$c['actor']['account_id'],$c['actor']['person_id']]):$this->rows('SELECT id FROM organisation_horses WHERE organisation_id=? ORDER BY name,id',[$c['org']]);$out=[];
        foreach($rows as $r){try{$out[]=$this->horse($c,(int)$r['id'],$write);}catch(DomainException){}}
        return $out;
    }
    public function origin(array $c,array $r,bool $write=false):bool
    {
        if($c['surface']==='my'){return $r['organisation_id']===null&&(int)$r['person_id']===(int)$c['actor']['person_id'];}
        if((int)$r['organisation_id']!==$c['org']||($c['site']!==null&&(int)$r['location_id']!==$c['site'])){return false;}
        try{$this->capability($c,$r['location_id']===null?'organisation.manage':($write?'horse.manage':'horse.read'),$r['location_id']===null?null:(int)$r['location_id']);return true;}catch(DomainException){return false;}
    }
    public function currentYard(array $horse,int $org):array
    {
        return $this->rows("SELECT h.id,h.location_id,r.starts_at FROM horse_links k JOIN organisation_horses h ON h.id=k.organisation_horse_id AND h.organisation_id=k.organisation_id JOIN horse_residencies r ON r.horse_id=h.id AND r.organisation_id=h.organisation_id AND r.ends_at IS NULL WHERE k.personal_horse_id=? AND k.organisation_id=? AND k.state='confirmed'",[$horse['id'],$org]);
    }
    public function visible(array $c,array $r,string $kind,?array $horse=null,bool $live=false):bool
    {
        if($this->origin($c,$r)){return true;}
        if(($r['visibility']??'private')!=='operational'){return false;}
        if($horse===null){if(!$live&&$c['surface']==='app'&&in_array($kind,['record','case','document'],true)){foreach($this->rows('SELECT location_id FROM care_access WHERE kind=? AND record_id=? AND organisation_id=?',[$kind,$r['id'],$c['org']]) as $grant){try{$this->capability($c,'horse.read',(int)$grant['location_id']);if($c['site']===null||$c['site']===(int)$grant['location_id']){return true;}}catch(DomainException){}}}foreach($this->horses($c) as $h){if($this->visible($c,$r,$kind,$h,$live)){return true;}}return false;}
        if($this->root((int)$r['identity_id'])!==$horse['root']){return false;}
        if($c['surface']==='my'){
            if($r['organisation_id']===null){return (int)$r['personal_horse_id']===(int)$horse['id'];}
            $links=$this->rows("SELECT id FROM horse_links WHERE personal_horse_id=? AND organisation_id=? AND organisation_horse_id=? AND state='confirmed'",[$horse['id'],$r['organisation_id'],$r['organisation_horse_id']]);
            if($links&&(!$live||$this->currentYard($horse,(int)$r['organisation_id'])!==[])){
                if(!$live&&$horse['own']&&in_array($kind,['record','case','document'],true)){$this->pdo->prepare('INSERT IGNORE INTO care_person_access VALUES (?,?,?,?)')->execute([$kind,$r['id'],$c['actor']['person_id'],$horse['id']]);}return true;
            }
            return !$live&&$horse['own']&&(bool)$this->rows('SELECT record_id FROM care_person_access WHERE kind=? AND record_id=? AND person_id=? AND personal_horse_id=?',[$kind,$r['id'],$c['actor']['person_id'],$horse['id']]);
        }
        if($r['organisation_id']!==null){if((int)$r['organisation_id']===$c['org']&&($kind!=='appointment'||(int)$r['organisation_horse_id']===(int)$horse['id'])){return true;}return false;} // No automatic cross-tenant history.
        $personal=$this->rows('SELECT * FROM personal_horses WHERE id=?',[$r['personal_horse_id']])[0]??null;if(!$personal){return false;}
        foreach($this->currentYard($personal,$c['org']) as $yard){if((int)$yard['id']===(int)$horse['id']){if(!$live&&in_array($kind,['record','case','document'],true)){$this->pdo->prepare('INSERT IGNORE INTO care_access VALUES (?,?,?,?)')->execute([$kind,$r['id'],$c['org'],$yard['location_id']]);}return true;}}
        if($live){return false;}
        foreach($this->rows('SELECT location_id FROM care_access WHERE kind=? AND record_id=? AND organisation_id=?',[$kind,$r['id'],$c['org']]) as $grant){try{$this->capability($c,'horse.read',(int)$grant['location_id']);if($c['site']===null||$c['site']===(int)$grant['location_id']){return true;}}catch(DomainException){}}
        return false;
    }
    public function project(array $c,array $r):array
    {
        $private=(int)$r['created_by']===(int)$c['actor']['account_id'];
        if($c['surface']==='app'&&(int)$r['organisation_id']===$c['org']){try{$this->capability($c,'organisation.manage',null);$private=true;}catch(DomainException){}}
        if(!$private){unset($r['private_notes'],$r['cost_pence'],$r['responsible_json']);}
        $r['read_only']=!$this->origin($c,$r,true);return $r;
    }
}
