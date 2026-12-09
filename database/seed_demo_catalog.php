<?php
// Add a repeatable, fictional Halukay catalog to the local MySQL database.
// Run from a terminal with: php database/seed_demo_catalog.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/init.php';

$items = [
    ['Women','Tops','Boxy cotton stripe tee','Lightweight cotton with a relaxed, boxy fit.','M','Navy / ivory','Good',240,180,true,2],
    ['Women','Tops','Linen blend button blouse','Easy drape with a small repaired stitch near the hem.','S','Natural','Fair',290,220,true,4],
    ['Women','Tops','Ribbed mock neck top','Soft stretch rib knit; gently worn with no visible flaws.','M','Black','Like new',260,200,true,5],
    ['Women','Tops','Sleeveless cotton popover','Breathable popover with shell buttons and a curved hem.','L','White','Good',220,null,false,7],
    ['Women','Jackets','Cropped utility jacket','Midweight cotton twill with four pockets and light cuff wear.','M','Olive','Good',620,500,true,3],
    ['Women','Jackets','Classic wool blend blazer','Structured single-button blazer; lining is clean and intact.','S','Charcoal','Like new',780,null,false,6],
    ['Women','Bottoms','Straight leg vintage jeans','High-rise denim with a broken-in feel and natural fading.','28','Mid blue','Good',540,450,true,8],
    ['Women','Bottoms','Pleated wide leg trousers','Fluid pleated trousers with a comfortable elastic back waist.','M','Black','Good',420,340,true,10],
    ['Women','Bottoms','Cotton wrap midi skirt','Wrap fastening with a hidden inside button; no stains.','S','Rust','Like new',390,null,false,12],
    ['Women','Dresses','Ditsy floral midi dress','Lightweight woven dress with short sleeves and a tie waist.','S','Blue floral','Good',520,420,true,1],
    ['Women','Dresses','Minimal slip dress','Smooth satin finish with adjustable straps and a tiny snag at the back.','M','Champagne','Fair',360,280,true,15],
    ['Women','Shoes','Leather penny loafers','Polished leather upper with light sole wear; freshly cleaned.','EU 38','Dark brown','Good',690,null,false,16],
    ['Women','Bags','Small leather shoulder bag','Compact zip-top bag with an adjustable strap and light corner wear.','One size','Black','Good',740,600,true,18],
    ['Women','Accessories','Silk touch printed scarf','Square scarf with a soft drape and neatly rolled edges.','One size','Blue / cream','Like new',180,null,false,20],

    ['Men','Tops','Heavyweight pocket tee','Dense cotton jersey with a relaxed shoulder and one chest pocket.','L','Ecru','Good',260,200,true,2],
    ['Men','Tops','Oxford button down shirt','Classic cotton Oxford; collar is crisp and buttons are complete.','M','Pale blue','Like new',390,null,false,4],
    ['Men','Tops','Vintage college sweatshirt','Soft fleece interior with subtle fading and no cracking on the print.','XL','Heather gray','Good',480,380,true,6],
    ['Men','Jackets','Indigo denim trucker jacket','Rigid denim with a relaxed fit and natural fading at the seams.','M','Indigo','Good',680,550,true,3],
    ['Men','Jackets','Lightweight coach jacket','Snap front, drawcord hem and a smooth water resistant shell.','L','Black','Like new',590,null,false,9],
    ['Men','Bottoms','Cotton chino trousers','Straight cut chinos with a small mark inside the waistband only.','32','Stone','Fair',340,260,true,11],
    ['Men','Bottoms','Corduroy straight pants','Soft wale corduroy with a comfortable mid rise and clean hems.','30','Chestnut','Good',430,350,true,13],
    ['Men','Bottoms','Relaxed denim shorts','Above-knee shorts with a raw edge and gently worn denim.','M','Washed black','Good',280,null,false,17],
    ['Men','Shoes','Canvas low top sneakers','Classic canvas pair with clean uppers and light outsole wear.','EU 42','Off white','Good',450,360,true,19],
    ['Men','Shoes','Suede desert boots','Soft suede chukka boots; small scuff on the left toe is pictured.','EU 41','Sand','Fair',620,500,true,21],
    ['Men','Accessories','Leather belt with brass buckle','Full grain leather with gentle creasing and a solid brass buckle.','34 in','Dark brown','Good',320,null,false,23],
    ['Men','Bags','Canvas day pack','Roomy zip top day pack with a padded sleeve and clean lining.','One size','Forest green','Good',520,420,true,25],

    ['Kids','Tops','Striped long sleeve tee','Soft cotton jersey with a small, barely visible wash fade.','5-6Y','Blue / white','Good',150,null,false,2],
    ['Kids','Tops','Animal print sweatshirt','Warm fleece sweatshirt with ribbed cuffs and no loose seams.','7-8Y','Mustard','Like new',230,null,false,5],
    ['Kids','Jackets','Lightweight hooded windbreaker','Packable zip jacket with working pockets and a clean hood lining.','6-7Y','Red','Good',290,220,true,7],
    ['Kids','Bottoms','Denim pull on shorts','Elastic waist shorts with a soft denim feel and usable pockets.','4-5Y','Mid blue','Good',180,null,false,9],
    ['Kids','Bottoms','Cotton overall shorts','Adjustable straps and metal buckles; light fade at the knees.','5-6Y','Indigo','Fair',210,160,true,12],
    ['Kids','Dresses','Cotton gingham play dress','Easy pullover dress with pockets and a softly gathered skirt.','6-7Y','Red gingham','Like new',260,null,false,14],
    ['Kids','Shoes','Canvas strap sneakers','Easy hook and loop fastening; soles show light playground wear.','EU 29','White / navy','Good',240,180,true,18],
    ['Kids','Accessories','Knitted beanie','Soft rib knit with a fold over cuff; freshly washed.','One size','Oatmeal','Like new',120,null,false,22],

    ['Unisex','Tops','Relaxed graphic tee','Soft cotton tee with a small screen print and light wash wear.','L','Washed black','Good',250,190,true,1],
    ['Unisex','Tops','Vintage flannel overshirt','Brushed cotton with a roomy fit; one spare button included.','XL','Red / navy','Good',380,300,true,4],
    ['Unisex','Jackets','Quilted liner jacket','Light layer with diamond quilting, snap front and clean pockets.','L','Olive','Like new',720,null,false,8],
    ['Unisex','Bottoms','Relaxed carpenter pants','Cotton canvas with utility pockets and soft fading at the knees.','32','Khaki','Good',460,370,true,10],
    ['Unisex','Shoes','Retro running sneakers','Neutral everyday pair with intact laces and moderate sole wear.','EU 40','Gray / white','Good',560,450,true,16],
    ['Unisex','Bags','Canvas market tote','Sturdy cotton canvas with an inner slip pocket and reinforced handles.','One size','Natural / black','Like new',220,null,false,20],
];

$pdo = db();
$sellerQuery = $pdo->prepare("select user_id from user where email=? and role='Seller' limit 1");
$sellerQuery->execute(['seller@halukay.test']);
$sellerId = $sellerQuery->fetchColumn();
if (!$sellerId) {
    fwrite(STDERR, "Demo seller seller@halukay.test was not found. Import the project seed accounts first.\n");
    exit(1);
}

$categoryRows = $pdo->query('select category_id, category_name from category')->fetchAll(PDO::FETCH_KEY_PAIR);
$categoryIds = [];
foreach ($categoryRows as $categoryId => $categoryName) $categoryIds[$categoryName] = (int) $categoryId;
$existingQuery = $pdo->prepare('select product_id from product where seller_id=? and product_name=? limit 1');
$insertQuery = $pdo->prepare('insert into product (seller_id,category_id,product_name,description,department,size,color,item_condition,price,min_offer_price,allow_bargain,auto_markdown,arrival_date) values (?,?,?,?,?,?,?,?,?,?,?,false,?)');
$photoRows = [['product_id','product_name','department','category','suggested_photo_filename','photo_notes']];
$added = 0;
$skipped = 0;

$pdo->beginTransaction();
try {
    foreach ($items as [$department,$category,$name,$description,$size,$color,$condition,$price,$minOffer,$bargain,$daysAgo]) {
        if (!isset($categoryIds[$category])) throw new RuntimeException("Missing category: $category");
        $existingQuery->execute([$sellerId,$name]);
        $productId = $existingQuery->fetchColumn();
        if (!$productId) {
            $arrival = (new DateTimeImmutable('today'))->modify('-' . (int) $daysAgo . ' days')->format('Y-m-d');
            $insertQuery->execute([$sellerId,$categoryIds[$category],$name,$description,$department,$size,$color,$condition,$price,$minOffer,$bargain ? 1 : 0,$arrival]);
            $productId = (int) $pdo->lastInsertId();
            $added++;
        } else {
            $skipped++;
        }
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $photoRows[] = [$productId,$name,$department,$category,'halukay-' . $slug . '.jpg','One item only; front view; portrait crop; plain background; show wear honestly.'];
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Demo catalog was not added: ' . $error->getMessage() . "\n");
    exit(1);
}

$manifestPath = __DIR__ . '/demo_catalog_photos.csv';
$manifest = fopen($manifestPath, 'wb');
if ($manifest) {
    fwrite($manifest, "\xEF\xBB\xBF");
    foreach ($photoRows as $row) fputcsv($manifest, $row);
    fclose($manifest);
} else {
    fwrite(STDERR, "Listings were added, but the photo checklist could not be written.\n");
}

printf("Demo catalog complete: %d added, %d already present, %d total.\n", $added, $skipped, count($items));
printf("Seller: seller@halukay.test | Photo checklist: %s\n", $manifestPath);
printf("No photos were attached. Add them later from My shop > Edit listing.\n");
