<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SiteAppearance extends Model
{
    public const ID = 1;

    protected $fillable = ['name', 'subtitle'];

    public static function current(): self
    {
        $request = app()->bound('request') ? request() : null;

        if ($request instanceof Request && $request->attributes->has(self::class)) {
            return $request->attributes->get(self::class);
        }

        $appearance = self::query()->findOrFail(self::ID);
        if ($request instanceof Request) {
            $request->attributes->set(self::class, $appearance);
        }

        return $appearance;
    }

    public function logoUrl(): ?string
    {
        $configured = self::configuredLogoUrl();
        if ($configured !== null) {
            return $configured;
        }

        return $this->logo_path
            ? route('appearance.media', ['type' => 'logo', 'v' => substr(hash('sha256', $this->logo_path), 0, 16)])
            : null;
    }

    public function coverUrl(): ?string
    {
        return self::configuredImageUrl('cover');
    }

    public static function configuredLogoUrl(): ?string
    {
        return self::configuredImageUrl('logo');
    }

    private static function configuredImageUrl(string $type): ?string
    {
        $relativePath = config('sipemas.'.$type);
        if (! is_string($relativePath) || $relativePath === '') {
            return null;
        }

        $path = public_path($relativePath);
        $modified = is_file($path) ? filemtime($path) : false;

        return $modified === false ? null : asset($relativePath).'?v='.$modified;
    }
}
