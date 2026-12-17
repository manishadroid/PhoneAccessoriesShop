<?php
// GET search.php?q=cable -> items whose name contains "cable"
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('GET');

$term = textInput($_GET, 'q');
if ($term === '') {
    respond(400, false, 'Please enter a search term.');
}
if (!preg_match('/^.{1,150}$/us', $term)) {
    respond(400, false, 'Search term is invalid or too long (maximum 150 characters).');
}

// Treat % and _ typed by the user as normal characters
$escaped = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);

$stmt = db()->prepare(
    'SELECT ' . ITEM_COLUMNS . " FROM inventory
     WHERE item_name LIKE :term ESCAPE '!'
     ORDER BY item_name ASC"
);
$stmt->execute(['term' => '%' . $escaped . '%']);

respondWithList($stmt->fetchAll(), 'Search completed.', 'No items found.');
