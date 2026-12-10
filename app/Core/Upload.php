<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Safe image upload handling. Files are stored in storage/uploads (outside
 * /public, never executed) with random names, and served via MediaController.
 */
final class Upload
{
    /**
     * Validate + store an uploaded logo. Returns the stored filename,
     * null if no file was sent, or throws \RuntimeException with a user message.
     */
    public static function logo(string $field): ?string
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new \RuntimeException('Logo upload failed. Please try again.');
        }
        $maxKb = (int) config('uploads.max_logo_kb');
        if ($f['size'] > $maxKb * 1024) {
            throw new \RuntimeException("Logo must be smaller than {$maxKb} KB.");
        }
        $mimes = config('uploads.logo_mimes');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($mimes[$mime]) || @getimagesize($f['tmp_name']) === false) {
            throw new \RuntimeException('Logo must be a PNG, JPG or WEBP image.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . $mimes[$mime];
        $dir = config('uploads.dir') . '/logos';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            throw new \RuntimeException('Could not save the logo file.');
        }
        return $name;
    }

    public static function deleteLogo(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{24}\.(png|jpg|webp)$/', $name)) {
            @unlink(config('uploads.dir') . '/logos/' . $name);
        }
    }
}
