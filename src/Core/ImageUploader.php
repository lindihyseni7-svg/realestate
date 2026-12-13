<?php
declare(strict_types=1);

namespace RealEstate\Core;

use RuntimeException;

/**
 * Stores listing photos under public/uploads/listings with random names.
 * The file type is checked from the bytes (not the extension or the browser's
 * claim), size is capped, and the folder's .htaccess blocks script execution.
 */
final class ImageUploader
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /** Normalises PHP's multi-file $_FILES layout into a list of single files. */
    public static function filesFrom(string $field): array
    {
        $raw = $_FILES[$field] ?? null;
        if (!$raw || !is_array($raw['name'])) {
            return $raw && ($raw['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? [$raw] : [];
        }
        $files = [];
        foreach ($raw['name'] as $i => $name) {
            if ($raw['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $name,
                'tmp_name' => $raw['tmp_name'][$i],
                'error' => $raw['error'][$i],
                'size' => $raw['size'][$i],
            ];
        }
        return $files;
    }

    /** @return string path relative to public/ */
    public static function store(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'One of the photos is larger than the server allows.',
                default => 'A photo could not be uploaded. Please try again.',
            });
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Each photo must be 5 MB or smaller.');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid upload.');
        }
        $info = @getimagesize($file['tmp_name']);
        $type = $info[2] ?? null;
        if (!isset(self::TYPES[$type])) {
            throw new RuntimeException('Only JPG, PNG and WebP photos are accepted.');
        }

        $dir = ROOT_PATH . '/public/uploads/listings';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            throw new RuntimeException('The upload folder is not writable.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . self::TYPES[$type];
        if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('The photo could not be saved.');
        }
        return 'uploads/listings/' . $name;
    }

    /** Deletes an uploaded file. Seeded photos outside uploads/ are never touched. */
    public static function delete(string $path): void
    {
        if (!str_starts_with($path, 'uploads/listings/') || str_contains($path, '..')) {
            return;
        }
        $file = ROOT_PATH . '/public/' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
