<?php
declare(strict_types=1);
// Additive taxonomy; original profile JSON and all existing uploads remain untouched.
$sql=[<<<'SQL'
CREATE TABLE provider_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NULL,
 label VARCHAR(4000) NOT NULL, aliases_json JSON NULL, nomination_role VARCHAR(12) NULL,
 organisation_id BIGINT UNSIGNED NULL, person_id BIGINT UNSIGNED NULL,
 scope_key VARCHAR(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 label_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 UNIQUE(scope_key,label_hash), UNIQUE(code),
 FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
 CHECK(organisation_id IS NULL OR person_id IS NULL),
 CHECK(nomination_role IS NULL OR nomination_role IN ('vet','farrier','dentist'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
<<<'SQL'
CREATE TABLE provider_category_links (
 provider_id BIGINT UNSIGNED NOT NULL, category_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(provider_id,category_id),
 FOREIGN KEY(provider_id) REFERENCES record_providers(id) ON DELETE RESTRICT,
 FOREIGN KEY(category_id) REFERENCES provider_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL];
$categories=[
 'vet'=>['Veterinary practice','vet,vets,veterinary,veterinary practice,equine vet,veterinarian','vet'],
 'farrier'=>['Farrier','farrier', 'farrier'],'dentist'=>['Equine dentist','dentist,equine dentist','dentist'],
 'physio'=>['Physiotherapist','physio,physiotherapist',null],'massage'=>['Massage therapist','massage,massage therapist',null],
 'nutrition'=>['Nutritionist','nutritionist',null],'lab'=>['Worm egg laboratory','worm egg lab,worm egg laboratory',null],
 'hay'=>['Hay supplier','hay,hay supplier',null],'straw'=>['Straw supplier','straw,straw supplier',null],
 'feed'=>['Feed supplier','feed,feed supplier',null],'bedding'=>['Bedding supplier','bedding,bedding supplier',null],
 'fencing'=>['Fencing contractor','fencing,fencing contractor',null],'machinery'=>['Machinery supplier','machinery,machinery supplier',null],
 'waste'=>['Waste contractor','waste,waste contractor',null],'instructor'=>['Instructor','instructor',null],
 'transport'=>['Horse transporter','transporter,horse transporter',null],'saddle'=>['Saddle fitter','saddle fitter',null],
 'insurance'=>['Insurance provider','insurance,insurance provider',null],'accountant'=>['Accountant','accountant',null],
 'photographer'=>['Photographer','photographer',null],'official'=>['Event official','official,event official',null],'other'=>['Other','other',null],
];
foreach($categories as $code=>[$label,$aliases,$role]){$json=json_encode(array_unique([...explode(',',$aliases),strtolower($label)]),JSON_THROW_ON_ERROR);$roleSql=$role===null?'NULL':"'$role'";$sql[]="INSERT INTO provider_categories(code,label,aliases_json,nomination_role,scope_key,label_hash) VALUES ('$code','$label','$json',$roleSql,'global',SHA2(LOWER('$label'),256))";}
$tokens=<<<'SQL'
record_providers p JOIN JSON_TABLE(CONCAT('[',REPLACE(JSON_QUOTE(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(p.profile_json,'$.categories')),'')),',','","'),']'),'$[*]' COLUMNS(token VARCHAR(4000) PATH '$')) j
SQL;
$sql[]="INSERT IGNORE INTO provider_categories(label,organisation_id,person_id,scope_key,label_hash) SELECT DISTINCT TRIM(j.token),p.organisation_id,p.person_id,CONCAT(IF(p.organisation_id IS NULL,'person:','org:'),COALESCE(p.organisation_id,p.person_id)),SHA2(LOWER(TRIM(j.token)),256) FROM $tokens LEFT JOIN provider_categories c ON c.scope_key='global' AND JSON_CONTAINS(c.aliases_json,JSON_QUOTE(LOWER(TRIM(j.token)))) WHERE TRIM(j.token)<>'' AND c.id IS NULL";
$sql[]="INSERT IGNORE INTO provider_category_links(provider_id,category_id) SELECT p.id,c.id FROM $tokens JOIN provider_categories c ON (c.scope_key='global' AND JSON_CONTAINS(c.aliases_json,JSON_QUOTE(LOWER(TRIM(j.token))))) OR (c.scope_key=CONVERT(CONCAT(IF(p.organisation_id IS NULL,'person:','org:'),COALESCE(p.organisation_id,p.person_id)) USING ascii) COLLATE ascii_bin AND c.label_hash=CONVERT(SHA2(LOWER(TRIM(j.token)),256) USING ascii) COLLATE ascii_bin) WHERE TRIM(j.token)<>''";
return $sql;
