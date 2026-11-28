<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_and_super_admins_can_open_and_submit_the_form(): void
    {
        $this->get(route('accounts.create'))->assertRedirect(route('login'));
        $this->post(route('accounts.store'), $this->account())->assertRedirect(route('login'));

        foreach (['warga', 'petugas', 'kades'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('accounts.create'))->assertForbidden();
            $this->post(route('accounts.store'), $this->account())->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'perangkat.uji@example.test']);
    }

    public function test_admin_and_super_admin_can_create_the_roles_available_in_their_form(): void
    {
        foreach (['admin' => ['petugas', 'kades'], 'super_admin' => ['admin', 'petugas', 'kades']] as $actorRole => $roles) {
            $actor = User::factory()->create(['role' => $actorRole]);
            $this->actingAs($actor);

            $this->get(route('accounts.index'))->assertOk()->assertSee(route('accounts.create'));
            $form = $this->get(route('accounts.create'))->assertOk();
            foreach (array_keys(User::ROLES) as $role) {
                $option = '<option value="'.$role.'"';
                if (in_array($role, $roles, true)) {
                    $form->assertSee($option, false);
                } else {
                    $form->assertDontSee($option, false);
                }
            }

            foreach ($roles as $role) {
                $email = $actorRole.'.'.$role.'@example.test';
                $this->post(route('accounts.store'), $this->account([
                    'email' => strtoupper($email),
                    'role' => $role,
                ]))->assertRedirect(route('accounts.index'))->assertSessionHas('success');

                $account = User::query()->where('email', $email)->sole();
                $this->assertSame($role, $account->role);
                $this->assertSame('Perangkat Desa Uji', $account->name);
                $this->assertTrue(Hash::check('SandiPerangkat123', $account->password));
                $this->assertAuthenticatedAs($actor);
            }
        }
    }

    public function test_direct_submission_cannot_create_a_role_outside_the_actors_permissions(): void
    {
        foreach (['admin' => ['admin', 'warga', 'super_admin'], 'super_admin' => ['warga', 'super_admin']] as $actorRole => $roles) {
            $this->actingAs(User::factory()->create(['role' => $actorRole]));
            foreach ($roles as $role) {
                $this->post(route('accounts.store'), $this->account(['role' => $role]))->assertForbidden();
            }
        }

        $this->assertDatabaseMissing('users', ['email' => 'perangkat.uji@example.test']);
    }

    public function test_an_account_created_by_an_admin_can_sign_in_to_the_staff_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $account = $this->account();

        $this->post(route('accounts.store'), $account)->assertRedirect(route('accounts.index'));
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login'), [
            'email' => $account['email'],
            'password' => $account['password'],
        ])->assertRedirect(route('staff.index'));

        $this->assertAuthenticatedAs(User::query()->where('email', $account['email'])->sole());
    }

    public function test_account_creation_validates_input_and_password_confirmation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('accounts.store'), [])->assertInvalid(['name', 'email', 'role', 'password']);
        $this->post(route('accounts.store'), $this->account([
            'email' => 'bukan-email',
            'role' => 'peran-lain',
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
        ]))->assertInvalid(['email', 'role', 'password']);
        $this->post(route('accounts.store'), $this->account(['password_confirmation' => 'berbeda']))
            ->assertInvalid('password');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_account_is_unchanged_when_normalized_email_already_exists(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $existing = User::factory()->create([
            'email' => 'warga.lama@example.test',
            'role' => 'warga',
        ]);

        $this->post(route('accounts.store'), $this->account([
            'email' => '  WARGA.LAMA@EXAMPLE.TEST  ',
            'role' => 'admin',
        ]))->assertInvalid('email');

        $this->assertDatabaseCount('users', 2);
        $this->assertSame('warga', $existing->fresh()->role);
        $this->assertSame($existing->password, $existing->fresh()->password);
    }

    private function account(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Perangkat Desa Uji',
            'email' => 'perangkat.uji@example.test',
            'role' => 'petugas',
            'password' => 'SandiPerangkat123',
            'password_confirmation' => 'SandiPerangkat123',
        ], $overrides);
    }
}
