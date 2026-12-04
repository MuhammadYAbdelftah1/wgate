<?php
header('Content-Type:text/plain; charset=utf-8');
$set=$_GET['set']??'finishing';
function save($f,$s,$label){if(file_put_contents(__DIR__.'/'.$f,$s)===false){echo 'WRITE FAIL '.$f."\n";return;}echo 'SAVED '.$f.' '.$label."\n";}
function three_opts($file,$var,$labelhtml){
 $p=__DIR__.'/'.$file; $s=file_get_contents($p); $orig=$s;
 if(strpos($s,'value="standard"')===false){
  $s=preg_replace('/[ \t]*<option value="(?:unknown|none|full)".*?<\/option>[ \t]*\r?\n?/s','',$s,-1,$n); echo $file.' removed='.$n."\n";
  $s=preg_replace_callback('/(<option value="semi".*?<\/option>)/s',function($m)use($var,$labelhtml){return $m[1]."\n              <option value=\"standard\" <?= ".$var." === 'standard' ? 'selected' : '' ?>>".$labelhtml."</option>";},$s,1,$n2); echo $file.' inserted_standard='.$n2."\n";
 } else echo $file.' already has standard' ."\n";
 if($s!==$orig)save($file,$s,'3 options');
}
if($set==='finishing'){
 $p='includes/helpers.php'; $s=file_get_contents(__DIR__.'/'.$p); $old="'semi' => t('finish_semi', 'نص تشطيب'),"; if(strpos($s,$old)!==false && strpos($s,'finish_standard')===false){$s=str_replace($old,$old."\n        'standard' => t('finish_standard', 'تشطيب عادي'),",$s); save($p,$s,'standard label');} else echo 'helpers already/old missing' ."\n";
 $p='lang/ar.php'; $s=file_get_contents(__DIR__.'/'.$p); $old="'finish_semi' => 'نص تشطيب',"; if(strpos($s,$old)!==false && strpos($s,'finish_standard')===false){$s=str_replace($old,$old."\n    'finish_standard' => 'تشطيب عادي',",$s); save($p,$s,'ar key');} else echo 'ar already/old missing' ."\n";
 $p='lang/en.php'; $s=file_get_contents(__DIR__.'/'.$p); $old="'finish_semi' => 'Semi-finished',"; if(strpos($s,$old)!==false && strpos($s,'finish_standard')===false){$s=str_replace($old,$old."\n    'finish_standard' => 'Standard finishing',",$s); save($p,$s,'en key');} else echo 'en already/old missing' ."\n";
 three_opts('dashboard/listing-form.php',"(\$finishing ?? 'unknown')","<?= e(__('finish_standard')) ?>");
 three_opts('dashboard/units.php',"(\$unit['finishing'] ?? 'unknown')","<?= e(__('finish_standard')) ?>");
 three_opts('admin/units.php',"(\$finishing ?? 'unknown')","<?= e(t('finish_standard', 'تشطيب عادي')) ?>");
 $p='dashboard/listing-edit.php'; $s=file_get_contents(__DIR__.'/'.$p); if(strpos($s,"['unknown','none','semi','full','lux']")!==false){$s=str_replace("['unknown','none','semi','full','lux']","['semi','standard','lux']",$s); save($p,$s,'array 3');} else echo 'listing-edit array already/old missing' ."\n";
 echo 'DONE finishing' ."\n";
}
