<?php
set_time_limit(0);ignore_user_abort(true);header('Content-Type:text/plain; charset=utf-8');
$root=__DIR__;$zipPath=$root.'/wgate-missing.zip';
if(file_exists($zipPath))unlink($zipPath);
$zip=new ZipArchive();
if($zip->open($zipPath,ZipArchive::CREATE)!==true){echo'ZIP OPEN FAILED';exit;}
$added=0;$bytes=0;$list=[];$dirs=0;
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
foreach($it as $path=>$info){
$rel=substr($path,strlen($root)+1);
if($rel==='wgate-missing.zip')continue;
$parts=explode('/',$rel);
$inBackup=$parts[0]==='backup';
$isZip=strtolower(substr(basename($rel),-4))==='.zip';
$isWg=count($parts)===1&&preg_match('/^wg[^a-z]/',basename($rel));
if(!($inBackup||$isZip||$isWg))continue;
if($info->isDir()){$zip->addEmptyDir($rel);$dirs++;continue;}
if($zip->addFile($path,$rel)){$added++;$bytes+=$info->getSize();$list[]=$rel;}else{echo'ADDFAIL '.$rel."\n";}
}
$zip->close();
echo'ZIP='.basename($zipPath).' size='.filesize($zipPath).' bytes added_files='.$added.' added_bytes='.$bytes.' dirs='.$dirs."\n";
echo'FILES:'."\n";foreach($list as $f){echo' - '.$f."\n";}
$z2=new ZipArchive();$z2->open($zipPath);echo'VERIFY entries='.$z2->numFiles."\n";
echo'DONE'."\n";