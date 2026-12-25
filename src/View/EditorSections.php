<?php
declare(strict_types=1);
namespace HorseLane\View;

/** Field grouping only. Existing services, field names, values and validation remain authoritative. */
final class EditorSections
{
    public static function groups(array $fields): array
    {
        $sets = [
            ['About', ['title','name','kind','description','contact_id','contact_name','new_name','contact_email','confirm_contact_email','new_email','mobile_phone','other_phone','contact_address','contact_postcode','class_type_code','jump_height_cm','area','judge_name','instructor_id','account_id','disciplines','discipline'], false],
            ['Dates and times', ['starts_at','ends_at','start_date','end_date','start_time','end_time','class_date','starts_on','ends_on','from_date','until_date','weekdays','opens','closes','duration','gap_minutes'], false],
            ['Membership and places', ['type_id','frequency','price','capacity','on_day','horse_required','eligibility','opens_at','closes_at','entries_open_date','entries_close_date'], false],
            ['Visibility and status', ['status','operational_status','is_published','visibility','active','access'], false],
            ['Parent or guardian', ['guardian_contact_id','guardian_authorised'], true],
            ['Break between appointments', ['break_start','break_end'], true],
            ['Notes and reference', ['instructions','notes','reference','level_text'], true],
            ['Terms and contact details', ['terms','public_contact'], false],
        ];
        $result=[];
        foreach($sets as [$title,$keys,$optional]) {
            $part=[];
            foreach($keys as $key){if(array_key_exists($key,$fields)){$part[$key]=$fields[$key];unset($fields[$key]);}}
            if(!$part){continue;}
            if($title==='Membership and places'&&!isset($part['type_id'])){$title='Price and places';}
            if($title==='About'&&isset($part['contact_name'])){$title='Member contact details';}
            $required=(bool)array_filter($part,static fn($field)=>$field[2]??false);
            $result[]=['title'=>$title,'fields'=>$part,'optional'=>$optional&&!$required];
        }
        if($fields){$result[]=['title'=>'Other details','fields'=>$fields,'optional'=>false];}
        return $result;
    }
}
