<?php
declare(strict_types=1);
namespace HorseLane\Records;

use PDO;
use HorseLane\Http\FormError;

/** Stable business codes, not permissions or arbitrary system lifecycle states.
 * Privileged administration activation remains owner-gated; there is no public writer.
 */
final readonly class BusinessLookups
{
    public const LISTS=['class_type'=>'Competition class types','discipline'=>'Equestrian disciplines'];
    public function __construct(private PDO $pdo){}
    public function choices(string $list,string|array|null $retained=null):array
    {
        if(!isset(self::LISTS[$list])){throw new \LogicException('Unsupported business lookup.');}
        $retained=is_array($retained)?array_values($retained):[$retained];if(count($retained)>40){throw new \LogicException('Too many retained lookup values.');}$marks=implode(',',array_fill(0,max(1,count($retained)),'?'));$q=$this->pdo->prepare('SELECT code,label,active FROM business_lookup_values WHERE list_key=? AND (active=1 OR code IN ('.$marks.')) ORDER BY sort_order,label,code');$q->execute([$list,...($retained?:[null])]);$out=[];foreach($q->fetchAll() as $r){$out[$r['code']]=$r['label'].(!$r['active']?' (retired — existing record)':'');}return $out;
    }
    public function requireValue(string $list,string $code,?string $retained=null,string $field=''):void
    {if(!array_key_exists($code,$this->choices($list,$retained))){throw new FormError($field?:$list,'Choose a current listed value, or retain this record’s existing value.');}}
}
