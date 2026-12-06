<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_requested_without_disclosing_whether_email_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'warga', 'email' => 'warga@example.test']);

        $this->get(route('login'))->assertOk()->assertSee('Lupa kata sandi?');
        $this->get(route('password.request'))->assertOk();
        $missing = $this->post(route('password.email'), ['email' => 'belum-terdaftar@example.test']);
        $missing->assertRedirect(route('password.request'))->assertSessionHas('status');
        $message = session('status');
        Notification::assertNothingSent();

        $this->post(route('password.email'), ['email' => ' WARGA@example.test '])
            ->assertRedirect(route('password.request'))->assertSessionHas('status', $message);
        Notification::assertSentTo($user, ResetAccountPassword::class);
        $notification = Notification::sent($user, ResetAccountPassword::class)->sole();
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/', $notification->toMail($user)->actionUrl);
    }

    public function test_password_reset_is_linked_to_account_and_works_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'kades']);
        $this->post(route('password.email'), ['email' => $user->email]);
        $token = Notification::sent($user, ResetAccountPassword::class)->sole()->token;

        $form = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $this->get($form)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $fields = [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ];

        $this->post(route('password.update'), [...$fields, 'email' => $other->email])->assertInvalid('token');
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
        $this->post(route('password.update'), $fields)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($fields['password'], $user->fresh()->password));
        $this->post(route('password.update'), $fields)->assertInvalid('token');
        $this->post(route('login'), ['email' => $user->email, 'password' => $fields['password']])
            ->assertRedirect(route('staff.index'));
    }
}
