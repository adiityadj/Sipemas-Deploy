<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

final class ReportPhoto
{
    public static function isAvailable(?string $path): bool
    {
        return self::mimeType($path) !== null;
    }

    public static function mimeType(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };

        try {
            return $mime && Storage::disk('local')->fileExists($path) ? $mime : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
