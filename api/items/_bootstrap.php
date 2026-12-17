<?php
/**
 * Shared helpers for every endpoint in api/items.
 * Include it, then call bootstrap('GET') or bootstrap('POST') first.
 */
declare(strict_types=1);

ini_set('display_errors', '0');

// Must match api/auth/login.php and api/auth/logout.php
const SESSION_NAME = 'PHONESHOPSESSID';
const ALLOWED_ORIGINS = [
    'http://localhost:8100',
    'http://localhost',
    'https://localhost',
    'capacitor://localhost',
];

const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

const PROJECT_ROOT = __DIR__ . '/../..';
const UPLOAD_DIR   = PROJECT_ROOT . '/uploads';

const ITEM_COLUMNS = 'item_id, item_name, category, quantity, unit_price, date_received, image_path';

function respond(int $status, bool $success, string $message, ?array $data = null): void
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => $data],
        JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Headers, CORS, method check and session check. */
function bootstrap(string $allowedMethod): void
{
    set_exception_handler(function (Throwable $e): void {
        error_log((string) $e);
        $message = $e instanceof PDOException
            ? 'Database error. Please try again later.'
            : 'Server error. Please try again later.';
        respond(500, false, $message);
    });

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Origin');

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        if (!in_array($origin, ALLOWED_ORIGINS, true)) {
            respond(403, false, 'Origin not allowed.');
        }
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header("Access-Control-Allow-Methods: $allowedMethod, OPTIONS");
        header('Access-Control-Allow-Headers: Content-Type');
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if ($method !== $allowedMethod) {
        header("Allow: $allowedMethod, OPTIONS");
        respond(405, false, "Method not allowed. Use $allowedMethod.");
    }

    requireLogin();
}

function requireLogin(): void
{
    $unauthorised = 'Unauthorised. Please log in.';
    if (!isset($_COOKIE[SESSION_NAME]) || !is_string($_COOKIE[SESSION_NAME])) {
        respond(401, false, $unauthorised);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttps(),
        'httponly' => true,
        'samesite' => isHttps() ? 'None' : 'Lax',
    ]);

    if (!session_start(['read_and_close' => true]) || ($_SESSION['logged_in'] ?? false) !== true) {
        respond(401, false, $unauthorised);
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Uses config/database.php once it has code in it (it should `return` a PDO object).
    $configFile = PROJECT_ROOT . '/config/database.php';
    if (is_file($configFile) && filesize($configFile) > 0) {
        $configured = require $configFile;
        if (!$configured instanceof PDO) {
            throw new RuntimeException('config/database.php must return a PDO object.');
        }
        $pdo = $configured;
    } else {
        // Until then: XAMPP defaults.
        $pdo = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=phone_accessories_shop;charset=utf8mb4',
            'root',
            ''
        );
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    return $pdo;
}

function parseId($value): int
{
    $id = is_int($value) || is_string($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
        : false;
    if ($id === false) {
        respond(400, false, 'A valid item ID is required.');
    }
    return $id;
}

function isValidDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value && (int) $date->format('Y') >= 1000;
}

function textInput(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

/** Stop early if PHP discarded the whole request body for being too large. */
function ensureBodyNotTooLarge(): void
{
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') === 0) {
        respond(413, false, 'Upload is too large or malformed. Maximum image size is 5 MB.');
    }
}

/** Validated item fields from $_POST (used by create and update). */
function validatedItemFields(): array
{
    $name     = textInput($_POST, 'item_name');
    $category = textInput($_POST, 'category');
    $quantity = textInput($_POST, 'quantity');
    $price    = textInput($_POST, 'unit_price');
    $date     = textInput($_POST, 'date_received');

    $errors = [];
    if ($name === '' || !preg_match('/^.{1,150}$/us', $name)) {
        $errors['item_name'] = 'Item name is required (maximum 150 characters).';
    }
    if ($category === '' || !preg_match('/^.{1,100}$/us', $category)) {
        $errors['category'] = 'Category is required (maximum 100 characters).';
    }
    if (!preg_match('/^\d{1,10}$/D', $quantity) || (int) $quantity > 2147483647) {
        $errors['quantity'] = 'Quantity must be a whole number, 0 or more.';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
        $errors['unit_price'] = 'Unit price must be a number, 0 or more, with up to 2 decimal places.';
    }
    if (!isValidDate($date)) {
        $errors['date_received'] = 'Date received must be a valid date in YYYY-MM-DD format.';
    }
    if ($errors) {
        respond(422, false, 'Validation failed.', ['errors' => $errors]);
    }

    return [
        'item_name'     => $name,
        'category'      => $category,
        'quantity'      => (int) $quantity,
        'unit_price'    => $price,
        'date_received' => $date,
    ];
}

function hasUpload(string $field): bool
{
    return isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? null) !== UPLOAD_ERR_NO_FILE;
}

/** Validates and stores the uploaded image. Returns the path saved in the database. */
function saveUploadedImage(string $field): string
{
    $file = $_FILES[$field];
    $error = $file['error'];
    if (!is_int($error)) {
        respond(400, false, 'Upload one image only.');
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        respond(413, false, 'Image is too large. Maximum size is 5 MB.');
    }
    if ($error === UPLOAD_ERR_PARTIAL) {
        respond(400, false, 'Image upload was interrupted. Please try again.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload failed with PHP error code $error");
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        respond(400, false, 'Invalid file upload.');
    }
    if (filesize($file['tmp_name']) > MAX_IMAGE_BYTES) {
        respond(413, false, 'Image is too large. Maximum size is 5 MB.');
    }

    // Check the real file contents. The client's filename and type are not trusted.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        respond(415, false, 'Invalid image. Allowed types: JPG, PNG, GIF, WEBP.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Could not create uploads folder.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not save image. Check that uploads/ is writable.');
    }
    return 'uploads/' . $name;
}

/** Deletes an image file, unless another item still uses it. */
function deleteImageIfUnused(?string $path): void
{
    if ($path === null || !preg_match('#^uploads/[A-Za-z0-9][A-Za-z0-9._-]*$#D', $path)) {
        return;
    }
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM inventory WHERE image_path = ?');
        $stmt->execute([$path]);
        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }
    } catch (PDOException $e) {
        error_log((string) $e);
        return;
    }
    $full = PROJECT_ROOT . '/' . $path;
    if (is_file($full) && !@unlink($full)) {
        error_log("Could not delete image: $full");
    }
}

function findItem(int $id): array
{
    $stmt = db()->prepare('SELECT ' . ITEM_COLUMNS . ' FROM inventory WHERE item_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        respond(404, false, 'Item not found.');
    }
    return $row;
}

/** Shapes a database row for JSON and adds the full image URL for the app. */
function formatItem(array $row): array
{
    $url = null;
    if (!empty($row['image_path'])) {
        $base = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), 3);
        $base = rtrim(str_replace('\\', '/', $base), '/');
        $url = (isHttps() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
            . $base . '/' . $row['image_path'];
    }
    return [
        'item_id'       => (int) $row['item_id'],
        'item_name'     => $row['item_name'],
        'category'      => $row['category'],
        'quantity'      => (int) $row['quantity'],
        'unit_price'    => (float) $row['unit_price'],
        'date_received' => $row['date_received'],
        'image_path'    => $row['image_path'],
        'image_url'     => $url,
    ];
}

function respondWithList(array $rows, string $message, string $emptyMessage): void
{
    $items = array_map('formatItem', $rows);
    respond(200, true, $items ? $message : $emptyMessage, ['count' => count($items), 'items' => $items]);
}
