<?php
// GET read.php -> all items | GET read.php?id=1 -> one item
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('GET');

if (isset($_GET['id'])) {
    $item = findItem(parseId($_GET['id']));
    respond(200, true, 'Item retrieved successfully.', ['item' => formatItem($item)]);
}

$rows = db()->query('SELECT ' . ITEM_COLUMNS . ' FROM inventory ORDER BY item_id DESC')->fetchAll();
respondWithList($rows, 'Items retrieved successfully.', 'No items in inventory.');
