<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validated image uploads (logos, UPI QR code, payment screenshots).
 *
 * Security rules:
 * - Only PNG, JPEG, WebP and GIF images, verified by real MIME type
 *   (fileinfo) and image header (getimagesize) — the client-provided
 *   filename and type are never trusted. SVG is rejected on purpose
 *   because it can carry scripts.
 * - Maximum size 2 MB, maximum dimensions 2000 x 2000 pixels.
 * - Stored under public/uploads/logos/ with a random name and a fixed
 *   extension derived from the verified MIME type. The uploads folder
 *   disables script execution (.htaccess), so an uploaded file can
 *   never run as code.
 */
final class LogoUploader
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const MAX_DIMENSION = 2000;

    private const MIME_EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public static function hasUpload(array $file): bool
    {
        return isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Validate and store an uploaded logo.
     *
     * @return array{path: ?string, error: ?string} Public path like
     *         /uploads/logos/abc123.png, or an English error message.
     */
    public static function store(array $file, string $subdir = 'logos', string $label = 'logo'): array
    {
        if (!in_array($subdir, ['logos', 'payment-qr', 'payment-proofs', 'blog'], true)) {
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
            return ['path' => null, 'error' => 'The ' . $label . ' must be smaller than 2 MB.'];
        }

        $mime = self::detectMime($tmpName);
        if ($mime === null || !isset(self::MIME_EXTENSIONS[$mime])) {
            return ['path' => null, 'error' => 'The ' . $label . ' must be a PNG, JPEG, WebP or GIF image.'];
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime) {
            return ['path' => null, 'error' => 'The uploaded file is not a valid image.'];
        }
        if ($imageInfo[0] > self::MAX_DIMENSION || $imageInfo[1] > self::MAX_DIMENSION) {
            return ['path' => null, 'error' => 'The ' . $label . ' dimensions must be at most 2000 x 2000 pixels.'];
        }

        $directory = BASE_PATH . '/public/uploads/' . $subdir;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return ['path' => null, 'error' => 'The ' . $label . ' could not be saved right now. Please try again later.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        $destination = $directory . '/' . $filename;
        if (!move_uploaded_file($tmpName, $destination)) {
            return ['path' => null, 'error' => 'The ' . $label . ' could not be saved right now. Please try again later.'];
        }
        @chmod($destination, 0644);

        return ['path' => '/uploads/' . $subdir . '/' . $filename, 'error' => null];
    }

    /** Delete a previously stored upload (only inside known upload folders). */
    public static function delete(?string $publicPath): void
    {
        if (!$publicPath || !preg_match('#^/uploads/(logos|payment-qr|payment-proofs|blog)/([A-Za-z0-9._-]+)$#', $publicPath, $m)) {
            return;
        }
        $path = BASE_PATH . '/public/uploads/' . $m[1] . '/' . $m[2];
        if (is_file($path)) {
            @unlink($path);
        }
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
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The ' . $label . ' must be smaller than 2 MB.',
            UPLOAD_ERR_PARTIAL => 'The ' . $label . ' upload was interrupted. Please try again.',
            default => 'The ' . $label . ' upload could not be processed. Please try again.',
        };
    }
}
