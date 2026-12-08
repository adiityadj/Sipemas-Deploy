<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_request_a_replacement_for_a_missing_complaint_photo(): void
    {
        $disk = Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $fields = [
            'title' => 'Saluran air tersumbat',
            'category' => 'infrastruktur',
            'subcategory' => 'drainase_tersumbat',
            'description' => 'Saluran tidak mengalir setelah hujan.',
            'location' => 'RT 01 / RW 01',
        ];
        $report = Report::create($fields + [
            'user_id' => $citizen->id,
            'ticket' => 'BJS-2026-FOTOUJI',
            'attachment_path' => 'report-evidence/foto-hilang.jpg',
        ]);
        $submission = $report->updates()->create([
            'user_id' => $citizen->id,
            'kind' => 'submission',
            'status' => $report->status,
            'attachment_path' => $report->attachment_path,
        ]);
        $photoUrl = route('reports.attachment', $report);
        $historyUrl = route('reports.updates.attachment', [$report, $submission]);

        $this->actingAs($admin)->get(route('staff.show', $report))->assertOk()
            ->assertSee('Foto bukti pengaduan tidak tersedia.')
            ->assertSee('Lampiran tidak tersedia.')
            ->assertDontSee($photoUrl)
            ->assertDontSee($historyUrl);
        $this->get($photoUrl)->assertNotFound();
        $this->get($historyUrl)->assertNotFound();
        $this->post(route('staff.update', $report), [
            'action' => 'request_changes',
            'expected_update' => $submission->id,
            'note' => 'Mohon unggah ulang foto bukti pengaduan.',
        ])->assertRedirect(route('staff.show', $report));

        $this->actingAs($citizen)->get(route('reports.show', $report))->assertOk()
            ->assertSee('Unggah bukti pendukung *')
            ->assertDontSee($photoUrl);
        $this->post(route('reports.supplement', $report), $fields)->assertInvalid('attachment');
        $this->post(route('reports.supplement', $report), $fields + [
            'attachment' => UploadedFile::fake()->image('bukti-baru.png'),
        ])->assertRedirect(route('reports.show', $report));

        $disk->assertExists($report->refresh()->attachment_path);
        $this->actingAs($admin)->get(route('staff.show', $report))->assertOk()
            ->assertSee('<img src="'.$photoUrl.'"', false)
            ->assertDontSee('Foto bukti pengaduan tidak tersedia.');
        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
    }
}
