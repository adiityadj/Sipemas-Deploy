<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_confirm_and_delete_accounts(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('accounts.confirm-delete', $admin))->assertForbidden();
        $this->delete(route('accounts.destroy', $admin), ['confirm_delete' => '1'])->assertForbidden();

        $this->actingAs($superAdmin)->get(route('accounts.confirm-delete', $admin))
            ->assertOk()->assertSee($admin->name);
        $this->delete(route('accounts.destroy', $admin))->assertInvalid('confirm_delete');
        $this->assertModelExists($admin);
        $this->delete(route('accounts.destroy', $admin), ['confirm_delete' => '1'])
            ->assertRedirect(route('accounts.index'));
        $this->assertModelMissing($admin);
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertInvalid('email');
        $this->assertGuest();
    }

    public function test_deleting_users_preserves_reports_and_requeues_active_assignments(): void
    {
        $disk = Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $photoPath = 'residency-evidence/bukti.jpg';
        $ktpPath = 'residency-ktp/ktp.jpg';
        $profilePath = 'profile-photos/profil.jpg';
        $disk->put($photoPath, 'bukti');
        $disk->put($ktpPath, 'foto ktp uji');
        $disk->put($profilePath, 'foto profil uji');
        $citizen = User::factory()->create([
            'residency_status' => User::RESIDENCY_APPROVED,
            'residency_photo_path' => $photoPath,
            'residency_ktp_path' => $ktpPath,
            'profile_photo_path' => $profilePath,
        ]);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = Report::create([
            'user_id' => $citizen->id,
            'assigned_to' => $officer->id,
            'ticket' => 'BJS-2026-TESTDELETE',
            'title' => 'Pengaduan uji',
            'category' => 'infrastruktur',
            'description' => 'Laporan pengujian penghapusan akun.',
            'location' => 'Bojongsoang',
            'status' => 'sedang_ditangani',
        ]);
        $submission = $report->updates()->create([
            'user_id' => $citizen->id, 'status' => 'menunggu_verifikasi', 'kind' => 'submission',
        ]);
        $progress = $report->updates()->create([
            'user_id' => $officer->id, 'status' => 'sedang_ditangani', 'kind' => 'progress',
        ]);

        $this->actingAs($superAdmin);
        $this->delete(route('accounts.destroy', $citizen), ['confirm_delete' => '1'])->assertRedirect();
        $this->assertModelMissing($citizen);
        $disk->assertMissing([$photoPath, $ktpPath, $profilePath]);
        $this->assertNull($report->refresh()->user_id);
        $this->assertNull($submission->refresh()->user_id);
        $this->assertSame('sedang_ditangani', $report->status);

        $this->delete(route('accounts.destroy', $officer), ['confirm_delete' => '1'])->assertRedirect();
        $this->assertModelMissing($officer);
        $this->assertNull($progress->refresh()->user_id);
        $this->assertNull($report->refresh()->assigned_to);
        $this->assertSame('menunggu_verifikasi', $report->status);
        $this->assertSame(['submission', 'progress', 'reassignment'], $report->updates()->orderBy('id')->pluck('kind')->all());
    }

    public function test_super_admin_can_delete_their_account_when_another_super_admin_exists(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin);

        $this->delete(route('accounts.destroy', $superAdmin), ['confirm_delete' => '1'])->assertForbidden();
        $this->assertModelExists($superAdmin);

        $otherSuperAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->delete(route('accounts.destroy', $superAdmin), ['confirm_delete' => '1'])
            ->assertRedirect(route('login'));
        $this->assertModelMissing($superAdmin);
        $this->assertModelExists($otherSuperAdmin);
        $this->assertGuest();
    }
}
