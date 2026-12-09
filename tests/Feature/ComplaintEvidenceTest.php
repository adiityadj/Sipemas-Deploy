<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_chronology_documents_can_be_submitted_revised_and_downloaded_privately(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $fields = [
            'title' => 'Penerangan jalan rusak',
            'category' => 'fasilitas_umum',
            'subcategory' => 'lampu_jalan_rusak',
            'description' => 'Tiang lampu perlu diperiksa.',
            'location' => 'RT 02 / RW 01',
        ];
        $pdf = UploadedFile::fake()->createWithContent('kronologi.pdf', "%PDF-1.4\n1 0 obj\n<</Type/Catalog>>\nendobj\n%%EOF");
        $pdfUpload = new UploadedFile($pdf->getPathname(), $pdf->name, test: true);
        $renamedPdf = new UploadedFile($pdf->getPathname(), 'kronologi.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', test: true);

        $this->actingAs($citizen)->get(route('reports.create'))->assertOk()->assertSee('.pdf,.doc,.docx');
        $this->post(route('reports.store'), $fields + ['attachment' => $renamedPdf])->assertInvalid('attachment');
        $this->post(route('reports.store'), $fields + ['attachment' => $pdfUpload])->assertRedirect(route('reports.index'));

        $report = Report::query()->sole();
        $submission = $report->updates()->sole();
        $documentUrl = route('reports.attachment', $report);
        $originalUrl = route('reports.updates.attachment', [$report, $submission]);

        $this->get(route('reports.index'))->assertOk()->assertSee('Unduh bukti kronologi')
            ->assertDontSee('<img src="'.$documentUrl.'"', false);
        $this->get($documentUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename=bukti-kronologi.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $otherCitizen = User::factory()->create(['role' => 'warga']);
        $this->actingAs($otherCitizen)->get($documentUrl)->assertNotFound();
        $this->get($originalUrl)->assertNotFound();
        $this->actingAs($admin)->get(route('staff.show', $report))->assertOk()->assertSee('Unduh bukti kronologi (PDF)')
            ->assertDontSee('<img src="'.$documentUrl.'"', false);
        $this->post(route('staff.update', $report), [
            'action' => 'request_changes',
            'expected_update' => $submission->id,
            'note' => 'Tambahkan waktu kejadian pada dokumen.',
        ])->assertRedirect(route('staff.show', $report));

        $docx = UploadedFile::fake()->createWithContent('kronologi-baru.docx', $this->docxContents());
        $docxUpload = new UploadedFile($docx->getPathname(), $docx->name, test: true);
        $this->actingAs($citizen)->get(route('reports.show', $report))->assertOk()->assertSee('Ganti bukti kronologi (opsional)');
        $this->post(route('reports.supplement', $report), $fields + ['attachment' => $docxUpload])
            ->assertRedirect(route('reports.show', $report));

        $this->assertStringEndsWith('.docx', $report->refresh()->attachment_path);
        $this->get($documentUrl)->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('Content-Disposition', 'attachment; filename=bukti-kronologi.docx');
        $this->actingAs($admin)->get($originalUrl)->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=bukti-kronologi.pdf');
    }

    private function docxContents(): string
    {
        // Minimal Word document with content types, relationships, and an empty paragraph.
        return base64_decode(<<<'DOCX'
            UEsDBBQAAgAIALopil10JJxTuwAAAD4BAAATAAAAW0NvbnRlbnRfVHlwZXNdLnhtbJWQuQ7CMAyGX6XKiqgRAwNquwArMPACVuq2
            EbkUuxxvT8o1sDHa//FZrk73SFzcnPVcq0EkrgFYD+SQyxDJZ6ULyaHkMfUQUZ+xJ1guFivQwQt5mcvUoZpqSx2OVordLa/ZBF+r
            RJZVsXkZJ1atMEZrNErW4eLbH8r8TShz8unhwUSeZYOCpjpcKCXTUnHEJHt0uQ6uIbXQBj26jCgn41+80HVG0zc/tcUUNDEb3ztb
            fhWHxn/ugOfbmgdQSwMEFAACAAgAuimKXWF7L0OJAAAA8gAAAAsAAABfcmVscy8ucmVsc43POw4CIRAG4KsQDrCzWlgYoLLZ1ngB
            AsMjLo8MGPX2UlisxsJy5p98f0accdU9ltxCrI090pqb5KH3egRoJmDSbSoV80hcoaT7GMlD1eaqPcJ+ng9AW4MrsTXZYiWnxe44
            uzwr/mMX56LBUzG3hLn/qPi6GLImj13yeyEL9r2eBstBCfh4Ub0AUEsDBBQAAgAIALopil05qW7iYAAAAHcAAAARAAAAd29yZC9k
            b2N1bWVudC54bWxFjTEOgCAMAL9ifIA1Dg4E+QsCooltCcWgv1cH43S53HC6Ks/uwEClOXEnUXVq11KSAhC3BrTScQr0tIUz2vJo
            jlA5+5TZBZGNIu4w9P0IaDdqja5qZn+9TGA0fAr/ytxQSwECPwMUAAIACAC6KYpddCScU7sAAAA+AQAAEwAAAAAAAAAAAAAAtoEA
            AAAAW0NvbnRlbnRfVHlwZXNdLnhtbFBLAQI/AxQAAgAIALopil1hey9DiQAAAPIAAAALAAAAAAAAAAAAAAC2gewAAABfcmVscy8u
            cmVsc1BLAQI/AxQAAgAIALopil05qW7iYAAAAHcAAAARAAAAAAAAAAAAAAC2gZ4BAAB3b3JkL2RvY3VtZW50LnhtbFBLBQYAAAAA
            AwADALkAAAAtAgAAAAA=
            DOCX);
    }
}
