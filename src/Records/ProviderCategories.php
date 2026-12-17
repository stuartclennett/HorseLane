<?php
declare(strict_types=1);
namespace HorseLane\Records;
use PDO;
use InvalidArgumentException;

final readonly class ProviderCategories
{
    public function __construct(private PDO $pdo){}
    private function rows(string $sql,array $args):array{$q=$this->pdo->prepare($sql);$q->execute($args);return $q->fetchAll();}
    public function available(?int $org,?int $person):array
    {return $this->rows('SELECT id,label,nomination_role FROM provider_categories WHERE scope_key=\'global\' OR organisation_id=? OR person_id=? ORDER BY label,id',[$org,$person]);}
    public function forProvider(int $id):array
    {return $this->rows('SELECT c.id,c.label,c.nomination_role FROM provider_category_links l JOIN provider_categories c ON c.id=l.category_id WHERE l.provider_id=? ORDER BY c.label',[$id]);}
    public function set(int $provider,?int $org,?int $person,array $input):void
    {
        $available=$this->available($org,$person);$allowed=array_column($available,null,'id');$ids=$input['category_ids']??(isset($input['categories_present'])?[]:null);
        if($ids===null&&is_string($input['categories']??null)){
            $ids=[];foreach(explode(',',$input['categories']) as $name){$name=trim($name);if($name===''){continue;}$found=$this->rows('SELECT id FROM provider_categories WHERE (scope_key=\'global\' OR organisation_id=? OR person_id=?) AND (LOWER(label)=LOWER(?) OR JSON_CONTAINS(aliases_json,JSON_QUOTE(LOWER(?))))',[$org,$person,$name,$name]);if(!$found){throw new InvalidArgumentException('Choose categories from the provider category list.');}$ids[]=(string)$found[0]['id'];}
        }
        if($ids===null){return;}if(!is_array($ids)||count($ids)>30){throw new InvalidArgumentException('Choose up to 30 categories.');}
        $selected=[];foreach($ids as $id){if(!is_scalar($id)||!ctype_digit((string)$id)||!isset($allowed[(int)$id])){throw new InvalidArgumentException('Provider category unavailable.');}$selected[(int)$id]=true;}
        $this->pdo->prepare('DELETE FROM provider_category_links WHERE provider_id=?')->execute([$provider]);foreach(array_keys($selected) as $id){$this->pdo->prepare('INSERT INTO provider_category_links VALUES (?,?)')->execute([$provider,$id]);}
    }
    public function eligible(int $provider,string $role):bool
    {return (bool)$this->rows('SELECT c.id FROM provider_category_links l JOIN provider_categories c ON c.id=l.category_id WHERE l.provider_id=? AND c.nomination_role=? LIMIT 1',[$provider,$role]);}
    public function add(?int $org,?int $person,string $label,?string $role):int
    {
        $label=trim($label);if($label===''||mb_strlen($label)>120||!mb_check_encoding($label,'UTF-8')||preg_match('/[\x00-\x1f\x7f]/',$label)||($role!==null&&!in_array($role,['vet','farrier','dentist'],true))){throw new InvalidArgumentException('Enter a category name (maximum 120 characters) and valid nomination type.');}
        if($this->rows('SELECT id FROM provider_categories WHERE (scope_key=\'global\' OR organisation_id=? OR person_id=?) AND (LOWER(label)=LOWER(?) OR JSON_CONTAINS(aliases_json,JSON_QUOTE(LOWER(?))))',[$org,$person,$label,$label])){throw new InvalidArgumentException('That category is already available. Choose the existing category.');}
        $key=$org===null?'person:'.$person:'org:'.$org;$q=$this->pdo->prepare('INSERT INTO provider_categories(label,nomination_role,organisation_id,person_id,scope_key,label_hash) VALUES (?,?,?,?,?,SHA2(LOWER(?),256)) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');$q->execute([$label,$role,$org,$person,$key,$label]);return (int)$this->pdo->lastInsertId();
    }
}
