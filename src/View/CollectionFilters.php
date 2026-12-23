<?php
declare(strict_types=1);
namespace HorseLane\View;

use HorseLane\Http\FormError;
use HorseLane\Support\Format;

/** GET presentation state only. Never supplies an actor, tenant or permission. */
final class CollectionFilters
{
    public static function query(array $input,array $keys):array
    {
        $out=[];
        foreach($keys as $key){if(isset($input[$key])&&is_scalar($input[$key])&&strlen((string)$input[$key])<=2000){$value=trim((string)$input[$key]);if($value!==''){$out[$key]=$value;}}}
        return $out;
    }
    public static function validate(array $input,array $keys):void
    {
        foreach($keys as $key){if(isset($input[$key])&&(!is_scalar($input[$key])||mb_strlen((string)$input[$key])>400)){throw new FormError($key,'Enter a valid filter value.');}}
        foreach(['from','to'] as $key){if(empty($input[$key])){continue;}$date=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)$input[$key]);if(!$date||$date->format('Y-m-d')!==$input[$key]){throw new FormError($key,'Enter a real date.');}}
        if(!empty($input['from'])&&!empty($input['to'])&&$input['to']<$input['from']){throw new FormError('to','Choose an end date on or after the start date.');}
    }
    public static function url(string $path,array $state,array $changes=[]):string
    {
        $query=array_replace($state,$changes);return $path.($query?'?'.http_build_query(array_filter($query,static fn($v)=>is_scalar($v)&&$v!==''&&$v!==null),'','&',PHP_QUERY_RFC3986):'');
    }
    public static function restore(mixed $value,array $keys):array
    {
        if(!is_string($value)||strlen($value)>2000){return [];}
        parse_str($value,$query);return self::query($query,$keys);
    }
    public static function chips(array $fields,array $state):array
    {
        $chips=[];$dates=[];
        foreach($fields as $field){if(($field['criterion']??true)===false){continue;}$key=$field['name'];$value=$state[$key]??'';if($value===''||$value===(string)($field['default']??'')){continue;}
            if(in_array($key,['from','to'],true)){$dates[$key]=$value;continue;}
            $text=$field['options'][$value]??$value;$chips[]=['label'=>$field['label'].': '.$text,'remove'=>'Remove '.strtolower($field['label']).' filter, '.$text,'keys'=>[$key]];
        }
        if($dates){$parts=[];foreach($dates as $key=>$value){try{$parts[]=ucfirst($key).' '.Format::date($value);}catch(\Throwable){$parts[]=ucfirst($key).' '.$value;}}$chips[]=['label'=>implode(' · ',$parts),'remove'=>'Remove date range filter','keys'=>array_keys($dates)];}
        return $chips;
    }
}
