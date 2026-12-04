<?php
header('Content-Type:text/plain; charset=utf-8');
foreach(['dashboard/listing-form.php','dashboard/units.php'] as $f){$p=__DIR__.'/'.$f; $s=file_get_contents($p); $old="<?= e(__('finish_standard')) ?>"; if(strpos($s,$old)!==false){$s=str_replace($old,"<?= e(t('finish_standard')) ?>",$s); file_put_contents($p,$s); echo 'FIXED '.$f."\n";} else echo 'NO MATCH '.$f."\n";}
foreach(['dashboard/listing-form.php','dashboard/units.php','admin/units.php'] as $f){$s=file_get_contents(__DIR__.'/'.$f); echo $f.' options: semi='.substr_count($s,'value="semi"').' standard='.substr_count($s,'value="standard"').' lux='.substr_count($s,'value="lux"')."\n";}
