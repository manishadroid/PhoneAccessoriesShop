<?php
// POST (application/json): { "item_id": 1 }
// The confirmation popup is shown by the app before it calls this endpoint.
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('POST');

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    respond(415, false, 'Content-Type must be application/json.');
}
$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, false, 'Invalid JSON body.');
}

$id = parseId($input['item_id'] ?? null);
$item = findItem($id);

$stmt = db()->prepare('DELETE FROM inventory WHERE item_id = ?');
$stmt->execute([$id]);
if ($stmt->rowCount() === 0) {
    respond(404, false, 'Item not found.');
}

deleteImageIfUnused($item['image_path']);

respond(200, true, 'Item deleted successfully.', ['item_id' => $id]);
