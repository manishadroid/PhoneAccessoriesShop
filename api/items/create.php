<?php
// POST (multipart/form-data): item_name, category, quantity, unit_price, date_received, image
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('POST');
ensureBodyNotTooLarge();

$fields = validatedItemFields();
if (!hasUpload('image')) {
    respond(422, false, 'Validation failed.', ['errors' => ['image' => 'Item image is required.']]);
}

$pdo = db(); // connect before saving the file, so a DB outage leaves no orphan image
$imagePath = saveUploadedImage('image');

try {
    $stmt = $pdo->prepare(
        'INSERT INTO inventory (item_name, category, quantity, unit_price, date_received, image_path)
         VALUES (:item_name, :category, :quantity, :unit_price, :date_received, :image_path)'
    );
    $stmt->execute($fields + ['image_path' => $imagePath]);
    $id = (int) $pdo->lastInsertId();
} catch (Throwable $e) {
    @unlink(PROJECT_ROOT . '/' . $imagePath);
    throw $e;
}

respond(201, true, 'Item created successfully.', ['item' => formatItem(findItem($id))]);
