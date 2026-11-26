<?php

namespace Tests\Feature;

use App\Models\SiteAppearance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteAppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->usePublicPath(Storage::fake('public')->path(''));
    }

    public function test_only_super_admin_can_open_and_update_site_appearance(): void
    {
        $this->get(route('appearance.edit'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('appearance.edit'))->assertForbidden();
        $this->patch(route('appearance.update'), [
            'name' => 'Nama baru',
            'subtitle' => 'Teks baru',
        ])->assertForbidden();

        $this->assertDatabaseHas('site_appearances', ['name' => 'SIPEMAS Bojongsoang']);
        $this->get('/tampilan/media/cover')->assertNotFound();
    }

    public function test_super_admin_can_upload_replace_and_remove_the_logo(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $identity = ['name' => 'Portal Warga', 'subtitle' => 'Layanan Desa Bojongsoang'];

        $this->actingAs($superAdmin)->get(route('appearance.edit'))
            ->assertOk()->assertSee('Tampilan Situs');
        $this->post(route('appearance.update'), [
            '_method' => 'PATCH',
            ...$identity,
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ])->assertRedirect(route('appearance.edit'));

        $appearance = SiteAppearance::query()->sole();
        $logoPath = $appearance->logo_path;
        $logoUrl = $appearance->logoUrl();

        $this->assertSame($identity['name'], $appearance->name);
        Storage::disk('local')->assertExists($logoPath);
        $this->post(route('logout'));
        $this->get(route('home'))->assertOk()->assertSee('Portal Warga')
            ->assertSee($logoUrl);
        $this->get($logoUrl)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($superAdmin)->patch(route('appearance.update'), [
            ...$identity,
            'logo' => UploadedFile::fake()->image('logo-baru.jpg', 180, 180),
        ])->assertRedirect(route('appearance.edit'));

        $appearance->refresh();
        $replacement = $appearance->logo_path;
        $this->assertNotSame($logoUrl, $appearance->logoUrl());
        Storage::disk('local')->assertMissing($logoPath);
        Storage::disk('local')->assertExists($replacement);

        $this->patch(route('appearance.update'), [
            ...$identity,
            'remove_logo' => '1',
        ])->assertRedirect(route('appearance.edit'));

        $this->assertNull($appearance->refresh()->logoUrl());
        Storage::disk('local')->assertMissing($replacement);
    }

    public function test_home_uses_configured_public_assets_with_priority_over_uploaded_logo(): void
    {
        $logoPath = config('sipemas.logo');
        $coverPath = config('sipemas.cover');
        $placeholder = UploadedFile::fake()->image('asset.png', 180, 180)->get();
        Storage::disk('public')->put($logoPath, $placeholder);
        Storage::disk('public')->put($coverPath, $placeholder);
        SiteAppearance::query()->sole()->forceFill(['logo_path' => 'site-appearance/old-logo.png'])->save();

        $this->get(route('home'))->assertOk()
            ->assertSee('Layanan Pengaduan Desa Bojongsoang')
            ->assertSee(asset($logoPath).'?v=')
            ->assertSee(asset($coverPath).'?v=')
            ->assertDontSee(route('appearance.media', 'logo'));

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get(route('appearance.edit'))
            ->assertOk()->assertSee('config/sipemas.php')->assertDontSee('Unggah Logo');
    }

    public function test_legacy_cover_stays_in_storage_and_cannot_be_edited_on_the_website(): void
    {
        $disk = Storage::fake('local');
        $legacy = 'site-appearance/old-cover.jpg';
        $disk->put($legacy, 'legacy');
        $appearance = SiteAppearance::query()->sole();
        $appearance->forceFill(['cover_path' => $legacy])->save();

        $this->get(route('home'))->assertOk()->assertDontSee('home-hero--photo');
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get(route('appearance.edit'))
            ->assertOk()->assertDontSee('Unggah Foto Beranda');
        $this->patch(route('appearance.update'), [
            'name' => $appearance->name,
            'subtitle' => $appearance->subtitle,
            'cover' => UploadedFile::fake()->image('foto-baru.jpg', 800, 450),
            'remove_cover' => '1',
        ])->assertRedirect(route('appearance.edit'));

        $this->assertSame($legacy, $appearance->refresh()->cover_path);
        $this->assertSame([$legacy], $disk->allFiles('site-appearance'));
        $this->get('/tampilan/media/cover')->assertNotFound();
    }

    public function test_non_raster_upload_is_rejected_without_changing_appearance(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->actingAs($superAdmin)->from(route('appearance.edit'))
            ->patch(route('appearance.update'), [
                'name' => 'Nama baru',
                'subtitle' => 'Teks baru',
                'logo' => $svg,
            ])->assertRedirect(route('appearance.edit'))->assertSessionHasErrors('logo');

        $this->assertDatabaseHas('site_appearances', ['name' => 'SIPEMAS Bojongsoang', 'logo_path' => null]);
        $this->assertSame([], Storage::disk('local')->allFiles('site-appearance'));
    }
}
