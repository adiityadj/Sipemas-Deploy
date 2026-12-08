<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidencyVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_resident_uploads_ktp_at_registration_and_can_report_only_after_approval(): void
    {
        $disk = Storage::fake('local');
        $publicDisk = Storage::fake('public');
        $register = route('register');
        $this->get($register)->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="ktp_photo"', false);
        $registration = [
            'name' => 'Warga Uji',
            'email' => 'warga-baru@example.test',
            'password' => 'sandi-uji',
            'password_confirmation' => 'sandi-uji',
            'phone' => '081234567890',
            'address' => 'Jalan Contoh RT 01 RW 03, Desa Bojongsoang',
            'residency_status' => User::RESIDENCY_APPROVED,
        ];
        $this->post($register, $registration)->assertInvalid('ktp_photo');
        $this->post($register, [...$registration, 'ktp_photo' => UploadedFile::fake()->create('ktp.pdf')])
            ->assertInvalid('ktp_photo');
        $this->post($register, [...$registration, 'ktp_photo' => UploadedFile::fake()->image('ktp.jpg')->size(5121)])
            ->assertInvalid('ktp_photo');
        $this->assertDatabaseCount('users', 0);
        $this->assertSame([], $disk->allFiles('residency-ktp'));

        $this->post($register, [...$registration, 'ktp_photo' => UploadedFile::fake()->image('ktp.jpg')])
            ->assertRedirect(route('residency.show'));
        $resident = User::query()->sole();
        $this->assertAuthenticatedAs($resident);
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $photoPath = $resident->residency_ktp_path;
        $photoRoute = route('residency.photo', $resident);
        $this->assertStringStartsWith('residency-ktp/', $photoPath);
        $this->assertArrayNotHasKey('residency_ktp_path', $resident->toArray());
        $disk->assertExists($photoPath);
        $publicDisk->assertMissing($photoPath);
        $this->get(route('residency.show'))->assertOk()->assertSee('menunggu pemeriksaan');
        $this->get(route('reports.create'))->assertRedirect(route('residency.show'));
        $this->post(route('reports.store'))->assertRedirect(route('residency.show'));
        $this->get(route('residency.index'))->assertForbidden();
        $this->get(route('reports.track'))->assertOk();
        $this->get($photoRoute)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->post(route('logout'));
        $this->get($photoRoute)->assertRedirect(route('login'));

        $review = ['decision' => User::RESIDENCY_APPROVED, 'version' => $resident->residency_version];
        $officer = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($officer)->patch(route('residency.review', $resident), [...$review, 'confirmed_match' => 1])
            ->assertForbidden();
        $this->get($photoRoute)->assertNotFound();
        $otherResident = User::factory()->create(['role' => 'warga']);
        $this->actingAs($otherResident)->get($photoRoute)->assertNotFound();
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->get($photoRoute)->assertOk();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('residency.index'))->assertOk()
            ->assertSee($resident->name)
            ->assertSee($resident->email)
            ->assertSee($resident->address)
            ->assertSee($resident->phone)
            ->assertSee($photoRoute)
            ->assertDontSee('name="photo"', false);
        $this->get($photoRoute)->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent($disk->get($photoPath));

        $reviewRoute = route('residency.review', $resident);
        $this->patch($reviewRoute, $review)->assertInvalid('confirmed_match');
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);

        $this->patch($reviewRoute, [...$review, 'confirmed_match' => 1])
            ->assertRedirect(route('residency.index'));
        $resident->refresh();
        $this->assertSame(User::RESIDENCY_APPROVED, $resident->residency_status);
        $this->assertEquals($admin->id, $resident->residency_reviewed_by);
        $this->assertSame($photoPath, $resident->residency_ktp_path);
        $disk->assertExists($photoPath);
        $this->actingAs($resident)->get(route('reports.index'))->assertOk();
    }

    public function test_requested_corrections_can_be_resubmitted_by_the_resident(): void
    {
        $disk = Storage::fake('local');
        $resident = $this->pendingResident();
        $photoPath = $resident->residency_ktp_path;
        $admin = User::factory()->create(['role' => 'admin']);
        $review = ['decision' => User::RESIDENCY_REJECTED, 'version' => $resident->residency_version];
        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)->assertInvalid('note');
        $this->patch(route('residency.review', $resident), [...$review, 'note' => 'Lengkapi RT dan RW.'])
            ->assertRedirect(route('residency.index'));

        $resident->refresh();
        $this->assertSame(User::RESIDENCY_REJECTED, $resident->residency_status);
        $this->actingAs($resident)->get(route('residency.show'))->assertOk()->assertSee('Lengkapi RT dan RW.');
        $this->get(route('reports.create'))->assertRedirect(route('residency.show'));
        $this->patch(route('residency.resubmit'), [
            'name' => $resident->name,
            'address' => 'Jalan Contoh RT 02 RW 03, Desa Bojongsoang',
        ])->assertRedirect(route('residency.show'));
        $resident->refresh();
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $this->assertNull($resident->residency_note);
        $this->assertNull($resident->residency_reviewed_by);
        $this->assertSame($photoPath, $resident->residency_ktp_path);
        $disk->assertExists($photoPath);
    }

    public function test_older_pending_account_requires_an_available_ktp_even_with_legacy_admin_evidence(): void
    {
        $disk = Storage::fake('local');
        $resident = $this->pendingResident();
        $disk->delete($resident->residency_ktp_path);
        $legacyPhoto = UploadedFile::fake()->image('bukti-lama.jpg')->store('residency-evidence', 'local');
        $resident->forceFill(['residency_photo_path' => $legacyPhoto])->save();
        $admin = User::factory()->create(['role' => 'admin']);
        $photoRoute = route('residency.photo', $resident);

        $this->actingAs($admin)->get(route('residency.index'))->assertOk()->assertDontSee($photoRoute);
        $this->get($photoRoute)->assertNotFound();
        $review = ['decision' => User::RESIDENCY_APPROVED, 'version' => $resident->residency_version, 'confirmed_match' => 1];
        $this->patch(route('residency.review', $resident), $review)->assertInvalid('ktp_photo');
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);

        $this->actingAs($resident)->get(route('residency.show'))->assertOk()->assertSee('name="ktp_photo"', false);
        $resubmission = ['name' => $resident->name, 'address' => $resident->address, '_method' => 'PATCH'];
        $this->post(route('residency.resubmit'), $resubmission)->assertInvalid('ktp_photo');
        $this->post(route('residency.resubmit'), [
            ...$resubmission,
            'ktp_photo' => UploadedFile::fake()->image('ktp-baru.png'),
        ])->assertRedirect(route('residency.show'));
        $resident->refresh();
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $this->assertNotSame($legacyPhoto, $resident->residency_ktp_path);
        $disk->assertExists($resident->residency_ktp_path);
        $this->actingAs($admin)->get($photoRoute)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_verified_resident_address_changes_require_a_new_review_and_stale_approval_is_rejected(): void
    {
        $disk = Storage::fake('local');
        $resident = $this->pendingResident();
        $photoPath = $resident->residency_ktp_path;
        $admin = User::factory()->create(['role' => 'admin']);
        $review = ['decision' => User::RESIDENCY_APPROVED, 'version' => $resident->residency_version, 'confirmed_match' => 1];
        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)
            ->assertRedirect(route('residency.index'));
        $resident->refresh();
        $disk->assertExists($photoPath);

        $profile = ['name' => $resident->name, 'email' => $resident->email, 'phone' => '081234567891'];
        $this->actingAs($resident)->patch(route('profile.update'), $profile)->assertRedirect(route('profile.edit'));
        $this->assertSame(User::RESIDENCY_APPROVED, $resident->fresh()->residency_status);
        $this->patch(route('profile.update'), [
            ...$profile,
            'address' => 'Jalan Baru RT 02 RW 03, Desa Bojongsoang',
        ])->assertRedirect(route('residency.show'));
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);
        $this->assertSame($photoPath, $resident->fresh()->residency_ktp_path);
        $disk->assertExists($photoPath);

        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)->assertInvalid('decision');
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);
    }

    public function test_replacing_a_ktp_during_correction_removes_the_old_file_after_resubmission(): void
    {
        $disk = Storage::fake('local');
        $resident = $this->pendingResident();
        $oldPhoto = $resident->residency_ktp_path;
        $resident->forceFill(['residency_status' => User::RESIDENCY_REJECTED])->save();

        $this->actingAs($resident)->post(route('residency.resubmit'), [
            'name' => $resident->name,
            'address' => $resident->address,
            'ktp_photo' => UploadedFile::fake()->image('pengganti.png'),
            '_method' => 'PATCH',
        ])->assertRedirect(route('residency.show'));

        $resident->refresh();
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $this->assertNotSame($oldPhoto, $resident->residency_ktp_path);
        $disk->assertExists($resident->residency_ktp_path);
        $disk->assertMissing($oldPhoto);
    }

    private function pendingResident(): User
    {
        $resident = User::factory()->create(['role' => 'warga', 'address' => 'Jalan Contoh, Desa Bojongsoang']);
        $resident->queueResidencyReview();
        $resident->forceFill(['residency_ktp_path' => UploadedFile::fake()->image('ktp.jpg')->store('residency-ktp', 'local')]);
        $resident->save();

        return $resident;
    }
}
