<?php
header('Content-Type:text/plain; charset=utf-8');
$op=$_GET['op']??'read';
if($op==='tree'){foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $f){$p=substr($f->getPathname(),strlen(__DIR__)+1); if(strpos($p,'wg_')===0)continue; echo ($f->isDir()?'D ':'F ').$p.($f->isFile()?' '.$f->getSize():'')."\n";} exit;}
if($op==='grep'){$pat=$_GET['pat']??''; foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__,FilesystemIterator::SKIP_DOTS)) as $f){if(!$f->isFile())continue; if(!preg_match('/\.(php|js|css|txt)$/i',$f->getFilename()))continue; $lines=file($f->getPathname()); foreach($lines as $i=>$ln){if(stripos($ln,$pat)!==false)echo substr($f->getPathname(),strlen(__DIR__)+1).':'.($i+1).': '.trim($ln)."\n";}} exit;}
$f=realpath(__DIR__.'/'.($_GET['f']??'')); if(!$f||strpos($f,__DIR__)!==0){die('bad file');}
$lines=file($f); $a=(int)($_GET['a']??1); $b=(int)($_GET['b']??count($lines));
echo 'FILE '.$_GET['f'].' lines='.count($lines)."\n";
for($i=$a-1;$i<min($b,count($lines));$i++)echo ($i+1).': '.$lines[$i];
