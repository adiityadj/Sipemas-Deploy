<?php

namespace App\Http\Controllers;

use App\Models\SiteAppearance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SiteAppearanceController extends Controller
{
    public function edit(): View
    {
        return view('appearance.edit', ['appearance' => SiteAppearance::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'subtitle' => ['required', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
            'remove_logo' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Masukkan nama situs.',
            'name.max' => 'Nama situs maksimal :max karakter.',
            'subtitle.required' => 'Masukkan teks di bawah logo.',
            'subtitle.max' => 'Teks di bawah logo maksimal :max karakter.',
            'logo.image' => 'Logo harus berupa gambar JPG, PNG, atau WebP.',
            'logo.mimes' => 'Gunakan format JPG, PNG, atau WebP untuk logo.',
            'logo.max' => 'Ukuran berkas logo maksimal 2 MB.',
            'logo.dimensions' => 'Ukuran logo maksimal 2000 × 2000 piksel.',
            'logo.uploaded' => 'Logo gagal diunggah. Coba pilih berkas yang lebih kecil.',
        ]);

        $disk = Storage::disk('local');
        $uploadedLogo = null;

        if ($request->hasFile('logo')) {
            $uploadedLogo = $request->file('logo')->store('site-appearance', 'local');
            if (! $uploadedLogo) {
                throw ValidationException::withMessages(['logo' => 'Logo belum tersimpan. Silakan unggah kembali.']);
            }
        }

        try {
            $replacedLogo = DB::transaction(function () use ($data, $uploadedLogo): ?string {
                $appearance = SiteAppearance::query()->lockForUpdate()->findOrFail(SiteAppearance::ID);
                $appearance->fill(['name' => $data['name'], 'subtitle' => $data['subtitle']]);

                $replaced = null;
                if ($uploadedLogo !== null || ! empty($data['remove_logo'])) {
                    $replaced = $appearance->logo_path;
                    $appearance->logo_path = $uploadedLogo;
                }
                $appearance->save();

                return $replaced;
            }, attempts: 3);
        } catch (Throwable $error) {
            if ($uploadedLogo !== null) {
                $disk->delete($uploadedLogo);
            }

            throw $error;
        }

        if ($replacedLogo !== null) {
            $disk->delete($replacedLogo);
        }

        return to_route('appearance.edit')->with('success', 'Tampilan situs telah disimpan.');
    }

    public function media(string $type): StreamedResponse
    {
        abort_unless($type === 'logo', 404);

        $path = SiteAppearance::current()->logo_path;
        $mime = match (strtolower(pathinfo($path ?? '', PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };
        $disk = Storage::disk('local');
        abort_unless($path && $mime && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
