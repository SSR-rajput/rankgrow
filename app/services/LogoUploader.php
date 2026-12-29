<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validated image uploads (logos, UPI QR code, payment screenshots, blog).
 *
 * Security rules:
 * - Only PNG, JPEG, WebP and GIF images, verified by real MIME type
 *   (fileinfo) and image header (getimagesize) — the client-provided
 *   filename and type are never trusted. SVG is rejected on purpose
 *   because it can carry scripts.
 * - Uploads up to 8 MB are accepted, so a full phone screenshot of a
 *   UPI QR code (typically ~1080 x 2400) works. Large images are
 *   downscaled server-side with GD to at most 1200 px on the longest
 *   side and re-encoded, which also strips EXIF/metadata and any
 *   appended payload. Absurd pixel counts are rejected before decoding
 *   to prevent decompression-bomb memory exhaustion.
 * - Stored under public/uploads/<subdir>/ with a random name and a
 *   fixed extension derived from the verified MIME type. The uploads
 *   folder disables script execution (.htaccess), so an uploaded file
 *   can never run as code.
 */
final class LogoUploader
{
    /** Maximum accepted upload size (input, before resizing). */
    public const MAX_BYTES = 8 * 1024 * 1024;

    /** Stored images are downscaled to this longest side. */
    public const MAX_STORED_DIMENSION = 1200;

    /** Hard input limits, checked before GD decodes anything. */
    public const MAX_INPUT_DIMENSION = 12000;
    public const MAX_INPUT_PIXELS = 50_000_000;

    private const MIME_EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const SUBDIRS = ['logos', 'payment-qr', 'payment-proofs', 'blog'];

    public static function hasUpload(array $file): bool
    {
        return isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /** True when a stored upload path exists and the file is on disk. */
    public static function exists(?string $publicPath): bool
    {
        $path = self::diskPath($publicPath);
        return $path !== null && is_file($path);
    }

    /**
     * Validate, resize/re-encode and store an uploaded image.
     *
     * @return array{path: ?string, error: ?string} Public path like
     *         /uploads/logos/abc123.png, or an English error message.
     */
    public static function store(array $file, string $subdir = 'logos', string $label = 'logo'): array
    {
        if (!in_array($subdir, self::SUBDIRS, true)) {
            $subdir = 'logos';
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => self::uploadErrorMessage($error, $label)];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['path' => null, 'error' => 'The ' . $label . ' upload could not be processed. Please try again.'];
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['path' => null, 'error' => 'The ' . $label . ' must be smaller than 8 MB.'];
        }

        $mime = self::detectMime($tmpName);
        if ($mime === null || !isset(self::MIME_EXTENSIONS[$mime])) {
            return ['path' => null, 'error' => 'The ' . $label . ' must be a PNG, JPEG, WebP or GIF image.'];
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime) {
            return ['path' => null, 'error' => 'The uploaded file is not a valid image.'];
        }
        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        if ($width <= 0 || $height <= 0
            || $width > self::MAX_INPUT_DIMENSION || $height > self::MAX_INPUT_DIMENSION
            || $width * $height > self::MAX_INPUT_PIXELS) {
            return ['path' => null, 'error' => 'The ' . $label . ' image is too large. Please upload a smaller image.'];
        }

        $directory = BASE_PATH . '/public/uploads/' . $subdir;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return ['path' => null, 'error' => 'The ' . $label . ' could not be saved right now. Please try again later.'];
        }

        if (extension_loaded('gd')) {
            return self::storeReEncoded($tmpName, $mime, $width, $height, $directory, $subdir, $label);
        }

        // No GD on this host: only accept images that need no resizing,
        // and say so plainly instead of failing silently.
        if ($width > self::MAX_STORED_DIMENSION || $height > self::MAX_STORED_DIMENSION) {
            return ['path' => null, 'error' => 'The ' . $label . ' is too large for this server to process. '
                . 'Please upload an image at most ' . self::MAX_STORED_DIMENSION . ' x '
                . self::MAX_STORED_DIMENSION . ' pixels, or enable the PHP GD extension.'];
        }
        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        if (!move_uploaded_file($tmpName, $directory . '/' . $filename)) {
            return ['path' => null, 'error' => 'The ' . $label . ' could not be saved right now. Please try again later.'];
        }
        @chmod($directory . '/' . $filename, 0644);
        return ['path' => '/uploads/' . $subdir . '/' . $filename, 'error' => null];
    }

    /** Delete a previously stored upload (only inside known upload folders). */
    public static function delete(?string $publicPath): void
    {
        $path = self::diskPath($publicPath);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    private static function diskPath(?string $publicPath): ?string
    {
        if (!$publicPath
            || !preg_match('#^/uploads/(logos|payment-qr|payment-proofs|blog)/([A-Za-z0-9._-]+)$#', $publicPath, $m)) {
            return null;
        }
        return BASE_PATH . '/public/uploads/' . $m[1] . '/' . $m[2];
    }

    /**
     * Decode with GD, apply EXIF orientation (JPEG), downscale to the
     * stored limit and re-encode. Re-encoding strips metadata and any
     * non-image payload appended to the file.
     */
    private static function storeReEncoded(
        string $tmpName,
        string $mime,
        int $width,
        int $height,
        string $directory,
        string $subdir,
        string $label
    ): array {
        $image = match ($mime) {
            'image/png' => @imagecreatefrompng($tmpName),
            'image/jpeg' => @imagecreatefromjpeg($tmpName),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpName) : false,
            'image/gif' => @imagecreatefromgif($tmpName),
            default => false,
        };
        if ($image === false) {
            return ['path' => null, 'error' => 'The uploaded file is not a valid image.'];
        }

        if ($mime === 'image/jpeg') {
            $image = self::applyExifOrientation($image, $tmpName);
            $width = imagesx($image);
            $height = imagesy($image);
        }

        $scale = min(1.0, self::MAX_STORED_DIMENSION / max($width, $height));
        if ($scale < 1.0) {
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            if ($resized === false) {
                imagedestroy($image);
                return ['path' => null, 'error' => 'The ' . $label . ' could not be processed. Please try again.'];
            }
            // Preserve transparency for PNG/WebP/GIF logos.
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        } elseif ($mime !== 'image/jpeg') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        // Keep the original format where GD can write it; otherwise PNG.
        $extension = self::MIME_EXTENSIONS[$mime];
        if ($mime === 'image/webp' && !function_exists('imagewebp')) {
            $extension = 'png';
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $directory . '/' . $filename;

        $written = match ($extension) {
            'png' => imagepng($image, $destination, 6),
            'jpg' => imagejpeg($image, $destination, 88),
            'webp' => imagewebp($image, $destination, 85),
            'gif' => imagegif($image, $destination),
            default => false,
        };
        imagedestroy($image);

        if (!$written || !is_file($destination) || filesize($destination) === 0) {
            @unlink($destination);
            return ['path' => null, 'error' => 'The ' . $label . ' could not be saved right now. Please try again later.'];
        }
        @chmod($destination, 0644);

        return ['path' => '/uploads/' . $subdir . '/' . $filename, 'error' => null];
    }

    /** Rotate a JPEG according to its EXIF orientation tag, if present. */
    private static function applyExifOrientation(\GdImage $image, string $tmpName): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($tmpName);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);
        return $rotated;
    }

    private static function detectMime(string $tmpName): ?string
    {
        if (class_exists('finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpName);
            return is_string($mime) ? $mime : null;
        }
        $imageInfo = @getimagesize($tmpName);
        return $imageInfo['mime'] ?? null;
    }

    private static function uploadErrorMessage(int $error, string $label = 'logo'): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The ' . $label . ' must be smaller than 8 MB.',
            UPLOAD_ERR_PARTIAL => 'The ' . $label . ' upload was interrupted. Please try again.',
            default => 'The ' . $label . ' upload could not be processed. Please try again.',
        };
    }
}
