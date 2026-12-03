<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

if (!defined('CLINIC_GALLERY_MAX_FILE_SIZE')) {
    define('CLINIC_GALLERY_MAX_FILE_SIZE', max(
        1024,
        min(
            26214400,
            (int) cfg('CLINIC_GALLERY_MAX_FILE_SIZE', defined('MAX_UPLOAD_SIZE') ? MAX_UPLOAD_SIZE : 10485760)
        )
    ));
}
if (!defined('CLINIC_GALLERY_MAX_DIMENSION')) {
    define('CLINIC_GALLERY_MAX_DIMENSION', max(100, min(16000, (int) cfg('CLINIC_GALLERY_MAX_DIMENSION', 10000))));
}
if (!defined('CLINIC_GALLERY_MAX_PIXELS')) {
    define('CLINIC_GALLERY_MAX_PIXELS', max(100000, min(40000000, (int) cfg('CLINIC_GALLERY_MAX_PIXELS', 20000000))));
}

function clinicGalleryAdmin(): array {
    return requirePermission('manage_homepage_content');
}

function clinicGalleryStorageRoot(): string {
    return realpath(__DIR__ . '/../../uploads') ?: (__DIR__ . '/../../uploads');
}

function clinicGalleryIniBytes(string $setting): int {
    $value = trim((string) ini_get($setting));
    if ($value === '') return PHP_INT_MAX;
    $number = (float) $value;
    if ($number <= 0) return PHP_INT_MAX;
    $unit = strtolower(substr($value, -1));
    $multiplier = match ($unit) {
        'g' => 1024 * 1024 * 1024,
        'm' => 1024 * 1024,
        'k' => 1024,
        default => 1,
    };
    return (int) ($number * $multiplier);
}

function clinicGalleryEffectiveMaxUploadBytes(): int {
    return max(1024, min(
        CLINIC_GALLERY_MAX_FILE_SIZE,
        clinicGalleryIniBytes('upload_max_filesize'),
        max(1024, clinicGalleryIniBytes('post_max_size') - 262144)
    ));
}

function clinicGalleryUploadLimitMessage(): string {
    $megabytes = clinicGalleryEffectiveMaxUploadBytes() / (1024 * 1024);
    return 'Each image must not exceed the server upload limit of ' . rtrim(rtrim(number_format($megabytes, 2), '0'), '.') . ' MB.';
}

function clinicGalleryEnsureDirectory(string $directory): void {
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        error_log('Clinic gallery upload directory could not be created.');
        errorResponse('Gallery storage is temporarily unavailable.', 503);
    }
}

function clinicGallerySafePath(string $relativePath): ?string {
    if ($relativePath === '' || str_contains($relativePath, "\0") || str_contains($relativePath, '..')) {
        return null;
    }
    $prefix = 'clinic-gallery/';
    if (!str_starts_with($relativePath, $prefix)) {
        return null;
    }
    $root = realpath(clinicGalleryStorageRoot() . '/clinic-gallery');
    $path = realpath(clinicGalleryStorageRoot() . '/' . $relativePath);
    if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
        return null;
    }
    return $path;
}

function clinicGalleryPublicUrl(?string $relativePath): ?string {
    if (!$relativePath || clinicGallerySafePath($relativePath) === null) {
        return null;
    }
    return '/uploads/' . implode('/', array_map('rawurlencode', explode('/', $relativePath)));
}

function clinicGalleryFileInfo(array $file): array {
    if (!isset($file['error'], $file['tmp_name'], $file['size'], $file['name'])
        || (int) $file['error'] !== UPLOAD_ERR_OK
        || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new RuntimeException('An uploaded image could not be read.');
    }
    $size = (int) $file['size'];
    if ($size < 1 || $size > clinicGalleryEffectiveMaxUploadBytes()) {
        throw new RuntimeException(clinicGalleryUploadLimitMessage());
    }

    return clinicGalleryValidateImageFile(
        (string) $file['tmp_name'],
        (string) $file['name'],
        $size
    );
}

function clinicGalleryValidateImageFile(string $path, string $originalName, int $size): array {
    if ($size < 1 || $size > clinicGalleryEffectiveMaxUploadBytes()) {
        throw new RuntimeException(clinicGalleryUploadLimitMessage());
    }
    $image = @getimagesize($path);
    if (!is_array($image) || !isset($image[0], $image[1], $image['mime'])) {
        throw new RuntimeException('The uploaded file is not a valid image.');
    }
    $width = (int) $image[0];
    $height = (int) $image[1];
    if ($width < 1 || $height < 1
        || $width > CLINIC_GALLERY_MAX_DIMENSION
        || $height > CLINIC_GALLERY_MAX_DIMENSION
        || $width * $height > CLINIC_GALLERY_MAX_PIXELS) {
        throw new RuntimeException('Image dimensions exceed the supported limit.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('Image validation is unavailable on this server.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($path);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($detectedMime) || !isset($allowed[$detectedMime])
        || $image['mime'] !== $detectedMime) {
        throw new RuntimeException('Only valid JPEG, PNG, and WebP images are allowed.');
    }
    return [
        'mime_type' => $detectedMime,
        'extension' => $allowed[$detectedMime],
        'width' => $width,
        'height' => $height,
        'size' => $size,
        'original_filename' => mb_substr(basename($originalName), 0, 255),
    ];
}

function clinicGalleryStoreUpload(array $file): array {
    $info = clinicGalleryFileInfo($file);
    $relativeDirectory = 'clinic-gallery/' . date('Y') . '/' . date('m');
    $directory = clinicGalleryStorageRoot() . '/' . $relativeDirectory;
    clinicGalleryEnsureDirectory($directory);

    $name = bin2hex(random_bytes(16));
    $relativePath = $relativeDirectory . '/' . $name . '.' . $info['extension'];
    $target = $directory . '/' . $name . '.' . $info['extension'];
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        throw new RuntimeException('The image could not be saved to gallery storage.');
    }
    $thumbnailRelative = $relativeDirectory . '/' . $name . '-thumb.webp';
    $thumbnailTarget = $directory . '/' . $name . '-thumb.webp';
    try {
        if (!chmod($target, 0640)) {
            throw new RuntimeException('The image permissions could not be secured.');
        }
        if (!clinicGalleryCreateThumbnail($target, $thumbnailTarget, $info['mime_type'], $info['width'], $info['height'])) {
            $thumbnailRelative = $relativePath;
        }
    } catch (Throwable $e) {
        if (is_file($target)) unlink($target);
        if (is_file($thumbnailTarget)) unlink($thumbnailTarget);
        throw $e;
    }

    return $info + [
        'image_path' => $relativePath,
        'thumbnail_path' => $thumbnailRelative,
    ];
}

function clinicGalleryStoreLegacyDataUrl(string $dataUrl, string $filename): array {
    if (!preg_match('~^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=\r\n]+)$~', $dataUrl, $matches)) {
        throw new RuntimeException('Legacy photo does not contain supported Base64 image data.');
    }
    $bytes = base64_decode($matches[2], true);
    if ($bytes === false || strlen($bytes) > CLINIC_GALLERY_MAX_FILE_SIZE) {
        throw new RuntimeException('Legacy image is invalid or exceeds the size limit.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'clinic-gallery-');
    if ($tmp === false || file_put_contents($tmp, $bytes, LOCK_EX) !== strlen($bytes)) {
        if (is_string($tmp) && is_file($tmp)) unlink($tmp);
        throw new RuntimeException('Could not prepare the legacy image for validation.');
    }
    try {
        $info = clinicGalleryValidateImageFile($tmp, $filename, strlen($bytes));
        if ($matches[1] !== $info['mime_type']) {
            throw new RuntimeException('Legacy image MIME type does not match its content.');
        }
        $relativeDirectory = 'clinic-gallery/' . date('Y') . '/' . date('m');
        $directory = clinicGalleryStorageRoot() . '/' . $relativeDirectory;
        clinicGalleryEnsureDirectory($directory);
        $name = bin2hex(random_bytes(16));
        $relativePath = $relativeDirectory . '/' . $name . '.' . $info['extension'];
        $target = $directory . '/' . $name . '.' . $info['extension'];
        if (!rename($tmp, $target)) throw new RuntimeException('Could not store the legacy image.');
        $thumbnailRelative = $relativeDirectory . '/' . $name . '-thumb.webp';
        $thumbnailTarget = $directory . '/' . $name . '-thumb.webp';
        try {
            if (!chmod($target, 0640)) {
                throw new RuntimeException('The legacy image permissions could not be secured.');
            }
            if (!clinicGalleryCreateThumbnail($target, $thumbnailTarget, $info['mime_type'], $info['width'], $info['height'])) {
                $thumbnailRelative = $relativePath;
            }
        } catch (Throwable $e) {
            if (is_file($target)) unlink($target);
            if (is_file($thumbnailTarget)) unlink($thumbnailTarget);
            throw $e;
        }
        return $info + ['image_path' => $relativePath, 'thumbnail_path' => $thumbnailRelative];
    } finally {
        if (is_file($tmp)) unlink($tmp);
    }
}

function clinicGalleryCreateThumbnail(string $source, string $target, string $mime, int $width, int $height): bool {
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagewebp')) {
        return false;
    }
    $decoder = match ($mime) {
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png' => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
        default => null,
    };
    if (!$decoder || !function_exists($decoder)) {
        return false;
    }
    $input = @$decoder($source);
    if (!$input) {
        return false;
    }
    $scale = min(1, 960 / $width, 720 / $height);
    $thumbWidth = max(1, (int) round($width * $scale));
    $thumbHeight = max(1, (int) round($height * $scale));
    $output = imagecreatetruecolor($thumbWidth, $thumbHeight);
    if (!$output) {
        imagedestroy($input);
        return false;
    }
    imagealphablending($output, false);
    imagesavealpha($output, true);
    $transparent = imagecolorallocatealpha($output, 255, 255, 255, 127);
    imagefill($output, 0, 0, $transparent);
    $copied = imagecopyresampled($output, $input, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
    $saved = $copied && imagewebp($output, $target, 82);
    imagedestroy($input);
    imagedestroy($output);
    if ($saved) {
        $saved = chmod($target, 0640);
        if (!$saved && is_file($target)) unlink($target);
    } elseif (is_file($target)) {
        unlink($target);
    }
    return $saved;
}

function clinicGalleryDeletePhysicalIfUnused(PDO $db, string $relativePath): bool {
    if ($relativePath === '' || !str_starts_with($relativePath, 'clinic-gallery/')) {
        return false;
    }
    $references = $db->prepare(
        'SELECT COUNT(*) FROM clinic_gallery_images WHERE image_path = :image_path OR thumbnail_path = :thumbnail_path'
    );
    $references->execute([':image_path' => $relativePath, ':thumbnail_path' => $relativePath]);
    if ((int) $references->fetchColumn() > 0) {
        return true;
    }
    $path = clinicGallerySafePath($relativePath);
    return $path === null || (is_file($path) && unlink($path));
}

function clinicGalleryAudit(PDO $db, ?int $imageId, array $admin, string $action, ?array $old, ?array $new): void {
    $stmt = $db->prepare(
        'INSERT INTO clinic_gallery_audit_logs (image_id, admin_user_id, action, old_values, new_values) '
        . 'VALUES (:image_id, :admin_user_id, :action, :old_values, :new_values)'
    );
    $stmt->execute([
        ':image_id' => $imageId,
        ':admin_user_id' => isset($admin['id']) ? (int) $admin['id'] : null,
        ':action' => $action,
        ':old_values' => $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ':new_values' => $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
}

function clinicGalleryPublicFields(array $row): array {
    return [
        'id' => (int) $row['id'],
        'title' => (string) $row['title'],
        'caption' => (string) ($row['caption'] ?? ''),
        'caption_bn' => (string) ($row['caption_bn'] ?? ''),
        'alt_text' => (string) ($row['alt_text'] ?? ''),
        'category_id' => isset($row['category_id']) ? (int) $row['category_id'] : null,
        'category' => $row['category'] ?? null,
        'image_url' => clinicGalleryPublicUrl((string) $row['image_path']),
        'thumbnail_url' => clinicGalleryPublicUrl((string) ($row['thumbnail_path'] ?? $row['image_path'])),
        'width' => (int) $row['image_width'],
        'height' => (int) $row['image_height'],
        'is_featured' => (bool) $row['is_featured'],
    ];
}
