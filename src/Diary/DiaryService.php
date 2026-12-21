<?php
declare(strict_types=1);
namespace HorseLane\Diary;

use HorseLane\Care\{CareAccess,CareFields};
use HorseLane\Http\FormError;
use HorseLane\Identity\IdentityService;
use HorseLane\Organisations\OrganisationService;
use PDO;

/** Author-scoped diary: horse sharing never grants access to another author's journal. */
final readonly class DiaryService
{
    public const ACTIVITIES=['None','Groundwork','Schooling','Event or Show','Hacking'];
    public function __construct(private PDO $pdo,private IdentityService $identity,private OrganisationService $organisations){}
    private function rows(string $sql,array $args=[]):array{$q=$this->pdo->prepare($sql);$q->execute($args);return $q->fetchAll();}
    private function access():CareAccess{return new CareAccess($this->pdo,$this->organisations,CareFields::today());}
    private function context(array $actor):array{return ['surface'=>'my','actor'=>$actor,'org'=>null,'site'=>null];}
    public function horses(string $ref):array
    {return $this->identity->asActor($ref,'my',function($actor){$current=$this->access()->horses($this->context($actor),true);$out=[];foreach($current as $h){if(!(json_decode($h['profile_json']??'{}',true)['inactive']??false)){$out[(int)$h['id']]=['id'=>(int)$h['id'],'name'=>$h['name'],'registered_name'=>$h['registered_name']??'','sex'=>$h['sex']??'unknown','birth_year'=>$h['birth_year']??null,'can_write'=>true];}}foreach($this->rows('SELECT horse_id,horse_name FROM horse_diary_entries WHERE author_id=? AND removed_at IS NULL ORDER BY id',[$actor['account_id']]) as $r){$out[(int)$r['horse_id']]??=['id'=>(int)$r['horse_id'],'name'=>$r['horse_name'],'can_write'=>false];}return array_values($out);});}
    public function detail(string $ref,int $id):array
    {return $this->identity->asActor($ref,'my',fn($a)=>$this->entry((int)$a['account_id'],$id));}
    private function entry(int $author,int $id,bool $lock=false):array
    {return $this->rows('SELECT * FROM horse_diary_entries WHERE id=? AND author_id=? AND removed_at IS NULL'.($lock?' FOR UPDATE':''),[$id,$author])[0]??throw new \DomainException('Diary entry unavailable.');}
    public static function fields(array $input):array
    {
        $date=CareFields::date($input['date']??'','Date');$time=CareFields::text($input['time']??'','Time',5,true);$zone=CareFields::text($input['timezone']??'Europe/London','Time zone',64,true);
        try{$utc=CareFields::time($date,$time,$zone);}catch(\InvalidArgumentException $e){throw new FormError('time',$e->getMessage());}
        $body=CareFields::text($input['body']??'','Body',20000,true);if(strlen($body)>65000){throw new FormError('body','Diary entry is too long; split it into two entries.');}$activity=$input['activity']??'None';if(!is_string($activity)||!in_array($activity,self::ACTIVITIES,true)){throw new FormError('activity','Choose a listed activity.');}
        $scores=[];foreach(['condition','behaviour'] as $key){$score=$input[$key]??null;if((!is_string($score)&&!is_int($score))||!preg_match('/\A(?:[1-9]|10)\z/D',(string)$score)){throw new FormError($key,'Choose an integer rating from 1 to 10.');}if(($input[$key.'_chosen']??'')!=='1'){throw new FormError($key,'Please intentionally choose your '. $key.' rating.');}$scores[$key.'_score']=(int)$score;}
        return ['local_date'=>$date,'local_time'=>$time.':00','authored_at'=>$utc->format('Y-m-d H:i:s'),'timezone'=>$zone,'body'=>$body,'activity'=>$activity]+$scores;
    }
    public function save(string $ref,?int $id,array $input):int
    {
        $op=$input['operation']??'';if(!is_string($op)||!preg_match('/\A[a-f0-9]{32}\z/D',$op)){throw new FormError('operation','Reload this form and try again.');}
        return $this->identity->asActor($ref,'my',function($actor)use($id,$input,$op){
            $author=(int)$actor['account_id'];$old=$id?$this->entry($author,$id,true):null;
            $values=self::fields(array_replace($input,['timezone'=>$old['timezone']??'Europe/London']));
            if(!$id){$existing=$this->rows('SELECT id FROM horse_diary_entries WHERE author_id=? AND operation_key=? FOR UPDATE',[$author,$op]);if($existing){return (int)$existing[0]['id'];}
                $horse=filter_var($input['horse']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$horse){throw new FormError('horse','Choose an authorised horse.');}
                try{$h=$this->access()->horse($this->context($actor),$horse,true);}catch(\DomainException){throw new FormError('horse','Choose a horse you currently have authority to record for.');}
                if(json_decode($h['profile_json']??'{}',true)['inactive']??false){throw new FormError('horse','This horse is inactive; existing diary history remains available.');}
                $v=['author_id'=>$author,'horse_id'=>$horse,'identity_id'=>$h['identity_id'],'horse_name'=>$h['name'],'operation_key'=>$op]+$values;$names=array_keys($v);$q=$this->pdo->prepare('INSERT INTO horse_diary_entries ('.implode(',',$names).',created_at,updated_at) VALUES ('.implode(',',array_fill(0,count($v),'?')).',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))');$q->execute(array_values($v));$id=(int)$this->pdo->lastInsertId();$revision=1;$event='created';
            }else{if((string)($input['revision']??'')!==(string)$old['revision']){throw new FormError('revision','This entry changed. Reload before saving your corrections.');}if(isset($input['horse'])&&(string)$input['horse']!==(string)$old['horse_id']){throw new FormError('horse','An existing entry cannot be moved to another horse.');}$assign=implode(',',array_map(fn($k)=>$k.'=?',array_keys($values)));$this->pdo->prepare('UPDATE horse_diary_entries SET '.$assign.',revision=revision+1,updated_at=UTC_TIMESTAMP(6) WHERE id=? AND author_id=?')->execute([...array_values($values),$id,$author]);$revision=(int)$old['revision']+1;$event='updated';}
            $this->pdo->prepare('INSERT INTO horse_diary_audit(entry_id,author_id,event,revision,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))')->execute([$id,$author,$event,$revision]);return $id;
        });
    }
    public function remove(string $ref,int $id,int $revision):void
    {$this->identity->asActor($ref,'my',function($actor)use($id,$revision){$r=$this->entry((int)$actor['account_id'],$id,true);if((int)$r['revision']!==$revision){throw new FormError('revision','This entry changed. Reload before removing it.');}$this->pdo->prepare('UPDATE horse_diary_entries SET removed_at=UTC_TIMESTAMP(6),updated_at=UTC_TIMESTAMP(6),revision=revision+1 WHERE id=?')->execute([$id]);$this->pdo->prepare("INSERT INTO horse_diary_audit(entry_id,author_id,event,revision,created_at) VALUES (?,?,'removed',?,UTC_TIMESTAMP(6))")->execute([$id,$actor['account_id'],$revision+1]);});}
    public static function filters(array $input):array
    {
        $out=[];foreach(['from','to'] as $key){if(isset($input[$key])&&$input[$key]!==''){$out[$key]=CareFields::date($input[$key],ucfirst($key));}}if(isset($out['from'],$out['to'])&&$out['to']<$out['from']){throw new FormError('to','To date must be on or after From date.');}
        if(isset($input['horse'])&&$input['horse']!==''){$h=filter_var($input['horse'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$h){throw new FormError('horse','Choose a listed horse.');}$out['horse']=$h;}
        if(isset($input['activity'])&&$input['activity']!==''){if(!is_string($input['activity'])||!in_array($input['activity'],self::ACTIVITIES,true)){throw new FormError('activity','Choose a listed activity.');}$out['activity']=$input['activity'];}
        $out['order']=($input['order']??'')==='oldest'?'oldest':'newest';return $out;
    }
    /** Null page deliberately returns every scoped entry for graph/PDF, never the visible page only. */
    public function entries(string $ref,array $filter=[],?int $page=1):array
    {$f=self::filters($filter);return $this->identity->asActor($ref,'my',function($a)use($f,$page){$where='author_id=? AND removed_at IS NULL';$args=[$a['account_id']];foreach(['horse'=>'horse_id','activity'=>'activity','from'=>'local_date >=','to'=>'local_date <='] as $k=>$col){if(isset($f[$k])){$where.=' AND '.$col.(in_array($k,['from','to'],true)?' ?':'=?');$args[]=$f[$k];}}$sort=$f['order']==='oldest'?'ASC':'DESC';$total=(int)$this->rows('SELECT COUNT(*) AS n FROM horse_diary_entries WHERE '.$where,$args)[0]['n'];$limit=$page===null?'':' LIMIT 20 OFFSET '.((max(1,$page)-1)*20);$rows=$this->rows('SELECT * FROM horse_diary_entries WHERE '.$where.' ORDER BY authored_at '.$sort.',id '.$sort.$limit,$args);return ['rows'=>$rows,'total'=>$total,'page'=>$page??1];});}
}
