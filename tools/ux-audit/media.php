<?php
declare(strict_types=1);
// Existing GD extension; output only to an already selected, non-public audit run.
if(PHP_SAPI!=='cli'){exit(1);}ini_set('memory_limit','768M');
$op=$argv[1]??'';$source=$argv[2]??'';$out=$argv[3]??'';
if(!is_file($source)||!is_dir(dirname($out))||str_contains(str_replace('\\','/',$out),'/public/')){throw new RuntimeException('Invalid private audit image paths.');}
$a=imagecreatefrompng($source);if(!$a){throw new RuntimeException('Invalid PNG.');}
if($op==='thumbnail'){$w=imagesx($a);$h=imagesy($a);$scale=min(320/$w,200/$h,1);$b=imagecreatetruecolor(max(1,(int)round($w*$scale)),max(1,(int)round($h*$scale)));imagecopyresampled($b,$a,0,0,0,0,imagesx($b),imagesy($b),$w,$h);imagepng($b,$out,7);echo json_encode(['width'=>imagesx($b),'height'=>imagesy($b)],JSON_THROW_ON_ERROR);exit;}
if($op!=='diff'||!is_file($argv[4]??'')){throw new RuntimeException('Use thumbnail or diff.');}
$b=imagecreatefrompng($argv[4]);$width=max(imagesx($a),imagesx($b));$height=max(imagesy($a),imagesy($b));
if($width*$height>80000000){throw new RuntimeException('Comparison exceeds memory limit.');}
$d=imagecreatetruecolor($width,$height);$red=imagecolorallocate($d,201,44,65);$changed=0;$threshold=16;
for($y=0;$y<$height;$y++){for($x=0;$x<$width;$x++){$insideA=$x<imagesx($a)&&$y<imagesy($a);$insideB=$x<imagesx($b)&&$y<imagesy($b);$ca=$insideA?imagecolorat($a,$x,$y):0xffffff;$cb=$insideB?imagecolorat($b,$x,$y):0xffffff;$different=!$insideA||!$insideB||max(abs((($ca>>16)&255)-(($cb>>16)&255)),abs((($ca>>8)&255)-(($cb>>8)&255)),abs(($ca&255)-($cb&255)))>$threshold;if($different){$changed++;imagesetpixel($d,$x,$y,$red);}else{imagesetpixel($d,$x,$y,(($ca&0xfefefe)>>1)|0x7f7f7f);}}}
imagepng($d,$out,7);echo json_encode(['changedPixels'=>$changed,'totalPixels'=>$width*$height,'changedPercent'=>round(100*$changed/($width*$height),4),'threshold'=>$threshold,'masking'=>'none','dimensionChanged'=>imagesx($a)!==imagesx($b)||imagesy($a)!==imagesy($b)],JSON_THROW_ON_ERROR);
