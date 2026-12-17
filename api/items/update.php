<?php
// POST (multipart/form-data): item_id, item_name, category, quantity, unit_price, date_received
// image is optional: leave it out to keep the current image.
// POST is used because PHP does not parse multipart uploads on PUT.
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('POST');
ensureBodyNotTooLarge();

$id = parseId($_POST['item_id'] ?? null);
$fields = validatedItemFields();
$existing = findItem($id);

$oldPath = $existing['image_path'];
$newPath = hasUpload('image') ? saveUploadedImage('image') : null;

try {
    $stmt = db()->prepare(
        'UPDATE inventory
         SET item_name = :item_name, category = :category, quantity = :quantity,
             unit_price = :unit_price, date_received = :date_received, image_path = :image_path
         WHERE item_id = :item_id'
    );
    $stmt->execute($fields + ['image_path' => $newPath ?? $oldPath, 'item_id' => $id]);
} catch (Throwable $e) {
    if ($newPath !== null) {
        @unlink(PROJECT_ROOT . '/' . $newPath);
    }
    throw $e;
}

// Remove the old file only after the database points to the new one
if ($newPath !== null) {
    deleteImageIfUnused($oldPath);
}

respond(200, true, 'Item updated successfully.', ['item' => formatItem(findItem($id))]);
