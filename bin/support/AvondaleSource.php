<?php
declare(strict_types=1);

final class AvondaleSource
{
    // Immutable source keys; aliases are input adapters, never database/name identity matching.
    public const CAST=['c01'=>'Jazzmine Hill','c02'=>'Adam Stonley-Harrington','c03'=>'Lauren Gayle-Evans','c04'=>'Ellie Johnson','c05'=>'Sophie Williams','c06'=>'Kelsey','c07'=>'Francis Bircham','c08'=>'Madison Buckley','c09'=>'Jade','c10'=>'Naomi Jennings','c11'=>'Tim Granger','c12'=>'Derek Granger','c13'=>'Mark Goodlass','c14'=>'Fiona','c15'=>'Hattie Hatfield','c16'=>'Alison Young','c17'=>'Colette Bristow','c18'=>'Asher','c19'=>'Theo Branigan','c20'=>'Felix Shnider','c21'=>'Ilsa','c22'=>'Molly Smith','c23'=>'Sandra Willis','c24'=>'Penny Granger','c25'=>'Daniel Goodrum'];
    public const HORSES=['h01'=>'Milan','h02'=>'Dante','h03'=>'Bonito','h04'=>'Chance','h05'=>'River','h06'=>'Monty','h07'=>'Bodie','h08'=>'Dusty','h09'=>'Chesney','h10'=>'Barnaby','h11'=>'Willie','h12'=>'Murphy','h13'=>'Magnum Opus','h14'=>'Jump by Jiminy','h15'=>'Admetus','h16'=>'Ultimum Vale','h17'=>'Inferno','h18'=>'Barry','h19'=>'Spartan','h20'=>'Maverick','h21'=>'Zelda','h22'=>'Feuerstrom'];
    public static function name(string $v):string
    {return str_replace(['Stonley- Harrington','Stonley Harrington','Madison Buckly','Felix Shnieder','Becksholme'],['Stonley-Harrington','Stonley-Harrington','Madison Buckley','Felix Shnider','Beckholme'],trim($v));}
    public static function character(string $name):string
    {return array_search(self::name($name),self::CAST,true)?:throw new RuntimeException('Unrecognised source character.');}
    public static function csv(string $path):array
    {
        $f=fopen($path,'rb');if(!$f){throw new RuntimeException('Source CSV unavailable.');}$out=[];
        try{while(($row=fgetcsv($f,null,',','"',''))!==false){$out[]=array_map(fn($v)=>trim((string)$v),$row);}}finally{fclose($f);}return $out;
    }
    public static function load(string $root):array
    {
        $cast=[];foreach(array_slice(self::csv($root.'/spreadsheet/Characters.csv'),1) as $r){$key=self::character($r[0]);if(isset($cast[$key])){throw new RuntimeException('Duplicate source character.');}$cast[$key]=$r;}
        if(count($cast)!==22){throw new RuntimeException('Exactly 22 original characters required.');}
        $horses=self::horseRows(array_slice(self::csv($root.'/spreadsheet/Horses.csv'),1));
        if(count($horses)!==22){throw new RuntimeException('Exactly 22 distinct horses required.');}
        $club=self::csv($root.'/spreadsheet/Riding Club.csv');$members=[];$committee=[];$section='';
        foreach($club as $r){if(($r[0]??'')==='Committee role'){$section='committee';continue;}if(($r[0]??'')==='Character'){$section='members';continue;}if(empty($r[0])){continue;}if($section==='committee'){$committee[$r[0]]=self::character($r[1]);}elseif($section==='members'){$members[self::character($r[0])]=$r[1]??'';}}
        if($committee!==['Chair'=>'c22','Secretary'=>'c23','Treasurer'=>'c24','Events coordinator'=>'c25']){throw new RuntimeException('The four approved committee appointments are required.');}
        foreach(['c23','c24','c25'] as $key){$members[$key]='Adult';}
        if(count(array_filter($members,fn($m)=>in_array($m,['Adult','Junior','Non-riding'],true)))!==16){throw new RuntimeException('Expected 16 named members.');}
        $portraits=json_decode(file_get_contents($root.'/manifest.json'),true,16,JSON_THROW_ON_ERROR)['portraits'];$photos=[];
        foreach($portraits as $r){$key=array_search($r['horse'],self::HORSES,true);if(!$key||isset($photos[$key])||!preg_match('~\Aportraits/[A-Za-z0-9-]+\.jpg\z~D',$r['file'])||self::character($r['owner'])!==$horses[$key]['owner']){throw new RuntimeException('Portrait ownership/path mismatch.');}$photos[$key]=$r;}
        if(count($photos)!==22){throw new RuntimeException('Exactly 22 portraits required.');}
        $businesses=self::csv($root.'/spreadsheet/Businesses.csv');$relationships=self::csv($root.'/spreadsheet/Relationships.csv');
        if(count($businesses)!==4||count($relationships)!==7){throw new RuntimeException('Unexpected source relationship/business inventory.');}
        return compact('cast','horses','members','committee','photos','businesses','relationships');
    }
    public static function horseRows(array $rows):array
    {
        $horses=[];$loanSeen=false;
        foreach($rows as $r){$key=array_search(trim($r[0]),self::HORSES,true);if(!$key){throw new RuntimeException('Unknown horse.');}$owner=self::character($r[1]);
            if($key==='h04'&&$owner==='c09'){if($loanSeen){throw new RuntimeException('Repeated loan source row.');}$loanSeen=true;continue;}
            if(isset($horses[$key])){throw new RuntimeException('Unexpected duplicate horse.');}
            if($key==='h04'&&$owner!=='c04'){throw new RuntimeException('Chance must remain Ellie’s horse.');}
            $horses[$key]=['owner'=>$owner,'source'=>$r];
        }
        ksort($horses);return $horses;
    }
}
