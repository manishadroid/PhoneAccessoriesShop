<?php

declare(strict_types=1);

final class ShopUploadException extends RuntimeException {}

function shopSaveImage(?array $file): string
{
    $maxBytes = 5 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!is_int($error)) {
        throw new ShopUploadException('Upload one image only.', 400);
    }
    switch ($error) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new ShopUploadException('Item image is required.', 422);
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new ShopUploadException('Image is too large. Maximum size is 5 MB.', 413);
        case UPLOAD_ERR_PARTIAL:
            throw new ShopUploadException('Image upload was interrupted. Please try again.', 400);
        default:
            error_log("Upload failed with PHP error code $error");
            throw new ShopUploadException('Could not upload image. Please try again later.', 500);
    }

    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        throw new ShopUploadException('Invalid file upload.', 400);
    }
    if (filesize($tmp) > $maxBytes) {
        throw new ShopUploadException('Image is too large. Maximum size is 5 MB.', 413);
    }


    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset($allowed[$mime]) || @getimagesize($tmp) === false) {
        throw new ShopUploadException('Invalid image. Allowed types: JPG, PNG, GIF, WEBP.', 415);
    }

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        error_log("Could not create $dir");
        throw new ShopUploadException('Could not save image. Please try again later.', 500);
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, "$dir/$name")) {
        error_log("Could not move upload into $dir");
        throw new ShopUploadException('Could not save image. Please try again later.', 500);
    }
    return "uploads/$name";
}