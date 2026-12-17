<?php
declare(strict_types=1);
namespace HorseLane\Records;

/** Shared field catalogue: optional descriptive data is not an authority or a login identity. */
final class RecordFields
{
    public const RELATIONSHIPS=['Spouse or Partner','Parent','Sibling','Child','Relative not immediate','Friend','Neighbour','Grandparent','Other'];

    /** Preserve historical free text without guessing a relationship. */
    public static function relationshipEntry(array $entry):array
    {
        $value=$entry['relationship']??'';
        if($value!==''&&!in_array($value,self::RELATIONSHIPS,true)){$entry['relationship']='Other';$entry['relationship_description']=$value;}
        return $entry;
    }

    public static function contactType(string $value):string
    {
        if(filter_var($value,FILTER_VALIDATE_EMAIL)){return 'email';}
        if(preg_match('/\A\+?[0-9 ()\.\-]+(?:\s*(?:ext\.?|x)\s*[0-9]+)?\z/iD',$value)&&strlen(preg_replace('/\D/','',$value))>=7&&strlen(preg_replace('/\D/','',$value))<=20){return 'phone';}
        throw new \InvalidArgumentException('Contact value: enter a recognisable telephone number or email address.');
    }
    public static function groups(string $kind):array
    {
        $contacts=['telephone'=>'Telephone','email'=>'Contact email','website'=>'Website','preferred_contact_method'=>'Preferred contact method'];
        $address=['address_line1'=>'Address line 1','address_line2'=>'Address line 2','address_line3'=>'Address line 3','town'=>'Town / city','county'=>'County / region','postcode'=>'Postcode','country'=>'Country'];
        $horse=['registered_name'=>'Registered name','breed'=>'Breed / crossbreed','sex'=>'Sex','birth_date'=>'Date of birth','birth_year'=>'Known / estimated birth year','colour'=>'Colour','height'=>'Height (hands.inches, e.g. 16.2)','markings'=>'Markings'];
        $person=['title'=>'Title','first_name'=>'First name','middle_names'=>'Middle names','surname'=>'Surname','preferred_name'=>'Preferred name','birth_date'=>'Date of birth'];
        $groups=match($kind){
            'horse','yard-horse'=>['Identification'=>$horse,'Passport'=>['passport_number'=>'Passport number','ueln'=>'Unique Life Number (UELN)','issuer'=>'Passport issuer','microchip'=>'Microchip','issue_date'=>'Passport issue date','origin_country'=>'Country of origin','passport_held_by'=>'Passport held by / stored at'],'Standing care facts'=>['allergies'=>'Allergies','conditions'=>'Known conditions','diet'=>'Dietary requirements','emergency_instructions'=>'Emergency instructions']],
            'person','contact'=>['Person'=>$person,'Contact'=>$contacts,'Address'=>$address],
            'organisation'=>['Organisation'=>['trading_name'=>'Trading name','reference'=>'Organisation reference','description'=>'Description','established_date'=>'Established date','company_name'=>'Company name','company_number'=>'Company number','vat_number'=>'VAT number'],'Contact'=>$contacts+['accounts_email'=>'Accounts email','emergency_telephone'=>'Emergency telephone','visibility'=>'Intended contact visibility'],'Address'=>$address],
            'activity'=>['Activity'=>['description'=>'Description','visibility'=>'Intended contact visibility'],'Contact overrides'=>$contacts],
            'location','personal-location','venue'=>['Location'=>['description'=>'Description','latitude'=>'Latitude','longitude'=>'Longitude','what3words'=>'what3words (manually entered)','directions'=>'Directions','access'=>'Access information','parking'=>'Parking','opening_hours'=>'Opening hours (descriptive)','visitor_information'=>'Visitor information','emergency_access'=>'Emergency access','gate_code'=>'Private gate / access instructions'],'Contact'=>$contacts+['emergency_telephone'=>'Emergency telephone'],'Address'=>$address],
            'facility'=>['Facility'=>['description'=>'Description','dimensions'=>'Dimensions','capacity'=>'Informational capacity','surface'=>'Surface','access_policy'=>'Access policy','availability'=>'Availability']],
            'provider'=>['Provider'=>['description'=>'Description','emergency_telephone'=>'Emergency telephone','account_reference'=>'Private account reference','payment_preference'=>'Payment preference'],'Contact'=>$contacts,'Address'=>$address],
            default=>throw new \InvalidArgumentException('Record type unavailable.'),
        };
        if($kind==='contact'){$groups['Directory roles']=['roles'=>'Roles (customer, staff, rider, member, guardian)','job_title'=>'Descriptive job title','contact_kind'=>'Person or business','business_name'=>'Business name','customer_reference'=>'Customer reference','customer_since'=>'Customer since','customer_status'=>'Customer status','billing_contact_id'=>'Billing contact','billing_address_label'=>'Billing address label','payment_preference'=>'Payment preference'];}
        if(in_array($kind,['horse','yard-horse'],true)){$groups['Declared responsibilities']=['declared_owner'=>'Declared owner (not verified legal ownership)','daily_carer'=>'Day-to-day carer','payer'=>'Person responsible for charges (descriptive, no liability implied)'];}
        if($kind==='yard-horse'){$groups['Linked responsible people']=['owner_contact_id'=>'Owner contact','carer_contact_id'=>'Day-to-day carer contact','payer_contact_id'=>'Payer contact'];}
        if($kind==='location'){$groups['Site management']=['manager_contact_id'=>'Descriptive site manager contact (does not grant permissions)'];}
        $groups['Private notes']=['notes'=>'Private notes'];
        return $groups;
    }

    public static function options(string $key):?array
    {
        return match($key){
            'sex'=>['unknown'=>'Unknown','mare'=>'Mare','gelding'=>'Gelding','stallion'=>'Stallion'],
            'colour'=>array_combine(['','Bay','Black','Brown','Chestnut','Grey','Palomino','Dun','Roan','Piebald','Skewbald','Other'],['Not recorded','Bay','Black','Brown','Chestnut','Grey','Palomino','Dun','Roan','Piebald','Skewbald','Other']),
            'contact_kind'=>['person'=>'Person','business'=>'Business'],
            'customer_status'=>['active'=>'Active','prospective'=>'Prospective','inactive'=>'Inactive'],
            'payment_preference'=>[''=>'Not recorded','cash'=>'Cash','bank_transfer'=>'Bank transfer','online'=>'Online (preference only)'],
            'visibility'=>['internal'=>'Internal','customer'=>'Customer-facing intention','public'=>'Public intention (not published)'],
            'access_policy'=>['internal'=>'Internal only','visitors'=>'Visitors permitted (no booking implied)'],
            'availability'=>['operational'=>'Operational','temporary'=>'Temporarily unavailable','inactive'=>'Inactive'],
            default=>null,
        };
    }

    public static function validate(string $kind,array $input,bool $requireStructured=true):array
    {
        $result=[];
        foreach(self::groups($kind) as $fields){foreach($fields as $key=>$label){
            try{
            $v=$input[$key]??'';
            if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>4000||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)){throw new \InvalidArgumentException($label.': enter valid text (maximum 4000 characters).');}
            $v=trim($v);$options=self::options($key);
            if(in_array($key,['registered_name','breed','first_name','surname','preferred_name','business_name'],true)&&mb_strlen($v)>120){throw new \InvalidArgumentException($label.': maximum 120 characters.');}
            if($v!==''&&$options!==null&&!array_key_exists($v,$options)){throw new \InvalidArgumentException($label.': choose a listed value.');}
            if($v!==''&&($key==='email'||str_ends_with($key,'_email'))&&!filter_var($v,FILTER_VALIDATE_EMAIL)){throw new \InvalidArgumentException($label.': enter a valid email.');}
            if($v!==''&&($key==='website')&&(!filter_var($v,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($v,PHP_URL_SCHEME)),['http','https'],true))){throw new \InvalidArgumentException('Use an http or https website address.');}
            if($v!==''&&(str_ends_with($key,'_date')||$key==='customer_since')){$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v){throw new \InvalidArgumentException($label.': enter a valid date.');}if($key==='birth_date'&&$v>gmdate('Y-m-d')){throw new \InvalidArgumentException('Date of birth cannot be in the future.');}}
            if($v!==''&&$key==='height'&&!preg_match('/\A(?:[1-9]|[12][0-9])(?:\.[0-3])?\z/D',$v)){throw new \InvalidArgumentException('Height must use hands and 0–3 inches, for example 16.2.');}
            if($v!==''&&$key==='birth_year'&&(!ctype_digit($v)||(int)$v<1800||(int)$v>(int)gmdate('Y'))){throw new \InvalidArgumentException('Enter a valid birth year.');}
            if($v!==''&&in_array($key,['latitude','longitude'],true)&&(!is_numeric($v)||abs((float)$v)>($key==='latitude'?90:180))){throw new \InvalidArgumentException('Coordinates are outside the permitted range.');}
            if($v!==''&&$key==='capacity'&&(!ctype_digit($v)||(int)$v<1||(int)$v>1000000)){throw new \InvalidArgumentException('Capacity must be a positive whole number.');}
            if($v!==''){$result[$key]=$v;}
            }catch(\InvalidArgumentException $e){throw new \HorseLane\Http\FormError($key,$e->getMessage());}
        }}
        if($requireStructured&&in_array($kind,['person','contact'],true)&&($result['contact_kind']??'person')!=='business'){
            foreach(['first_name','surname'] as $key){if(empty($result[$key])){throw new \HorseLane\Http\FormError($key,'First name and surname are required when completing a person profile.');}}
        }
        foreach(['methods','addresses','emergency'] as $set){
            if($set==='emergency'&&!in_array($kind,['person','contact'],true)){if(!empty($input[$set])){throw new \InvalidArgumentException('Personal emergency contacts belong to people, not this record.');}continue;}
            $rows=$input[$set]??[];if(!is_array($rows)||count($rows)>20){throw new \InvalidArgumentException('Too many contact entries.');}
            $allowed=match($set){'methods'=>['label','type','value','primary'],'addresses'=>['label','purpose','line1','line2','line3','town','county','postcode','country'],default=>['name','relationship','relationship_description','telephone','additional_telephone','email','priority','next_of_kin','notes']};
            $primaries=[];
            foreach($rows as $index=>$row){unset($required);try{if(!is_array($row)){throw new \InvalidArgumentException('Invalid contact entry.');}$clean=[];foreach($allowed as $key){$v=$row[$key]??'';if(!is_string($v)||mb_strlen($v)>2000||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)){throw new \InvalidArgumentException('Invalid contact value.');}$clean[$key]=trim($v);}
                if(count(array_filter($clean,static fn($v)=>$v!==''&&$v!=='0'))===0||($set==='methods'&&$clean['value']===''&&$clean['label']==='')){continue;}
                if($set==='addresses'&&$clean['country']===''){$clean['country']='United Kingdom';}
                if($set==='methods'){$clean['type']=self::contactType($clean['value']);if($clean['primary']==='1'){if(isset($primaries[$clean['type']])){throw new \InvalidArgumentException('Choose only one primary contact per type.');}$primaries[$clean['type']]=true;}}
                if($set==='emergency'){if($clean['relationship']!==''&&!in_array($clean['relationship'],self::RELATIONSHIPS,true)){throw new \InvalidArgumentException('Choose a listed emergency contact relationship.');}if($clean['relationship']==='Other'&&$clean['relationship_description']===''){throw new \InvalidArgumentException('Describe the relationship when choosing Other.');}if($clean['relationship']!=='Other'){$clean['relationship_description']='';}foreach(['name','relationship','telephone'] as $required){if($clean[$required]===''){throw new \InvalidArgumentException('Emergency contacts require a name, relationship and telephone.');}}if($clean['email']!==''&&!filter_var($clean['email'],FILTER_VALIDATE_EMAIL)){throw new \InvalidArgumentException('Invalid emergency contact email.');}if($clean['priority']!==''&&(!ctype_digit($clean['priority'])||(int)$clean['priority']>99)){throw new \InvalidArgumentException('Emergency priority must be 0–99.');}}
                $result[$set][]=$clean;
                }catch(\InvalidArgumentException $e){$field=$set==='methods'?'value':($set==='emergency'?($required??'relationship'):'line1');if(isset($clean)&&$set==='emergency'){$field=match(true){str_contains($e->getMessage(),'Other')=>'relationship_description',str_contains($e->getMessage(),'email')=>'email',str_contains($e->getMessage(),'priority')=>'priority',default=>$field};}throw new \HorseLane\Http\FormError($set.'['.$index.']['.$field.']',$e->getMessage());}
            }
        }
        if(($result['birth_date']??'')!==''&&isset($result['birth_year'])&&substr($result['birth_date'],0,4)!==$result['birth_year']){throw new \InvalidArgumentException('Birth date and year disagree.');}
        foreach(['vet','farrier','dentist'] as $role){$v=$input[$role.'_provider_id']??'';if($v!==''){if(!is_string($v)||!ctype_digit($v)||(int)$v<1){throw new \InvalidArgumentException('Choose a provider.');}$result[$role.'_provider_id']=(int)$v;}}
        if($kind==='contact'&&($result['contact_kind']??'person')==='business'){$contacts=$input['business_contact_ids']??[];if(!is_array($contacts)||count($contacts)>20){throw new \InvalidArgumentException('Choose at most 20 business contacts.');}foreach($contacts as $id){if(!is_string($id)||!ctype_digit($id)||(int)$id<1){throw new \InvalidArgumentException('Choose a valid business contact.');}$result['business_contact_ids'][]=(int)$id;}}
        $result['inactive']=($input['inactive']??'')==='1';
        return $result;
    }
}
