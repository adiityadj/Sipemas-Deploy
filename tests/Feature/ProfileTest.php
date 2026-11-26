<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_endpoints_require_authentication(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
        $this->patch(route('profile.password'), [])->assertRedirect(route('login'));
    }

    public function test_residents_can_edit_profile_without_changing_role(): void
    {
        $account = User::factory()->create(['role' => 'warga', 'email' => 'warga@example.test']);

        $this->actingAs($account)->get(route('profile.edit'))->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee($account->email)
            ->assertSee('Ubah Kata Sandi');

        $this->patch(route('profile.update'), [
            'name' => 'Nama Warga',
            'email' => 'warga@example.test',
            'phone' => '0812-3456 7890',
            'address' => 'RT 01 / RW 02',
            'role' => 'super_admin',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('profile_status');

        $account->refresh();
        $this->assertSame('Nama Warga', $account->name);
        $this->assertSame('081234567890', $account->phone);
        $this->assertSame('RT 01 / RW 02', $account->address);
        $this->assertSame('warga', $account->role);
        $this->assertNotNull($account->email_verified_at);
    }

    public function test_staff_roles_have_no_profile_access_in_the_header_or_direct_endpoints(): void
    {
        foreach (['petugas', 'admin', 'kades', 'super_admin'] as $role) {
            $account = User::factory()->create(['role' => $role]);
            $this->actingAs($account)->get(route('home'))->assertOk()
                ->assertSee('role-chip--'.$role, false)
                ->assertDontSee(route('profile.edit'), false);
            $this->get(route('profile.edit'))->assertForbidden();
            $this->patch(route('profile.update'), [
                'name' => 'Perubahan tidak sah',
                'email' => $account->email,
            ])->assertForbidden();
            $this->patch(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'KataSandiBaru123',
                'password_confirmation' => 'KataSandiBaru123',
            ])->assertForbidden();
            $this->assertSame($account->name, $account->fresh()->name);
            $this->assertTrue(Hash::check('password', $account->fresh()->password));
        }
    }

    public function test_changing_email_requires_current_password_and_unique_email(): void
    {
        $account = User::factory()->create(['role' => 'warga', 'email' => 'lama@example.test']);
        User::factory()->create(['email' => 'terpakai@example.test']);
        $this->actingAs($account);

        $this->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => $account->name,
            'email' => 'Baru@Example.Test',
            'current_password' => 'keliru',
        ])->assertSessionHasErrorsIn('profile', ['current_password']);
        $this->assertSame('lama@example.test', $account->refresh()->email);

        $this->patch(route('profile.update'), [
            'name' => $account->name,
            'email' => 'TERPAKAI@example.test',
            'current_password' => 'password',
        ])->assertSessionHasErrorsIn('profile', ['email']);

        $this->patch(route('profile.update'), [
            'name' => $account->name,
            'email' => 'Baru@Example.Test',
            'current_password' => 'password',
        ])->assertRedirect(route('profile.edit'));
        $account->refresh();
        $this->assertSame('baru@example.test', $account->email);
        $this->assertNull($account->email_verified_at);
    }

    public function test_password_change_checks_credentials_and_revokes_other_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $account = User::factory()->create(['role' => 'warga']);
        $other = User::factory()->create();
        $oldRememberToken = $account->getRememberToken();
        DB::table('sessions')->insert([
            ['id' => 'other-device', 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-account', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
        ]);
        $this->actingAs($account)->from(route('profile.edit'));

        $this->patch(route('profile.password'), [
            'current_password' => 'keliru',
            'password' => 'KataSandiBaru123',
            'password_confirmation' => 'KataSandiBaru123',
        ])->assertSessionHasErrorsIn('password', ['current_password']);
        $this->assertTrue(Hash::check('password', $account->fresh()->password));

        $this->patch(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'KataSandiBaru123',
            'password_confirmation' => 'konfirmasi-keliru',
        ])->assertSessionHasErrorsIn('password', ['password']);

        $this->patch(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'KataSandiBaru123',
            'password_confirmation' => 'KataSandiBaru123',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('password_status');

        $this->assertAuthenticatedAs($account);
        $account->refresh();
        $this->assertTrue(Hash::check('KataSandiBaru123', $account->password));
        $this->assertNotSame($oldRememberToken, $account->getRememberToken());
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-account']);
    }
}
