<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;

final class KtpPhoto
{
    private const DIRECTORY = 'residency-ktp';

    public static function rules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    public static function messages(): array
    {
        return [
            'ktp_photo.required' => 'Unggah foto KTP untuk verifikasi.',
            'ktp_photo.file' => 'Unggah foto KTP dalam bentuk berkas gambar.',
            'ktp_photo.mimes' => 'Gunakan foto KTP berformat JPG, PNG, atau WebP.',
            'ktp_photo.max' => 'Ukuran foto KTP maksimal 5 MB.',
            'ktp_photo.uploaded' => 'Foto KTP gagal diunggah. Periksa ukuran file dan coba kembali.',
        ];
    }

    public static function store(UploadedFile $photo): string
    {
        $path = $photo->store(self::DIRECTORY, 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['ktp_photo' => 'Foto KTP belum tersimpan. Coba unggah kembali.']);
        }

        return $path;
    }

    public static function isAvailable(?string $path): bool
    {
        return self::mimeType($path) !== null;
    }

    public static function mimeType(?string $path): ?string
    {
        if (! $path || ! preg_match('#\A'.self::DIRECTORY.'/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+\z#', $path)) {
            return null;
        }

        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };

        try {
            return $mimeType && Storage::disk('local')->fileExists($path) ? $mimeType : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
