<?php
header('Content-Type:text/plain; charset=utf-8');
$f = 'listing.php';
$src = str_replace("\r\n", "\n", file_get_contents($f));
$old = <<<'OLD'
        if ((float)$row['price'] > 0 && (float)$row['area_sqm'] > 0 && !empty($row['area_id']) && !empty($row['property_type_id'])) {
            $myPpm = (float)$row['price'] / (float)$row['area_sqm'];
            $c = $pdo->prepare("SELECT l.price/p.area_sqm AS ppm FROM listings l JOIN properties p ON p.id=l.property_id WHERE l.status='published' AND l.is_featured=0 AND l.price>0 AND p.area_sqm>0 AND p.area_id=? AND p.property_type_id=? AND l.deal_type=? AND l.id<>?");
            $c->execute([(int)$row['area_id'], (int)$row['property_type_id'], $row['deal_type'], $id]);
            $ppms = $c->fetchAll(PDO::FETCH_COLUMN);
            $compCount = count($ppms);
            if ($compCount >= 2) {
                $compAvg = array_sum($ppms) / $compCount;
                $compMin = min($ppms);
                $compMax = max($ppms);
            }
        }
OLD;
$new = <<<'NEW'
        if ((float)$row['price'] > 0 && (float)$row['area_sqm'] > 0) {
            $myPpm = (float)$row['price'] / (float)$row['area_sqm'];
            if (!empty($row['area_id']) && !empty($row['property_type_id'])) {
                $c = $pdo->prepare("SELECT l.price/p.area_sqm AS ppm FROM listings l JOIN properties p ON p.id=l.property_id WHERE l.status='published' AND l.is_featured=0 AND l.price>0 AND p.area_sqm>0 AND p.area_id=? AND p.property_type_id=? AND l.deal_type=? AND l.id<>?");
                $c->execute([(int)$row['area_id'], (int)$row['property_type_id'], $row['deal_type'], $id]);
                $ppms = $c->fetchAll(PDO::FETCH_COLUMN);
                $compCount = count($ppms);
                if ($compCount >= 2) {
                    $compAvg = array_sum($ppms) / $compCount;
                    $compMin = min($ppms);
                    $compMax = max($ppms);
                }
            }
        }
NEW;
$src = str_replace($old, $new, $src, $c);
file_put_contents($f, $src);
echo "replaced=$c\nDONE patch12\n";
