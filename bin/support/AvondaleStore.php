<?php
declare(strict_types=1);

/** CLI-only fixture maintenance. No runtime route includes this file. */
final class AvondaleStore
{
    public static function guard(\HorseLane\Database\Credentials $c):void
    {
        if(PHP_SAPI!=='cli'||$c->environment!=='dev'||$c->database!=='horselane_dev'||$c->username!=='hl_dev_app'||$c->host!=='127.0.0.1'||$c->port!==3307){throw new RuntimeException('Only the explicitly authorised local UAT target is permitted.');}
    }

    public static function snapshot(PDO $pdo):array
    {
        $out=[];
        foreach($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
            if(!preg_match('/\A[a-z0-9_]+\z/D',$table)){throw new RuntimeException('Unexpected table.');}
            $columns=$pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll();
            $primary=$pdo->query("SHOW INDEX FROM `$table` WHERE Key_name='PRIMARY'")->fetchAll();
            usort($primary,fn($a,$b)=>$a['Seq_in_index']<=>$b['Seq_in_index']);
            $keys=array_column($primary,'Column_name');
            if(!$keys){throw new RuntimeException('Primary key required: '.$table);}
            $out[$table]=['definition'=>$pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1],
                'columns'=>$columns,'keys'=>$keys,'rows'=>$pdo->query("SELECT * FROM `$table` ORDER BY `".implode('`,`',$keys).'`')->fetchAll()];
        }
        return $out;
    }

    public static function foreignKeys(PDO $pdo):array
    {
        return $pdo->query("SELECT TABLE_NAME AS child,REFERENCED_TABLE_NAME AS parent,GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS child_keys,GROUP_CONCAT(REFERENCED_COLUMN_NAME ORDER BY ORDINAL_POSITION) AS parent_keys FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL GROUP BY TABLE_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME")->fetchAll();
    }

    public static function rowKey(array $row,array $keys):string
    {return json_encode(array_map(fn($k)=>(string)$row[$k],$keys),JSON_THROW_ON_ERROR);}

    /** Explicit roots plus complete FK closure; protected owners stop the plan, never get swept up. */
    public static function plan(array $tables,array $foreign,array $accounts,array $people,array $organisations):array
    {
        $selected=[];
        foreach($tables as $table=>$data){foreach($data['rows'] as $row){
            $yes=($table==='accounts'&&in_array((int)$row['id'],$accounts,true))||($table==='persons'&&in_array((int)$row['id'],$people,true))||($table==='organisations'&&in_array((int)$row['id'],$organisations,true));
            foreach(['organisation_id'=>$organisations,'person_id'=>$people,'account_id'=>$accounts,'actor_id'=>$accounts,'author_id'=>$accounts,'created_by'=>$accounts,'amended_by'=>$accounts] as $column=>$ids){if(isset($row[$column])&&in_array((int)$row[$column],$ids,true)){$yes=true;}}
            if($table==='registration_requests'&&preg_match('/@m[23456]-uat\.example\z/D',$row['email_key'])){$yes=true;}
            if($yes){$selected[$table][self::rowKey($row,$data['keys'])]=true;}
        }}
        // Identity roots are parents of context records. Do not confuse linked contexts with extra horses.
        $identities=[];
        foreach(['personal_horses','organisation_horses'] as $t){foreach($tables[$t]['rows']??[] as $row){if(isset($selected[$t][self::rowKey($row,$tables[$t]['keys'])])){$identities[(int)$row['identity_id']]=true;}}}
        do{$changed=false;foreach($tables['horse_identities']['rows']??[] as $row){if(isset($identities[(int)$row['id']])&&$row['canonical_id']!==null&&!isset($identities[(int)$row['canonical_id']])){$identities[(int)$row['canonical_id']]=true;$changed=true;}}}while($changed);
        foreach($tables['horse_identities']['rows']??[] as $r){if(isset($identities[(int)$r['id']])){$selected['horse_identities'][self::rowKey($r,['id'])]=true;}}
        do{
            $changed=false;
            foreach($foreign as $fk){$parents=[];$pk=explode(',',$fk['parent_keys']);$ck=explode(',',$fk['child_keys']);
                foreach($tables[$fk['parent']]['rows'] as $r){if(isset($selected[$fk['parent']][self::rowKey($r,$tables[$fk['parent']]['keys'])])){$parents[self::rowKey($r,$pk)]=true;}}
                foreach($tables[$fk['child']]['rows'] as $r){if(in_array(null,array_map(fn($k)=>$r[$k],$ck),true)){continue;}$key=self::rowKey($r,$tables[$fk['child']]['keys']);if(isset($parents[self::rowKey($r,$ck)])&&!isset($selected[$fk['child']][$key])){$selected[$fk['child']][$key]=true;$changed=true;}}
            }
        }while($changed);
        foreach($tables as $table=>$data){foreach($data['rows'] as $row){if(!isset($selected[$table][self::rowKey($row,$data['keys'])])){continue;}
            foreach(['organisation_id'=>$organisations,'person_id'=>$people,'account_id'=>$accounts] as $column=>$ids){if(isset($row[$column])&&!in_array((int)$row[$column],$ids,true)){throw new RuntimeException('Plan reaches a protected owner: '.$table);}}
        }}
        return $selected;
    }

    public static function delete(PDO $pdo,array $tables,array $plan):void
    {
        foreach($plan as $table=>$keys){$columns=$tables[$table]['keys'];$q=$pdo->prepare("DELETE FROM `$table` WHERE ".implode(' AND ',array_map(fn($k)=>"`$k`=?",$columns)));foreach(array_keys($keys) as $key){$q->execute(json_decode($key,true,512,JSON_THROW_ON_ERROR));if($q->rowCount()!==1){throw new RuntimeException('Snapshot changed; reset refused.');}}}
    }

    public static function verifyForeignKeys(PDO $pdo,array $foreign):int
    {
        foreach($foreign as $fk){$ck=explode(',',$fk['child_keys']);$pk=explode(',',$fk['parent_keys']);$join=[];$nonnull=[];foreach($ck as $n=>$k){$join[]="c.`$k`=p.`{$pk[$n]}`";$nonnull[]="c.`$k` IS NOT NULL";}
            if((int)$pdo->query("SELECT COUNT(*) FROM `{$fk['child']}` c LEFT JOIN `{$fk['parent']}` p ON ".implode(' AND ',$join).' WHERE '.implode(' AND ',$nonnull)." AND p.`{$pk[0]}` IS NULL")->fetchColumn()!==0){throw new RuntimeException('Foreign key mismatch: '.$fk['child']);}
        }return count($foreign);
    }

    public static function preserve(PDO $pdo,array $tables,array $plan):int
    {
        $count=0;
        foreach($tables as $table=>$data){$q=$pdo->prepare("SELECT * FROM `$table` WHERE ".implode(' AND ',array_map(fn($k)=>"`$k`=?",$data['keys'])));foreach($data['rows'] as $row){if(isset($plan[$table][self::rowKey($row,$data['keys'])])){continue;}$q->execute(array_map(fn($k)=>$row[$k],$data['keys']));if($q->fetch()!==$row){throw new RuntimeException('Protected row changed: '.$table);}++$count;}}
        return $count;
    }

    public static function write(string $path,array $data):void
    {
        $body=json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);$tmp=$path.'.tmp';
        if(file_put_contents($tmp,$body,LOCK_EX)!==strlen($body)||!rename($tmp,$path)){throw new RuntimeException('Private journal write failed.');}
    }
}
