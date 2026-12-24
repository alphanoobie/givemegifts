<?php

const IMAGE_MAX_BYTES = 3 * 1024 * 1024;
const IMAGE_MAX_PIXELS = 24000000;
const IMAGE_NAME_PATTERN = '/^[0-9a-f]{32}\.(jpg|png|webp)$/D';
const IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function uploadsDir(): string
{
    $dir = __DIR__ . '/../public/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function postTooLarge(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    ;

    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $max = ini_parse_quantity((string) ini_get('post_max_size'));
    return $length > 0 && $max > 0 && $length > $max;
}

function validateImageUpload(?array $file): array
{

    $fail = static fn(string $message): array => ['error' => $message, 'upload' => null];

    if ($file === null) {
        return ['error' => null, 'upload' => null];
    }

    if (!is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
        return $fail('The image upload was not valid');

    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['error' => null, 'upload' => null];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return $fail('The image is too large (max 3 MB)');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $fail('The image could not be uploaded please try again.');
    }

    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return $fail('The image upload was not valid');
    }

    $size = filesize($tmp);
    if ($size === false || $size === 0) {
        return $fail('The image file is empty.');
    }

    if ($size > IMAGE_MAX_BYTES) {
        return $fail('The image is too large(max 3MB).');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset(IMAGE_TYPES[$mime])) {
        return $fail('Only JPEG, PNG and WebP images are allowed.');
    }

    $info = @getimagesize($tmp);

    if ($info === false || ($info['mime'] ?? '') !== $mime) {
        return $fail('The file is not a valid image.');
    }

    [$width, $height] = $info;
    if ($width < 1 || $height < 1 || $width * $height > IMAGE_MAX_PIXELS) {
        return $fail('The image dimensions are too large (max 24 megapixels).');
    }

    return ['error' => null, 'upload' => ['tmp' => $tmp, 'ext' => IMAGE_TYPES[$mime]]];
}

function saveUploadedImage(array $upload): ?string
{
    ini_set('memory_limit', '256m');

    $ext = $upload['ext'];
    $img = match ($ext) {
        'jpg' => @imagecreatefromjpeg($upload['tmp']),
        'png' => @imagecreatefrompng($upload['tmp']),
        'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($upload['tmp']) : false
    };
    if ($img === false) {
        return null;
    }
    // Phones store rotation in EXIF, and re-encoding discards EXIF, so apply the rotation first
    if ($ext === 'jpg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($upload['tmp']);
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($angle !== 0) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated !== false) {
                $img = $rotated;
            }
        }
    }

    if ($ext !== 'jpg') {                              // keep transparency
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $path = uploadsDir() . '/' . $name;

    $ok = match ($ext) {
        'jpg' => imagejpeg($img, $path, 85),
        'png' => imagepng($img, $path, 6),
        'webp' => imagewebp($img, $path, 85),
    };

    return $ok ? $name : null;
}

function deleteStoredImage(?string $name): void
{
    if ($name !== null && preg_match(IMAGE_NAME_PATTERN, $name)) {
        @unlink(uploadsDir() . '/' . $name);
    }
}

// The URL to print, or null. The pattern check means a bad value in the database can never inject a path.
function imageUrl(?string $name): ?string
{
    return ($name !== null && preg_match(IMAGE_NAME_PATTERN, $name)) ? '/uploads/' . $name : null;
}