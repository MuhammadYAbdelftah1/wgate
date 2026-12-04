<?php
header('Content-Type:text/plain; charset=utf-8');
function wput($f,$s){if(file_put_contents(__DIR__.'/'.$f,$s)===false){echo 'WRITE FAIL '.$f."\n";return false;}echo 'SAVED '.$f."\n";return true;}
$ar=['reset_filters'=>'إعادة تعيين الفلاتر','price_from'=>'السعر من','price_to'=>'السعر إلى','area_from'=>'المساحة من (م²)','area_to'=>'المساحة إلى (م²)','rooms_min'=>'الغرف (حد أدنى)','baths_min'=>'الحمامات (حد أدنى)','floor_no'=>'الدور','furnishing'=>'التأثيث','furnished'=>'مفروش','unfurnished'=>'غير مفروش','elevator'=>'أسانسير','featured_only'=>'المميزة فقط','sort_by'=>'الترتيب','sort_newest'=>'الأحدث','sort_price_asc'=>'السعر: من الأقل للأعلى','sort_price_desc'=>'السعر: من الأعلى للأقل','sort_area_desc'=>'المساحة الأكبر','reception'=>'ريسبشن','reception_pieces'=>'عدد قطع الريسبشن','reception_pieces_label'=>'ريسبشن: %d قطعة','no_results_title'=>'لا توجد نتائج مطابقة','no_results_text'=>'جرّب توسيع نطاق البحث أو إعادة تعيين الفلاتر.','filters_title'=>'الفلاتر','frontage'=>'الواجهة','meters'=>'متر','not_specified'=>'غير محدد','all'=>'الكل','map_view'=>'خريطة','list_view'=>'قائمة'];
$en=['reset_filters'=>'Reset filters','price_from'=>'Price from','price_to'=>'Price to','area_from'=>'Area from (m²)','area_to'=>'Area to (m²)','rooms_min'=>'Rooms (min)','baths_min'=>'Baths (min)','floor_no'=>'Floor','furnishing'=>'Furnishing','furnished'=>'Furnished','unfurnished'=>'Unfurnished','elevator'=>'Elevator','featured_only'=>'Featured only','sort_by'=>'Sort by','sort_newest'=>'Newest','sort_price_asc'=>'Price: low to high','sort_price_desc'=>'Price: high to low','sort_area_desc'=>'Largest area','reception'=>'Reception','reception_pieces'=>'Reception pieces','reception_pieces_label'=>'Reception: %d pieces','no_results_title'=>'No matching results','no_results_text'=>'Try widening your search or resetting the filters.','filters_title'=>'Filters','frontage'=>'Frontage','meters'=>'m','not_specified'=>'Not specified','all'=>'All','map_view'=>'Map','list_view'=>'List'];
foreach(['lang/ar.php'=>$ar,'lang/en.php'=>$en] as $file=>$keys){$s=file_get_contents(__DIR__.'/'.$file);$add='';foreach($keys as $k=>$v){if(strpos($s,"'".$k."'")===false)$add.="    '".$k."' => '".$v."',\n";}if($add!==''){$s2=preg_replace("/'finish_standard' => '[^']*',/","$0\n".$add,$s,1,$n);if($n){wput($file,$s2);echo $file.' keys added=' .count($keys)."\n";}else echo $file.' ANCHOR MISSING' ."\n";}else echo $file.' keys already present' ."\n";}
$fieldsAdd = <<<'HTML'
          <div class="field">
            <label class="lbl"><?= e(t('reception_pieces')) ?></label>
            <input class="input" type="number" name="reception_pieces" min="0" max="20" step="1" value="<?= e((string)($_POST['reception_pieces'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('frontage')) ?> (<?= e(t('meters')) ?>)</label>
            <input class="input" type="number" name="frontage_m" min="0" step="0.1" value="<?= e((string)($_POST['frontage_m'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('furnishing')) ?></label>
            <select name="is_furnished">
              <option value=""><?= e(t('not_specified')) ?></option>
              <option value="1" <?= (($_POST['is_furnished'] ?? '') === '1') ? 'selected' : '' ?>><?= e(t('furnished')) ?></option>
              <option value="0" <?= (($_POST['is_furnished'] ?? '') === '0') ? 'selected' : '' ?>><?= e(t('unfurnished')) ?></option>
            </select>
          </div>
HTML;
$fieldsEdit = <<<'HTML'
          <div class="field">
            <label class="lbl"><?= e(t('reception_pieces')) ?></label>
            <input class="input" type="number" name="reception_pieces" min="0" max="20" step="1" value="<?= e((string)($row['reception_pieces'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('frontage')) ?> (<?= e(t('meters')) ?>)</label>
            <input class="input" type="number" name="frontage_m" min="0" step="0.1" value="<?= e((string)($row['frontage_m'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('furnishing')) ?></label>
            <select name="is_furnished">
              <option value=""><?= e(t('not_specified')) ?></option>
              <option value="1" <?= ((string)($row['is_furnished'] ?? '') === '1') ? 'selected' : '' ?>><?= e(t('furnished')) ?></option>
              <option value="0" <?= ((string)($row['is_furnished'] ?? '') === '0') ? 'selected' : '' ?>><?= e(t('unfurnished')) ?></option>
            </select>
          </div>
HTML;
$vals = "\n            (\$_POST['reception_pieces'] ?? '') !== '' ? (int)\$_POST['reception_pieces'] : null,\n            (\$_POST['frontage_m'] ?? '') !== '' ? (float)\$_POST['frontage_m'] : null,\n            (\$_POST['is_furnished'] ?? '') !== '' ? (int)\$_POST['is_furnished'] : null,";
$p='dashboard/listing-form.php'; $s=file_get_contents(__DIR__.'/'.$p);
$s=preg_replace_callback('/INSERT INTO properties \(([^)]*)\)\s*VALUES \(([^)]*)\)/s',function($m){if(strpos($m[1],'reception_pieces')!==false)return $m[0];return 'INSERT INTO properties ('.$m[1].', reception_pieces, frontage_m, is_furnished) VALUES ('.$m[2].', ?, ?, ?)';},$s,1,$n); echo 'form insert cols='.$n."\n";
$s=preg_replace("/(\\\$_POST\['finishing'\] \?\? 'unknown',)/","$1".$vals,$s,1,$n2); echo 'form vals='.$n2."\n";
$s=preg_replace_callback('/(<option value="standard".*?<\/option>\s*<\/select>)/s',function($m)use($fieldsAdd){return $m[1]."\n".$fieldsAdd;},$s,1,$n3); echo 'form fields='.$n3."\n";
wput($p,$s);
$p='dashboard/listing-edit.php'; $s=file_get_contents(__DIR__.'/'.$p);
$s=str_replace('p.finishing, p.lat, p.lng','p.finishing, p.reception_pieces, p.frontage_m, p.is_furnished, p.lat, p.lng',$s,$n); echo 'edit select='.$n."\n";
$s=str_replace('finishing=?, lat=?, lng=? WHERE id=?','finishing=?, reception_pieces=?, frontage_m=?, is_furnished=?, lat=?, lng=? WHERE id=?',$s,$n); echo 'edit update='.$n."\n";
$s=preg_replace("/(\\\$_POST\['finishing'\] \?\? 'unknown',)/","$1".$vals,$s,1,$n); echo 'edit vals='.$n."\n";
$s=preg_replace_callback('/(<\?php endforeach; \?>\s*<\/select>)/',function($m)use($fieldsEdit){return $m[1]."\n".$fieldsEdit;},$s,1,$n); echo 'edit fields='.$n."\n";
wput($p,$s);
echo 'DONE patch3' ."\n";
