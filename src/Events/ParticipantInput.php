<?php
declare(strict_types=1);
namespace HorseLane\Events;

use HorseLane\Http\FormError;
use HorseLane\Records\RecordFields;

final class ParticipantInput
{
    public static function draft(array $input):array
    {
        $name=EventFields::text($input,'new_name',120,true);$email=EventFields::text($input,'contact_email',254);$confirm=EventFields::text($input,'confirm_contact_email',254);$phone=EventFields::text($input,'mobile_phone',80);
        if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||!str_ends_with(strtolower($email),'.example'))){throw new FormError('contact_email','Use a valid fictional .example email address.');}if($email!==$confirm){throw new FormError('confirm_contact_email','The email addresses must match.');}
        if($phone!==''){try{if(RecordFields::contactType($phone)!=='phone'){throw new \InvalidArgumentException();}}catch(\InvalidArgumentException){throw new FormError('mobile_phone','Enter a recognisable telephone number.');}}
        return ['contact_id'=>null,'key'=>'n'.substr(hash('sha256',json_encode([$name,$email,$phone],JSON_THROW_ON_ERROR)),0,32),'account_id'=>null,'guest_id'=>null,'name'=>$name,'email'=>$email,'phone'=>$phone,'verified'=>false,'verified_email'=>null,'new_participant'=>true];
    }
}
