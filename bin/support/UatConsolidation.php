<?php
declare(strict_types=1);

/** Offline, owner-authorised fixture maintenance only. Never included by application routes. */
final class UatConsolidation
{
    public static function apply(PDO $pdo,array $accounts,array $people,array $emails):array
    {
        if(PHP_SAPI!=='cli'||$pdo->inTransaction()||!in_array($pdo->query('SELECT DATABASE()')->fetchColumn(),['horselane_dev','horselane_test'],true)||(int)$pdo->query('SELECT @@SESSION.foreign_key_checks')->fetchColumn()!==1){throw new RuntimeException('Isolated maintenance boundary required.');}
        foreach([$accounts,$people] as $map){foreach($map as $from=>$to){if(!is_int($from)||!is_int($to)||$from<1||$to<1||$from===$to||isset($map[$to])){throw new RuntimeException('Explicit non-chained identity map required.');}}}
        $refs=$pdo->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND (COLUMN_NAME REGEXP '(^|_)(person|account|actor|author)_id$' OR COLUMN_NAME IN ('created_by','confirmed_by','consented_by','granted_by','amended_by')) ORDER BY TABLE_NAME,COLUMN_NAME")->fetchAll();
        $foreign=$pdo->query("SELECT TABLE_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME,GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS child_columns,GROUP_CONCAT(REFERENCED_COLUMN_NAME ORDER BY ORDINAL_POSITION) AS parent_columns FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL GROUP BY TABLE_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME")->fetchAll();
        $counts=[];$pdo->beginTransaction();
        try{
            $all=array_values(array_unique([...array_keys($accounts),...array_values($accounts)]));$marks=implode(',',array_fill(0,count($all),'?'));if(!$all){throw new RuntimeException('Empty consolidation.');}$q=$pdo->prepare("SELECT id,person_id FROM accounts WHERE id IN ($marks) ORDER BY id FOR UPDATE");$q->execute($all);$locked=array_column($q->fetchAll(),null,'id');if(count($locked)!==count($all)){throw new RuntimeException('Missing explicit fixture identity.');}foreach($accounts as $from=>$to){if(($people[(int)$locked[$from]['person_id']]??null)!==(int)$locked[$to]['person_id']){throw new RuntimeException('Account/person mapping disagreement.');}}
            // MariaDB composite ownership keys cannot be deferred. Only this maintenance connection
            // temporarily suspends FK checking; no schema/global/runtime configuration is changed.
            // All foreign keys are explicitly checked before commit; failures roll back every row.
            $pdo->exec('SET SESSION foreign_key_checks=0');
            foreach($refs as $ref){$table=$ref['TABLE_NAME'];$col=$ref['COLUMN_NAME'];if(in_array($table,['accounts','authentication_sessions','account_challenges','identity_audit_events','care_notification_preferences'],true)){continue;}$map=str_ends_with($col,'person_id')?$people:$accounts;$n=self::replace($pdo,$table,$col,$map);if($n){$counts[$table.'.'.$col]=$n;}}
            // Preferences are singular: a prior opt-out wins; retain original rows for recovery/history.
            foreach(array_unique(array_values($accounts)) as $to){$ids=[$to,...array_keys(array_filter($accounts,fn($v)=>$v===$to))];$q=$pdo->prepare('SELECT MIN(email_enabled) FROM care_notification_preferences WHERE account_id IN ('.implode(',',array_fill(0,count($ids),'?')).')');$q->execute($ids);$enabled=$q->fetchColumn();if($enabled!==null&&$enabled!==false){$pdo->prepare('INSERT INTO care_notification_preferences(account_id,email_enabled) VALUES (?,?) ON DUPLICATE KEY UPDATE email_enabled=VALUES(email_enabled)')->execute([$to,$enabled]);}}
            foreach(['invitations','horse_links','horse_shares'] as $table){self::replace($pdo,$table,'recipient_email_key',$emails);}
            // Historical care versions must remain readable by the consolidated author. Names/text
            // and prices stay historical; only explicit typed identity-reference fields change.
            foreach($pdo->query('SELECT kind,record_id,revision,snapshot_json FROM care_revisions')->fetchAll() as $r){$before=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);$after=self::jsonRefs($before,$accounts,$people);if($before!==$after){$pdo->prepare('UPDATE care_revisions SET snapshot_json=? WHERE kind=? AND record_id=? AND revision=?')->execute([json_encode($after,JSON_THROW_ON_ERROR),$r['kind'],$r['record_id'],$r['revision']]);}}
            foreach($people as $from=>$to){$pdo->prepare('UPDATE provider_categories SET scope_key=? WHERE person_id=? AND scope_key=?')->execute(['person:'.$to,$to,'person:'.$from]);}
            // Invalidate old challenges instead of transferring a password/reset capability.
            $pdo->prepare("UPDATE authentication_sessions SET revoked_at=COALESCE(revoked_at,UTC_TIMESTAMP(6)) WHERE account_id IN ($marks)")->execute($all);
            $pdo->prepare("UPDATE account_challenges SET expires_at=LEAST(expires_at,UTC_TIMESTAMP(6)) WHERE account_id IN ($marks)")->execute($all);
            foreach($accounts as $from=>$to){$pdo->prepare("UPDATE accounts SET status='closed',auth_version=auth_version+1 WHERE id=?")->execute([$from]);}
            foreach(array_unique(array_values($accounts)) as $to){$pdo->prepare('UPDATE accounts SET auth_version=auth_version+1 WHERE id=?')->execute([$to]);}
            $self=$pdo->query('SELECT COUNT(*) FROM horse_shares s JOIN personal_horses h ON h.id=s.horse_id JOIN accounts a ON a.id=s.recipient_account_id WHERE a.person_id=h.person_id')->fetchColumn();if((int)$self!==0){throw new RuntimeException('Consolidation would create self-sharing.');}
            foreach($foreign as $fk){$child=explode(',',$fk['child_columns']);$parent=explode(',',$fk['parent_columns']);$joins=[];$notNull=[];foreach($child as $n=>$key){$joins[]='c.`'.$key.'`=p.`'.$parent[$n].'`';$notNull[]='c.`'.$key.'` IS NOT NULL';}$sql='SELECT COUNT(*) FROM `'.$fk['TABLE_NAME'].'` c LEFT JOIN `'.$fk['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$joins).' WHERE '.implode(' AND ',$notNull).' AND p.`'.$parent[0].'` IS NULL';if((int)$pdo->query($sql)->fetchColumn()!==0){throw new RuntimeException('Foreign-key verification failed: '.$fk['TABLE_NAME']);}}
            $pdo->exec('SET SESSION foreign_key_checks=1');$pdo->commit();return ['changed_reference_groups'=>$counts,'foreign_keys_verified'=>count($foreign),'retired_accounts'=>count($accounts),'foreign_key_checks_restored'=>true];
        }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}throw $e;}
        finally{$pdo->exec('SET SESSION foreign_key_checks=1');}
    }
    private static function replace(PDO $pdo,string $table,string $col,array $map):int
    {if(!$map){return 0;}$parts=[];$args=[];foreach($map as $from=>$to){$parts[]='WHEN ? THEN ?';$args[]=$from;$args[]=$to;}$q=$pdo->prepare('UPDATE `'.$table.'` SET `'.$col.'`=CASE `'.$col.'` '.implode(' ',$parts).' ELSE `'.$col.'` END WHERE `'.$col.'` IN ('.implode(',',array_fill(0,count($map),'?')).')');$q->execute([...$args,...array_keys($map)]);return $q->rowCount();}
    private static function jsonRefs(mixed $v,array $accounts,array $people,string $key=''):mixed
    {if(is_array($v)){foreach($v as $k=>$x){$v[$k]=self::jsonRefs($x,$accounts,$people,(string)$k);}return $v;}if(is_int($v)||(is_string($v)&&ctype_digit($v))){$map=str_ends_with($key,'person_id')?$people:((preg_match('/(^|_)(account|actor|author)_id$/',$key)||in_array($key,['created_by','amended_by','granted_by','confirmed_by','consented_by'],true))?$accounts:[]);return $map[(int)$v]??$v;}return $v;}
}
