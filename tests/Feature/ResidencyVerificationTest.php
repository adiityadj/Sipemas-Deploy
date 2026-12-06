<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidencyVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_resident_can_report_only_after_official_list_match_is_confirmed(): void
    {
        $this->post(route('register'), [
            'name' => 'Warga Uji',
            'email' => 'warga-baru@example.test',
            'password' => 'sandi-uji',
            'password_confirmation' => 'sandi-uji',
            'phone' => '081234567890',
            'address' => 'Jalan Contoh RT 01 RW 03, Desa Bojongsoang',
            'residency_status' => User::RESIDENCY_APPROVED,
        ])->assertRedirect(route('residency.show'));
        $resident = User::query()->sole();
        $this->assertAuthenticatedAs($resident);
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $this->get(route('residency.show'))->assertOk()->assertSee('menunggu pemeriksaan');
        $this->get(route('reports.create'))->assertRedirect(route('residency.show'));
        $this->post(route('reports.store'))->assertRedirect(route('residency.show'));
        $this->get(route('residency.index'))->assertForbidden();
        $this->get(route('reports.track'))->assertOk();

        $review = ['decision' => User::RESIDENCY_APPROVED, 'version' => $resident->residency_version];
        $officer = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($officer)->patch(route('residency.review', $resident), [...$review, 'confirmed_match' => 1])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('residency.index'))->assertOk()
            ->assertSee($resident->name)->assertSee($resident->address);
        $this->patch(route('residency.review', $resident), $review)->assertInvalid('confirmed_match');
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);

        $this->patch(route('residency.review', $resident), [...$review, 'confirmed_match' => 1])
            ->assertRedirect(route('residency.index'));
        $resident->refresh();
        $this->assertSame(User::RESIDENCY_APPROVED, $resident->residency_status);
        $this->assertEquals($admin->id, $resident->residency_reviewed_by);
        $this->actingAs($resident)->get(route('reports.index'))->assertOk();
    }

    public function test_requested_corrections_can_be_resubmitted_by_the_resident(): void
    {
        $resident = $this->pendingResident();
        $admin = User::factory()->create(['role' => 'admin']);
        $review = ['decision' => User::RESIDENCY_REJECTED, 'version' => $resident->residency_version];
        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)->assertInvalid('note');
        $this->patch(route('residency.review', $resident), [...$review, 'note' => 'Lengkapi RT dan RW.'])
            ->assertRedirect(route('residency.index'));

        $resident->refresh();
        $this->actingAs($resident)->get(route('residency.show'))->assertOk()->assertSee('Lengkapi RT dan RW.');
        $this->patch(route('residency.resubmit'), [
            'name' => $resident->name,
            'address' => 'Jalan Contoh RT 02 RW 03, Desa Bojongsoang',
        ])->assertRedirect(route('residency.show'));
        $resident->refresh();
        $this->assertSame(User::RESIDENCY_PENDING, $resident->residency_status);
        $this->assertNull($resident->residency_note);
        $this->assertNull($resident->residency_reviewed_by);
    }

    public function test_verified_resident_address_changes_require_a_new_review_and_stale_approval_is_rejected(): void
    {
        $resident = $this->pendingResident();
        $admin = User::factory()->create(['role' => 'admin']);
        $review = ['decision' => User::RESIDENCY_APPROVED, 'version' => $resident->residency_version, 'confirmed_match' => 1];
        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)
            ->assertRedirect(route('residency.index'));
        $resident->refresh();

        $profile = ['name' => $resident->name, 'email' => $resident->email, 'phone' => '081234567891'];
        $this->actingAs($resident)->patch(route('profile.update'), $profile)->assertRedirect(route('profile.edit'));
        $this->assertSame(User::RESIDENCY_APPROVED, $resident->fresh()->residency_status);
        $this->patch(route('profile.update'), [
            ...$profile,
            'address' => 'Jalan Baru RT 02 RW 03, Desa Bojongsoang',
        ])->assertRedirect(route('residency.show'));
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);

        $this->actingAs($admin)->patch(route('residency.review', $resident), $review)->assertInvalid('decision');
        $this->assertSame(User::RESIDENCY_PENDING, $resident->fresh()->residency_status);
    }

    private function pendingResident(): User
    {
        $resident = User::factory()->create(['role' => 'warga', 'address' => 'Jalan Contoh, Desa Bojongsoang']);
        $resident->queueResidencyReview();
        $resident->save();

        return $resident;
    }
}
