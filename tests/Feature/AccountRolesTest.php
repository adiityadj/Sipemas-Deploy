<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountRolesTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('dashboardRoutes')]
    public function test_email_login_redirects_to_the_stored_roles_dashboard(string $role, string $dashboard): void
    {
        $account = User::factory()->create([
            'email' => $role.'@example.com',
            'role' => $role,
        ]);

        $this->post(route('login'), [
            'email' => $account->email,
            'password' => 'password',
            'role' => 'warga',
        ])->assertRedirect(route($dashboard));

        $this->assertAuthenticatedAs($account);
    }

    public static function dashboardRoutes(): array
    {
        return [
            'admin' => ['admin', 'staff.index'],
            'officer' => ['petugas', 'staff.index'],
            'village head' => ['kades', 'staff.index'],
            'super admin' => ['super_admin', 'accounts.index'],
        ];
    }

    public function test_role_management_is_restricted_to_admins_and_super_admins(): void
    {
        $target = User::factory()->create(['role' => 'warga']);

        $this->get(route('accounts.index'))->assertRedirect(route('login'));
        $this->patch(route('accounts.update', $target), [
            'role' => 'petugas',
            'current_role' => 'warga',
        ])->assertRedirect(route('login'));

        foreach (['warga', 'petugas', 'kades'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('accounts.index'))->assertForbidden();
            $this->patch(route('accounts.update', $target), [
                'role' => 'petugas',
                'current_role' => 'warga',
            ])->assertForbidden();
        }

        $this->assertSame('warga', $target->refresh()->role);
    }

    public function test_admin_manages_citizen_officer_and_village_head_roles_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $citizen = User::factory()->create(['role' => 'warga']);
        $this->actingAs($admin);

        $this->get(route('accounts.index'))->assertOk()
            ->assertSee($citizen->email)
            ->assertDontSee($otherAdmin->email)
            ->assertDontSee($superAdmin->email);

        foreach (['admin', 'super_admin'] as $role) {
            $this->patch(route('accounts.update', $citizen), ['role' => $role, 'current_role' => 'warga'])
                ->assertForbidden();
        }

        foreach ([$admin, $otherAdmin, $superAdmin] as $privilegedAccount) {
            $this->patch(route('accounts.update', $privilegedAccount), [
                'role' => 'petugas',
                'current_role' => 'warga',
            ])->assertForbidden();
        }

        $this->patch(route('accounts.update', $citizen), ['role' => 'petugas', 'current_role' => 'warga'])
            ->assertRedirect();
        $this->assertSame('petugas', $citizen->refresh()->role);
        $this->patch(route('accounts.update', $citizen), ['role' => 'kades', 'current_role' => 'warga'])
            ->assertInvalid();
        $this->assertSame('petugas', $citizen->refresh()->role);
        $this->patch(route('accounts.update', $citizen), ['role' => 'kades', 'current_role' => 'petugas'])
            ->assertRedirect();
        $this->assertSame('kades', $citizen->refresh()->role);
    }

    public function test_super_admin_can_assign_every_role(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $otherSuperAdmin = User::factory()->create(['role' => 'super_admin']);
        $account = User::factory()->create(['role' => 'warga']);
        $this->actingAs($superAdmin);

        $this->get(route('accounts.index'))->assertOk()
            ->assertSee($account->email)
            ->assertSee($otherSuperAdmin->email)
            ->assertSee('Ubah Role')
            ->assertDontSee('Jadikan admin');
        $form = $this->get(route('accounts.edit', $account))->assertOk()->assertSee('Peran baru');
        foreach (array_keys(User::ROLES) as $role) {
            $form->assertSee('value="'.$role.'"', false);
        }

        foreach (['petugas', 'kades', 'admin', 'super_admin', 'warga'] as $role) {
            $this->patch(route('accounts.update', $account), [
                'role' => $role,
                'current_role' => $account->role,
            ])->assertRedirect(route('accounts.index'));
            $this->assertSame($role, $account->refresh()->role);
        }

        $this->patch(route('accounts.update', $account), [
            'role' => 'petugas',
            'current_role' => 'kades',
        ])->assertInvalid('role');
        $this->assertSame('warga', $account->refresh()->role);

        $this->patch(route('accounts.update', $otherSuperAdmin), [
            'role' => 'admin',
            'current_role' => 'super_admin',
        ])->assertRedirect(route('accounts.index'));
        $this->assertSame('admin', $otherSuperAdmin->refresh()->role);
    }

    public function test_super_admin_can_change_their_own_role_when_another_super_admin_exists(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin);

        $this->get(route('accounts.edit', $superAdmin))->assertOk()
            ->assertSee('Tetapkan Super Admin lain sebelum mengubah peran akun ini.')
            ->assertDontSee('Simpan peran');
        $this->patch(route('accounts.update', $superAdmin), [
            'role' => 'warga',
            'current_role' => 'super_admin',
        ])->assertInvalid('role');
        $this->assertSame('super_admin', $superAdmin->refresh()->role);

        $otherSuperAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->patch(route('accounts.update', $superAdmin), [
            'role' => 'warga',
            'current_role' => 'super_admin',
        ])->assertRedirect(route('reports.index'));
        $this->assertSame('warga', $superAdmin->refresh()->role);
        $this->assertSame('super_admin', $otherSuperAdmin->refresh()->role);
    }

    public function test_changing_an_officers_role_returns_open_assignments_for_reassignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $citizen = User::factory()->create(['role' => 'warga']);
        $reportDetails = [
            'user_id' => $citizen->id,
            'title' => 'Pengaduan Pengujian',
            'category' => 'infrastruktur',
            'description' => 'Uraian pengujian.',
            'location' => 'Alamat Pengujian',
            'assigned_to' => $officer->id,
        ];
        $reports = [];
        foreach (['ditugaskan', 'sedang_ditangani', 'menunggu_pemeriksaan', 'selesai'] as $index => $status) {
            $report = Report::create([...$reportDetails, 'ticket' => 'BJS-2026-900'.$index, 'status' => $status]);
            $report->updates()->create(['user_id' => $admin->id, 'status' => $status, 'kind' => 'assign']);
            $reports[$status] = $report;
        }

        $this->actingAs($admin)->patch(route('accounts.update', $officer), [
            'role' => 'warga',
            'current_role' => 'petugas',
        ])->assertRedirect(route('accounts.index'));

        $this->assertSame('warga', $officer->refresh()->role);
        foreach (['ditugaskan', 'sedang_ditangani'] as $status) {
            $report = $reports[$status]->refresh();
            $this->assertSame('menunggu_verifikasi', $report->status);
            $this->assertNull($report->assigned_to);
            $this->assertSame(['assign', 'reassignment'], $report->updates()->orderBy('id')->pluck('kind')->all());
        }
        foreach (['menunggu_pemeriksaan', 'selesai'] as $status) {
            $report = $reports[$status]->refresh();
            $this->assertSame($status, $report->status);
            $this->assertSame($officer->id, $report->assigned_to);
            $this->assertSame(['assign'], $report->updates()->pluck('kind')->all());
        }
    }
}
