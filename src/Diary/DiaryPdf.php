<?php
declare(strict_types=1);
namespace HorseLane\Diary;
use HorseLane\Support\Html as H;

final class DiaryPdf
{
    public static function html(array $rows,string $scope):string
    {
        $html='<!doctype html><html><head><meta charset="utf-8"><style>@page{margin:24mm 19mm 22mm}body{font-family:"DejaVu Serif",serif;font-size:11pt;line-height:1.5;color:#263d32}h1{font-size:23pt}h2{font-size:13pt;page-break-after:avoid}article{margin:18pt 0;border-top:1px solid #c8c2af;padding-top:10pt}.entry{white-space:pre-wrap;overflow-wrap:break-word}p{orphans:3;widows:3}.meta{font-size:10pt;color:#444}</style></head><body><p>HorseLane</p><h1>Personal horse diary</h1><p>'.H::escape($scope).'</p><p class="meta">Subjective observations — not clinical assessments.</p>';
        if(!$rows){$html.='<p>No entries match this selection.</p>';}
        foreach($rows as $r){$date=new \DateTimeImmutable($r['local_date']);$html.='<article><h2>'.H::escape($date->format('l, j M Y').' · '.substr($r['local_time'],0,5).' — '.$r['horse_name']).'</h2><p class="meta">'.H::escape($r['timezone'].' · '.$r['activity'].' · Condition '.$r['condition_score'].'/10 · Behaviour '.$r['behaviour_score'].'/10').'</p><div class="entry">'.nl2br(H::escape($r['body']),false).'</div></article>';}
        return $html.'</body></html>';
    }
    public static function generate(array $rows,string $scope,string $privateRoot):string
    {
        $base=$privateRoot.'/diary-pdf';if(!is_dir($base)&&!mkdir($base,0700,true)&&!is_dir($base)){throw new \RuntimeException('Private PDF workspace unavailable.');}$dir=$base.'/'.bin2hex(random_bytes(16));if(!mkdir($dir,0700)){throw new \RuntimeException('Private PDF workspace unavailable.');}
        try{$fonts=dirname(__DIR__,2).'/vendor/dompdf/dompdf/lib/fonts';$options=new \Dompdf\Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false,'defaultFont'=>'DejaVu Serif','tempDir'=>$dir,'fontCache'=>$dir,'chroot'=>[$fonts]]);$pdf=new \Dompdf\Dompdf($options);$pdf->setPaper('A4');$pdf->loadHtml(self::html($rows,$scope),'UTF-8');$pdf->render();$pdf->getCanvas()->page_text(42,810,'HorseLane · Personal diary — Page {PAGE_NUM} of {PAGE_COUNT}',null,8,[0.2,0.25,0.2]);return $pdf->output();}
        finally{foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as $file){if($file->isDir()&&!$file->isLink()){rmdir($file->getPathname());}else{unlink($file->getPathname());}}rmdir($dir);}
    }
}
