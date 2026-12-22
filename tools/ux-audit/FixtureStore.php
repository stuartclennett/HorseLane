<?php
declare(strict_types=1);
/** Owned test-row cache only. Never accepts a caller-selected database or row predicate. */
final class AuditFixtureStore
{
    public function __construct(private PDO $pdo,private string $directory,private string $namespace)
    {if($pdo->query('SELECT DATABASE()')->fetchColumn()!=='horselane_test'){throw new RuntimeException('Test schema only.');}}
    private function identifier(string $name):string{if(!preg_match('/\A[a-z_][a-z0-9_]*\z/D',$name)){throw new RuntimeException('Unexpected schema identifier.');}return '`'.$name.'`';}
    private function schema():array
    {
        $columns=[];$primary=[];
        foreach($this->pdo->query('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION') as $r){$columns[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}
        foreach($this->pdo->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND INDEX_NAME='PRIMARY' ORDER BY TABLE_NAME,SEQ_IN_INDEX") as $r){$primary[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}
        $foreign=$this->pdo->query('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME,CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION')->fetchAll();
        return compact('columns','primary','foreign');
    }
    private function rows(string $sql,array $parameters=[]):array{$q=$this->pdo->prepare($sql);$q->execute($parameters);return $q->fetchAll();}
    private function owned(array $schema):array
    {
        $accounts=$this->rows('SELECT * FROM accounts WHERE login_email_key LIKE ?',['audit-'.$this->namespace.'-%@ux-audit.example']);
        if(!$accounts){return [];}$accountIds=array_column($accounts,'id');$personIds=array_column($accounts,'person_id');$marks=implode(',',array_fill(0,count($accountIds),'?'));
        $organisations=$this->rows('SELECT * FROM organisations WHERE created_by IN ('.$marks.')',$accountIds);$orgIds=array_column($organisations,'id');
        $owned=[];$add=function(string $table,array $rows)use(&$owned,$schema):void{foreach($rows as $row){$keys=$schema['primary'][$table]??[];if(!$keys){throw new RuntimeException('Owned table lacks a primary key.');}$key=json_encode(array_intersect_key($row,array_flip($keys)),JSON_THROW_ON_ERROR);$owned[$table][$key]=$row;}};
        foreach($schema['columns'] as $table=>$columns){$where=[];$args=[];foreach($columns as $column){$values=in_array($column,['account_id','actor_id','created_by','amended_by','owner_account_id','recipient_account_id','rider_account_id','issuer_account_id','requester_account_id'],true)?$accountIds:($column==='person_id'?$personIds:($column==='organisation_id'?$orgIds:[]));if($table==='accounts'&&$column==='id')$values=$accountIds;if($table==='persons'&&$column==='id')$values=$personIds;if($table==='organisations'&&$column==='id')$values=$orgIds;if($values){$where[]=$this->identifier($column).' IN ('.implode(',',array_fill(0,count($values),'?')).')';array_push($args,...$values);}}
            if($table==='registration_requests'){$where[]='email_key LIKE ?';$args[]='audit-'.$this->namespace.'-%@ux-audit.example';}
            if($where)$add($table,$this->rows('SELECT * FROM '.$this->identifier($table).' WHERE '.implode(' OR ',$where),$args));
        }
        $identities=[];foreach(['personal_horses','organisation_horses'] as $table){foreach($owned[$table]??[] as $r){$identities[]=$r['identity_id'];}}
        if($identities)$add('horse_identities',$this->rows('SELECT * FROM horse_identities WHERE id IN ('.implode(',',array_fill(0,count($identities),'?')).')',$identities));
        // Follow dependent FKs only, never parents such as shared lookup catalogues.
        for($pass=0;$pass<20;$pass++){$before=array_sum(array_map('count',$owned));foreach($schema['foreign'] as $fk){$values=array_values(array_unique(array_column(array_values($owned[$fk['REFERENCED_TABLE_NAME']]??[]),$fk['REFERENCED_COLUMN_NAME'])));if(!$values)continue;foreach(array_chunk($values,200) as $chunk){$add($fk['TABLE_NAME'],$this->rows('SELECT * FROM '.$this->identifier($fk['TABLE_NAME']).' WHERE '.$this->identifier($fk['COLUMN_NAME']).' IN ('.implode(',',array_fill(0,count($chunk),'?')).')',$chunk));}}if(array_sum(array_map('count',$owned))===$before)return $owned;}
        throw new RuntimeException('Owned FK closure did not settle.');
    }
    public function park():array
    {
        $file=$this->directory.'/rows.private.json';$stateFile=$this->directory.'/rows-state.private.json';
        if(is_file($stateFile)&&json_decode(file_get_contents($stateFile),true)['parked'])return ['alreadyParked'=>true];
        $schema=$this->schema();$this->pdo->beginTransaction();
        try{
            $owned=$this->owned($schema);if(!$owned){$this->pdo->rollBack();return ['rows'=>0];}
            $snapshot=['schemaVersion'=>1,'namespace'=>$this->namespace,'schemaHash'=>hash('sha256',json_encode($schema['columns'],JSON_THROW_ON_ERROR)),'primary'=>$schema['primary'],'tables'=>array_map('array_values',$owned)];
            file_put_contents($file,json_encode($snapshot,JSON_THROW_ON_ERROR),LOCK_EX);
            file_put_contents($stateFile,json_encode(['parked'=>false,'phase'=>'parking','namespace'=>$this->namespace],JSON_THROW_ON_ERROR),LOCK_EX);
            // Session-local only, for cycles such as package/current-version. No DDL or privilege change.
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach($owned as $table=>$rows){$pk=$schema['primary'][$table];$sql='DELETE FROM '.$this->identifier($table).' WHERE '.implode(' AND ',array_map(fn($c)=>$this->identifier($c).'=?',$pk));$delete=$this->pdo->prepare($sql);foreach($rows as $row){$delete->execute(array_map(static fn($c)=>$row[$c],$pk));if($delete->rowCount()!==1){throw new RuntimeException('Owned row changed during parking.');}}}
            $this->pdo->commit();$this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');file_put_contents($stateFile,json_encode(['parked'=>true,'namespace'=>$this->namespace],JSON_THROW_ON_ERROR),LOCK_EX);
            return ['tables'=>count($owned),'rows'=>array_sum(array_map('count',$owned))];
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();$this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');throw $e;}
    }
    public function restore():array
    {
        $stateFile=$this->directory.'/rows-state.private.json';if(!is_file($stateFile))return ['alreadyActive'=>true];
        $state=json_decode(file_get_contents($stateFile),true,16,JSON_THROW_ON_ERROR);
        if(isset($state['phase'])){$q=$this->pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key LIKE ?');$q->execute(['audit-'.$this->namespace.'-%@ux-audit.example']);$count=(int)$q->fetchColumn();$cache=json_decode(file_get_contents($this->directory.'/rows.private.json'),true,128,JSON_THROW_ON_ERROR);if(!in_array($count,[0,count($cache['tables']['accounts']??[])],true)){throw new RuntimeException('Ambiguous interrupted audit cache state; preserve for recovery.');}$state['parked']=$count===0;}
        if(!$state['parked'])return ['alreadyActive'=>true];
        $snapshot=json_decode(file_get_contents($this->directory.'/rows.private.json'),true,128,JSON_THROW_ON_ERROR);$schema=$this->schema();
        if($snapshot['namespace']!==$this->namespace||$snapshot['schemaHash']!==hash('sha256',json_encode($schema['columns'],JSON_THROW_ON_ERROR))){throw new RuntimeException('Audit cache belongs to another namespace/schema. Preserve it and use a new private audit root.');}
        $this->pdo->beginTransaction();
        try{
            file_put_contents($stateFile,json_encode(['parked'=>true,'phase'=>'restoring','namespace'=>$this->namespace],JSON_THROW_ON_ERROR),LOCK_EX);
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $generated=[];foreach($this->pdo->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND IS_GENERATED='ALWAYS'") as $column){$generated[$column['TABLE_NAME']][]=$column['COLUMN_NAME'];}
            foreach($snapshot['tables'] as $table=>$rows){foreach($rows as $row){$row=array_diff_key($row,array_flip($generated[$table]??[]));$columns=array_keys($row);$sql='INSERT INTO '.$this->identifier($table).' ('.implode(',',array_map($this->identifier(...),$columns)).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';$this->pdo->prepare($sql)->execute(array_values($row));}}
            // Verify every restored dependent reference, including composite tenant keys.
            $constraints=[];foreach($schema['foreign'] as $fk){$constraints[$fk['TABLE_NAME'].'/'.$fk['CONSTRAINT_NAME']][]=$fk;}
            foreach($constraints as $group){$first=$group[0];$rows=$snapshot['tables'][$first['TABLE_NAME']]??[];if(!$rows)continue;$join=implode(' AND ',array_map(fn($f)=>'c.'.$this->identifier($f['COLUMN_NAME']).'=p.'.$this->identifier($f['REFERENCED_COLUMN_NAME']),$group));foreach($rows as $row){if(array_filter($group,static fn($f)=>$row[$f['COLUMN_NAME']]===null))continue;$where=implode(' AND ',array_map(fn($c)=>'c.'.$this->identifier($c).'=?',$snapshot['primary'][$first['TABLE_NAME']]));$q=$this->pdo->prepare('SELECT COUNT(*) FROM '.$this->identifier($first['TABLE_NAME']).' c LEFT JOIN '.$this->identifier($first['REFERENCED_TABLE_NAME']).' p ON '.$join.' WHERE '.$where.' AND p.'.$this->identifier($first['REFERENCED_COLUMN_NAME']).' IS NULL');$q->execute(array_map(static fn($c)=>$row[$c],$snapshot['primary'][$first['TABLE_NAME']]));if((int)$q->fetchColumn()!==0)throw new RuntimeException('Restored reference check failed.');}}
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');$this->pdo->commit();file_put_contents($stateFile,json_encode(['parked'=>false,'namespace'=>$this->namespace],JSON_THROW_ON_ERROR),LOCK_EX);return ['restoredTables'=>count($snapshot['tables'])];
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();$this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');throw $e;}
    }
}
