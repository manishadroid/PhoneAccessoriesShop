<?php
// GET filter.php?start_date=2026-12-01&end_date=2026-12-15 (both dates inclusive)
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

bootstrap('GET');

$start = textInput($_GET, 'start_date');
$end   = textInput($_GET, 'end_date');

if ($start === '' || $end === '') {
    respond(400, false, 'Both start date and end date are required.');
}
if (!isValidDate($start) || !isValidDate($end)) {
    respond(400, false, 'Dates must be valid and in YYYY-MM-DD format.');
}
if ($end < $start) {
    respond(400, false, 'End date cannot be earlier than start date.');
}

$stmt = db()->prepare(
    'SELECT ' . ITEM_COLUMNS . ' FROM inventory
     WHERE date_received BETWEEN :start_date AND :end_date
     ORDER BY date_received ASC, item_id ASC'
);
$stmt->execute(['start_date' => $start, 'end_date' => $end]);

respondWithList($stmt->fetchAll(), 'Filter completed.', 'No items found in this date range.');
