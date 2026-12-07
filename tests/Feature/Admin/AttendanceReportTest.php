<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_download_is_a_formatted_xlsx_with_time_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan', 'name' => 'Karyawan Uji']);

        Absensi::create([
            'user_id' => $employee->id,
            'date' => '2026-10-10',
            'check_in' => '08:15:00',
            'check_out' => '17:00:00',
            'status' => 'hadir',
        ]);

        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'date' => '2026-10-10 00:00:00',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.reports.generate'), [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-10',
            'employee_id' => $employee->id,
            'format' => 'excel',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('x-content-type-options', 'nosniff');

        $this->assertStringStartsWith('PK', $response->getContent());
        $this->assertStringContainsString('laporan-absensi-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $path = tempnam(sys_get_temp_dir(), 'attendance-report-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $response->getContent());

        $archive = new \ZipArchive();
        $this->assertSame(true, $archive->open($path, \ZipArchive::CHECKCONS));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $styles = $archive->getFromName('xl/styles.xml');
        $archive->close();
        unlink($path);

        $this->assertNotFalse($sheet);
        $this->assertNotFalse($styles);
        $sheetXml = simplexml_load_string($sheet);
        $stylesXml = simplexml_load_string($styles);
        $this->assertNotFalse($sheetXml);
        $this->assertNotFalse($stylesXml);
        $this->assertGreaterThan(7, count($sheetXml->sheetData->row));
        $this->assertCount(3, $stylesXml->fonts->font);
        $this->assertStringContainsString('08:15', $sheet);
        $this->assertStringContainsString('17:00', $sheet);
        $this->assertStringNotContainsString('Jam Kerja', $sheet);
        $this->assertStringNotContainsString('8 jam 45 menit', $sheet);
        $this->assertStringContainsString('Karyawan Uji', $sheet);
        $this->assertStringContainsString('state="frozen"', $sheet);
        $this->assertStringNotContainsString('2026-10-10 08:15', $sheet);
        $this->assertStringContainsString('FF243B5A', $styles);
    }

    public function test_pdf_report_downloads_with_time_only_and_formal_report_content(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan', 'name' => 'Karyawan Uji']);

        Absensi::create([
            'user_id' => $employee->id,
            'date' => '2026-10-10',
            'check_in' => '08:15:00',
            'check_out' => '17:00:00',
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.reports.generate'), [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-10',
            'employee_id' => $employee->id,
            'format' => 'pdf',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame('08:15', Absensi::firstOrFail()->check_in_formatted);
        $this->assertSame('17:00', Absensi::firstOrFail()->check_out_formatted);
    }

    public function test_export_all_excel_download_does_not_call_request_methods_on_plain_object(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.reports.export-all', ['format' => 'excel']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $response->getContent());
    }
}
