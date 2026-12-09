<?php
// Match local uploads to demo listings by normalized product title and add image rows once.
// Run from a terminal with: php database/attach_demo_catalog_photos.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/init.php';

$uploadRoot = realpath(__DIR__ . '/../uploads');
$csvPath = __DIR__ . '/demo_catalog_photos.csv';
if (!$uploadRoot || !is_file($csvPath)) {
    fwrite(STDERR, "Uploads folder or demo photo checklist was not found.\n");
    exit(1);
}

$normalize = static function ($value) {
    return strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $value));
};

$filesByTitle = [];
$allowedExtensions = ['jpg','jpeg','png','webp'];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadRoot, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) continue;
    $extension = strtolower($file->getExtension());
    if (!in_array($extension, $allowedExtensions, true)) continue;
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($uploadRoot) + 1));
    $filesByTitle[$normalize($file->getBasename('.' . $file->getExtension()))][] = $relative;
}

$handle = fopen($csvPath, 'rb');
if (!$handle) {
    fwrite(STDERR, "Could not read the demo photo checklist.\n");
    exit(1);
}
$headers = fgetcsv($handle);
if (!$headers) {
    fclose($handle);
    fwrite(STDERR, "The demo photo checklist is empty.\n");
    exit(1);
}
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
$rows = [];
while (($values = fgetcsv($handle)) !== false) {
    if (count($values) === count($headers)) $rows[] = array_combine($headers, $values);
}
fclose($handle);

$pdo = db();
$productCheck = $pdo->prepare('select product_id from product where product_id=? and product_name=?');
$imageCheck = $pdo->prepare('select image_id from product_image where product_id=? limit 1');
$imageInsert = $pdo->prepare('insert into product_image (product_id,img_url) values (?,?)');
$attached = 0;
$alreadyHadPhoto = 0;
$notMatched = [];
$ambiguous = [];

$pdo->beginTransaction();
try {
    foreach ($rows as $row) {
        $productId = ctype_digit($row['product_id'] ?? '') ? (int) $row['product_id'] : 0;
        $productName = $row['product_name'] ?? '';
        $productCheck->execute([$productId, $productName]);
        if (!$productCheck->fetchColumn()) throw new RuntimeException("Listing verification failed for photo checklist row: $productName");

        $matches = $filesByTitle[$normalize($productName)] ?? [];
        if (count($matches) === 0) {
            $notMatched[] = $productName;
            continue;
        }
        if (count($matches) > 1) {
            $ambiguous[] = $productName;
            continue;
        }

        $imageCheck->execute([$productId]);
        if ($imageCheck->fetchColumn()) {
            $alreadyHadPhoto++;
            continue;
        }

        $relativePath = 'uploads/' . $matches[0];
        $imagePath = $uploadRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $matches[0]);
        $imageInfo = @getimagesize($imagePath);
        if (!$imageInfo || !in_array($imageInfo['mime'] ?? '', ['image/jpeg','image/png','image/webp'], true)) {
            throw new RuntimeException("Invalid image file for $productName: $relativePath");
        }

        $imageInsert->execute([$productId, $relativePath]);
        $attached++;
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'No image rows were attached: ' . $error->getMessage() . "\n");
    exit(1);
}

printf("Photo linking complete: %d attached, %d already had photos, %d unmatched, %d ambiguous.\n", $attached, $alreadyHadPhoto, count($notMatched), count($ambiguous));
foreach ($notMatched as $name) fwrite(STDOUT, "No matching file: $name\n");
foreach ($ambiguous as $name) fwrite(STDOUT, "More than one matching file: $name\n");
