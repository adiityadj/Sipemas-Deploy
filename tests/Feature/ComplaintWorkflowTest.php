<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizens_register_and_sign_in_by_email_without_getting_staff_access(): void
    {
        Storage::fake('local');
        $this->get(route('register'))->assertOk()
            ->assertSee('name="email"', false)
            ->assertDontSee('name="nik"', false);
        $this->get(route('login'))->assertOk()
            ->assertDontSee('Lupa kata sandi?')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('name="identifier"', false);

        $credentials = [
            'name' => 'Warga Uji',
            'email' => ' Warga.Uji@EXAMPLE.COM ',
            'phone' => '0800-000-0000',
            'address' => 'Alamat Pengujian RT 01 / RW 01',
            'password' => 'sandi-uji-acak',
            'password_confirmation' => 'sandi-uji-acak',
            'role' => 'admin',
        ];
        $this->post(route('register'), [...$credentials, 'ktp_photo' => UploadedFile::fake()->image('ktp.jpg')])
            ->assertRedirect(route('residency.show'));
        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('warga', $user->role);
        $this->assertSame('warga.uji@example.com', $user->email);
        $this->assertNotSame($credentials['address'], DB::table('users')->value('address'));
        $this->get(route('staff.index'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('register'), [
            ...$credentials,
            'email' => 'warga.uji@example.com',
            'ktp_photo' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertSessionHasErrors('email');
        $this->assertSame([$user->residency_ktp_path], Storage::disk('local')->allFiles('residency-ktp'));
        $this->post(route('login'), [
            'email' => $credentials['email'],
            'password' => 'sandi-keliru',
        ])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post(route('login'), [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ])->assertRedirect(route('residency.show'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_complaint_flows_from_citizen_to_admin_and_officer_to_resolution(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'warga']);
        $otherCitizen = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $villageHead = User::factory()->create(['role' => 'kades']);

        $this->get(route('reports.create'))->assertRedirect(route('login'));
        $this->actingAs($citizen)->get(route('reports.create'))->assertOk()
            ->assertSee('Lampu Jalan Mati')
            ->assertSee('Residu Pemilahan Sampah')
            ->assertDontSee('Lampu penerangan jalan tidak menyala.')
            ->assertDontSee('id="subcategory-hint"', false);
        $this->post(route('reports.store'), [])->assertSessionHasErrors(['title', 'subcategory', 'attachment']);
        $this->post(route('reports.store'), [
            'title' => 'Kategori tidak cocok',
            'category' => 'infrastruktur',
            'subcategory' => 'lampu_jalan_mati',
            'description' => 'Uraian pengujian subkategori.',
            'location' => 'Gang Pengujian RT 01 / RW 01',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertInvalid('subcategory');
        $this->assertDatabaseCount('reports', 0);
        $this->post(route('reports.store'), [
            'title' => 'Saluran air uji',
            'category' => 'infrastruktur',
            'subcategory' => 'drainase_tersumbat',
            'description' => 'Uraian pengujian alur pengaduan.',
            'location' => 'Gang Pengujian RT 01 / RW 01',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('reports.index'));

        $report = Report::query()->sole();
        $originalPhoto = $report->attachment_path;
        $otherReport = $report->replicate(['user_id', 'ticket', 'attachment_path']);
        $otherReport->fill([
            'user_id' => $otherCitizen->id,
            'ticket' => 'BJS-2026-PRIVATE01',
            'title' => 'Laporan warga lain',
            'status' => 'selesai',
        ])->save();

        $this->get(route('reports.index', ['ticket' => $report->ticket]))->assertOk()
            ->assertViewHas('kpis', fn (array $kpis): bool => array_column($kpis, 'value') === [1, 1, 0, 0])
            ->assertSee($report->ticket)
            ->assertSee($report->description)
            ->assertSee($report->location)
            ->assertSee('ticket-selected')
            ->assertSee('<img src="'.route('reports.attachment', $report).'"', false)
            ->assertDontSee($otherReport->title)
            ->assertDontSee('data-tilt=', false);
        $this->get(route('reports.show', $report))->assertOk()
            ->assertSee($report->title)->assertSee('Drainase Tersumbat');
        $this->get(route('reports.attachment', $report))->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($otherCitizen)->get(route('reports.show', $report))->assertNotFound();
        $this->get(route('reports.attachment', $report))->assertNotFound();

        $this->actingAs($admin)->get(route('staff.index'))->assertOk()->assertSee($report->ticket);
        $this->get(route('staff.show', $report))->assertOk()
            ->assertSee('name="action" value="assign"', false)
            ->assertSee('role="switch" aria-checked="false"', false);
        $this->staffAction($report, 'request_changes', [
            'category' => 'infrastruktur',
            'note' => 'Tambahkan patokan lokasi.',
        ])->assertRedirect(route('staff.show', $report));
        $this->assertSame('perlu_perbaikan', $report->refresh()->status);

        $this->actingAs($citizen)->get(route('reports.show', $report))->assertOk()
            ->assertSee('Tambahkan patokan lokasi.')
            ->assertSee('name="subcategory"', false)
            ->assertDontSee('Lampu penerangan jalan tidak menyala.')
            ->assertDontSee('id="subcategory-hint"', false);
        $this->post(route('reports.supplement', $report), [
            'title' => 'Residu pemilahan sampah uji',
            'category' => 'lingkungan',
            'subcategory' => 'residu_pemilahan_sampah',
            'description' => 'Uraian laporan telah direvisi.',
            'location' => 'Gang Pengujian setelah simpang',
            'attachment' => UploadedFile::fake()->image('tambahan.png'),
        ])->assertRedirect(route('reports.show', $report));
        $this->assertSame('menunggu_verifikasi', $report->refresh()->status);
        $this->assertSame('Gang Pengujian setelah simpang', $report->location);
        $this->assertSame('Residu pemilahan sampah uji', $report->title);
        $this->assertSame('residu_pemilahan_sampah', $report->subcategory);
        $this->assertSame('Uraian laporan telah direvisi.', $report->description);
        $this->assertNotSame($originalPhoto, $report->attachment_path);
        $oldEvidence = $report->updates()->where('attachment_path', $originalPhoto)->sole();
        $this->get(route('reports.updates.attachment', [$report, $oldEvidence]))
            ->assertOk()->assertHeader('content-type', 'image/jpeg');

        $this->actingAs($admin);
        $this->staffAction($report, 'assign')->assertInvalid('note');
        $this->get(route('staff.show', $report))->assertOk()
            ->assertSee('Residu Pemilahan Sampah')
            ->assertSee('role="switch" aria-checked="false"', false);
        $this->staffAction($report, 'assign', [
            'category' => 'sosial',
            'assigned_to' => $admin->id,
            'note' => 'Periksa aliran saluran.',
        ])->assertRedirect(route('staff.show', $report));
        $this->assertSame('ditugaskan', $report->refresh()->status);
        $this->assertSame($officer->id, $report->assigned_to);
        $this->assertSame('lingkungan', $report->category);
        $this->get(route('staff.show', $report))->assertOk()
            ->assertSee('role="switch" aria-checked="true" disabled', false);

        $otherOfficer = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($otherOfficer)->get(route('staff.show', $report))->assertNotFound();
        $this->get(route('reports.attachment', $report))->assertNotFound();
        $this->actingAs($officer)->get(route('staff.index'))->assertOk()->assertSee($report->ticket);
        $this->get(route('staff.show', $report))->assertOk();
        $this->staffAction($report, 'accept')->assertRedirect(route('staff.show', $report));
        $this->assertSame('sedang_ditangani', $report->refresh()->status);

        $this->staffAction($report, 'progress', [
            'progress' => 40,
            'note' => 'Penyumbat telah ditemukan.',
        ])->assertRedirect(route('staff.show', $report));
        $this->staffAction($report, 'progress', [
            'progress' => 50,
            'note' => 'Formulir lama.',
            'expected_update' => 0,
        ])->assertSessionHasErrors('action');
        $this->staffAction($report, 'submit_result', [
            'note' => 'Saluran telah dibersihkan.',
            'attachment' => UploadedFile::fake()->image('hasil.png'),
        ])->assertRedirect(route('staff.show', $report));
        $this->assertSame('menunggu_pemeriksaan', $report->refresh()->status);

        $this->actingAs($admin)->get(route('staff.show', $report))->assertOk()->assertSee('Saluran telah dibersihkan.');
        $this->staffAction($report, 'finish', ['note' => 'Hasil penanganan telah diperiksa.'])
            ->assertRedirect(route('staff.show', $report));
        $this->assertSame('selesai', $report->refresh()->status);
        $result = $report->updates()->where('kind', 'submit_result')->sole();

        $this->actingAs($villageHead)->get(route('staff.index'))->assertOk()->assertSee($report->ticket);
        $this->get(route('staff.show', $report))->assertOk();
        $this->staffAction($report, 'guidance', ['note' => 'Arahan internal untuk pengawasan berikutnya.'])
            ->assertRedirect(route('staff.show', $report));

        $this->actingAs($citizen)->get(route('reports.show', $report))->assertOk()
            ->assertSee('Saluran telah dibersihkan.')
            ->assertDontSee('Arahan internal untuk pengawasan berikutnya.');
        $this->get(route('reports.updates.attachment', [$report, $result]))->assertOk();
        $this->post(route('logout'));
        $this->get(route('reports.track', ['ticket' => strtolower($report->ticket)]))->assertOk()
            ->assertSee($report->ticket)
            ->assertSee('Selesai')
            ->assertSee('Tahap Penanganan')
            ->assertSee('aria-current="step"', false)
            ->assertDontSee($report->title)
            ->assertDontSee($report->description)
            ->assertDontSee($report->location)
            ->assertDontSee(route('reports.attachment', $report));
        $this->get(route('reports.attachment', $report))->assertRedirect(route('login'));
    }

    public function test_admin_categories_exclude_lainnya_without_hiding_old_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create(['role' => 'warga']);
        $oldReport = Report::query()->create([
            'user_id' => $citizen->id,
            'ticket' => 'BJS-2026-LEGACY',
            'title' => 'Pengaduan lama',
            'category' => 'lainnya',
            'description' => 'Uraian pengaduan lama.',
            'location' => 'Gang Pengujian',
        ]);
        $currentReport = $oldReport->replicate();
        $currentReport->fill([
            'ticket' => 'BJS-2026-CURRENT',
            'category' => 'infrastruktur',
            'subcategory' => 'jalan_rusak',
        ])->save();

        $this->actingAs($admin)->get(route('staff.index', ['category' => 'lainnya']))
            ->assertOk()
            ->assertDontSee('value="lainnya"', false)
            ->assertSee($oldReport->ticket)
            ->assertSee($currentReport->ticket);
        $this->get(route('staff.index', ['category' => 'infrastruktur']))
            ->assertOk()
            ->assertDontSee($oldReport->ticket)
            ->assertSee($currentReport->ticket);
    }

    private function staffAction(Report $report, string $action, array $fields = [])
    {
        return $this->post(route('staff.update', $report), [
            'action' => $action,
            'expected_update' => (int) $report->updates()->max('id'),
            ...$fields,
        ]);
    }
}
