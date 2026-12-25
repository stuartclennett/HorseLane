<?php
declare(strict_types=1);

use HorseLane\Identity\{LoginEmail,Passwords};

/** Fixture-only credential conventions; never included by an application request. */
final class AvondaleCredentials
{
    public const SETTING='avondale_uat_password';

    public static function emails(array $people):array
    {
        $parts=[];$counts=[];
        foreach($people as $key=>$person){
            if($key==='c08'){continue;}
            $name=preg_split('/\s+/u',trim($person['name']),2);
            $first=mb_strtolower($name[0],'UTF-8');$surname=mb_strtolower($name[1]??'','UTF-8');
            if(!preg_match('/\A[a-z]+(?:-[a-z]+)*\z/D',$first)){throw new RuntimeException('An explicit supported first name is required.');}
            $parts[$key]=[$first,$surname];$counts[$first]=($counts[$first]??0)+1;
        }
        $out=[];
        foreach($parts as $key=>[$first,$surname]){
            $local=$first;
            if($counts[$first]>1){if(!preg_match('/\A[a-z]+(?:-[a-z]+)*\z/D',$surname)){throw new RuntimeException('Conflicting first names require explicit unambiguous surnames.');}$local.='.'.$surname;}
            $email=(new LoginEmail($local.'@avondale.example'))->key;
            if(in_array($email,$out,true)){throw new RuntimeException('Names do not identify unique demonstration logins.');}$out[$key]=$email;
        }
        ksort($out);return $out;
    }

    public static function password(#[SensitiveParameter] array $settings):string
    {
        $password=$settings[self::SETTING]??null;Passwords::validate($password);return $password;
    }

    public static function generate():string
    {
        $words=explode(' ','Amber Apple Autumn Badger Birch Blossom Bramble Brook Cedar Cherry Clover Copper Daisy Dapple Dawn Dew Fern Field Finch Forest Fox Garden Glen Golden Green Hazel Heather Hill Holly Ivy Lake Larch Leaf Linden Maple Meadow Mint Moss Oak Orchard Otter Pebble Pine Poppy Raven Reed River Robin Rowan Sage Silver Sparrow Spring Stone Summer Sunny Swift Thistle Vale Violet Willow Wind Winter Wood Wren');
        do{$parts=[];for($n=0;$n<5;$n++){$parts[]=$words[random_int(0,count($words)-1)];}$password=implode('-',$parts).'-'.random_int(1000,9999);}while(\HorseLane\Identity\CommonPasswords::contains($password));
        Passwords::validate($password);return $password;
    }

    public static function prepare(#[SensitiveParameter] array $state,#[SensitiveParameter] array $settings):array
    {
        if(($state['dataset']??'')!=='avondale-v2'){throw new RuntimeException('Avondale dataset required.');}
        $password=self::password($settings);$emails=self::emails($state['people']);
        foreach($emails as $key=>$email){$person=&$state['people'][$key];$hash=$person['password_hash']??'';
            if(!Passwords::verify($password,$hash)||Passwords::needsRehash($hash)){$hash=Passwords::hash($password);}
            $person['email']=$email;$person['password']=$password;$person['password_hash']=$hash;unset($person);
        }
        $state['credential_convention']='first-name/shared-private-password-v1';return $state;
    }
}
