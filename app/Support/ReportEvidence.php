<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;
use Symfony\Component\Mime\MimeTypes;

final class ReportEvidence
{
    private const MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public static function acceptsUpload(UploadedFile $file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! isset(self::MIME_TYPES[$extension])) {
            return false;
        }

        $mime = $file->getMimeType();

        return $mime !== null && in_array($extension, MimeTypes::getDefault()->getExtensions($mime), true);
    }

    public static function isAvailable(?string $path): bool
    {
        return self::mimeType($path) !== null;
    }

    public static function mimeType(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $mime = self::MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        try {
            return $mime && Storage::disk('local')->fileExists($path) ? $mime : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
