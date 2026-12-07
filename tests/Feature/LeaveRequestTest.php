<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_leave_request_is_recorded_for_each_day_and_visible_to_admin(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $admin = User::factory()->create(['role' => 'admin']);
        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(3)->toDateString();

        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'izin',
            'start_date' => $start,
            'end_date' => $end,
            'reason' => 'Urusan keluarga',
        ])->assertRedirect();

        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'date' => $start,
            'status' => 'pending',
            'leave_type' => 'izin',
            'leave_status' => 'pending',
            'leave_reason' => 'Urusan keluarga',
            'keterangan' => 'Urusan keluarga',
        ]);
        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'date' => $end,
            'status' => 'pending',
            'leave_type' => 'izin',
        ]);

        Absensi::create([
            'user_id' => $employee->id,
            'date' => today()->toDateString(),
            'status' => 'izin',
            'keterangan' => 'Urusan keluarga',
        ]);
        $this->actingAs($admin)->get(route('admin.absensis.index'))
            ->assertOk()
            ->assertSee('Izin')
            ->assertSee('Urusan keluarga');
        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Izin Hari Ini')
            ->assertSee('<h4>1</h4>', false);

        $report = $this->actingAs($admin)->post(route('admin.reports.generate'), [
            'start_date' => $start,
            'end_date' => $end,
            'employee_id' => $employee->id,
            'format' => 'excel',
        ]);
        $report->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'leave-report-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $report->getContent());
        $archive = new \ZipArchive();
        $this->assertSame(true, $archive->open($path, \ZipArchive::CHECKCONS));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $archive->close();
        unlink($path);

        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('Urusan keluarga', $sheet);
        $this->assertStringContainsString('Izin', $sheet);

        $pdf = $this->actingAs($admin)->post(route('admin.reports.generate'), [
            'start_date' => $start,
            'end_date' => $end,
            'employee_id' => $employee->id,
            'format' => 'pdf',
        ]);
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_leave_request_cannot_overwrite_an_existing_attendance(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $date = now()->addDays(1)->toDateString();
        Absensi::create([
            'user_id' => $employee->id,
            'date' => $date,
            'status' => 'hadir',
            'check_in' => '08:00:00',
        ]);

        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'izin',
            'start_date' => $date,
            'end_date' => $date,
            'reason' => 'Urusan keluarga',
        ])->assertSessionHasErrors('start_date');

        $this->assertDatabaseHas('absensis', [
            'user_id' => $employee->id,
            'date' => $date,
            'status' => 'hadir',
        ]);
    }

    public function test_admin_can_approve_or_reject_leave_and_only_approved_leave_is_exempt_from_alpha(): void
    {
        Setting::updateOrCreate(['key' => 'work_days'], ['value' => '1,2,3,4,5']);
        Setting::updateOrCreate(['key' => 'holiday_dates'], ['value' => '']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $admin = User::factory()->create(['role' => 'admin']);
        $approvedDate = now('Asia/Jakarta')->addDays(2)->toDateString();
        $rejectedDate = now('Asia/Jakarta')->addDays(3)->toDateString();

        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'cuti',
            'start_date' => $approvedDate,
            'end_date' => $approvedDate,
        ])->assertRedirect();
        $approvedId = Absensi::where('user_id', $employee->id)
            ->whereDate('date', $approvedDate)
            ->value('leave_request_id');

        $this->actingAs($admin)->post(route('admin.leave-requests.decide', [
            'requestId' => $approvedId,
            'decision' => 'approve',
        ]))->assertRedirect();

        $approvedLeave = Absensi::where('user_id', $employee->id)
            ->whereDate('date', $approvedDate)
            ->firstOrFail();
        $this->assertSame('approved', $approvedLeave->leave_status);
        $this->assertSame($admin->id, $approvedLeave->leave_decided_by);
        $this->assertNotNull($approvedLeave->leave_decided_at);
        $this->assertSame('cuti', $approvedLeave->status);
        $this->assertTrue(app(\App\Services\AttendanceScheduleService::class)
            ->hasApprovedLeave($employee->id, $approvedDate));

        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'sakit',
            'start_date' => $rejectedDate,
            'end_date' => $rejectedDate,
        ])->assertRedirect();
        $rejectedId = Absensi::where('user_id', $employee->id)
            ->whereDate('date', $rejectedDate)
            ->value('leave_request_id');

        $this->actingAs($admin)->post(route('admin.leave-requests.decide', [
            'requestId' => $rejectedId,
            'decision' => 'reject',
        ]))->assertRedirect();

        $rejectedLeave = Absensi::where('user_id', $employee->id)
            ->whereDate('date', $rejectedDate)
            ->firstOrFail();
        $this->assertSame('rejected', $rejectedLeave->leave_status);
        $this->assertSame($admin->id, $rejectedLeave->leave_decided_by);
        $this->assertFalse(app(\App\Services\AttendanceScheduleService::class)
            ->hasApprovedLeave($employee->id, $rejectedDate));
    }

    public function test_leave_reason_is_required_only_for_izin_and_the_form_hides_it_for_other_types(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $this->actingAs($employee)->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('id="leave-reason-group"', false)
            ->assertSee('reasonInput.required = isPermit', false)
            ->assertSee('reasonInput.value =', false);

        $izinDate = now('Asia/Jakarta')->addDays(2)->toDateString();
        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'izin',
            'start_date' => $izinDate,
            'end_date' => $izinDate,
        ])->assertSessionHasErrors('reason');

        $sickDate = now('Asia/Jakarta')->addDays(3)->toDateString();
        $this->actingAs($employee)->post(route('karyawan.absensi.leave-request'), [
            'type' => 'sakit',
            'start_date' => $sickDate,
            'end_date' => $sickDate,
            'reason' => 'Alasan yang tidak boleh dipakai',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sickRequest = Absensi::where('user_id', $employee->id)->whereDate('date', $sickDate)->firstOrFail();
        $this->assertSame('pending', $sickRequest->status);
        $this->assertNull($sickRequest->leave_reason);
        $this->assertNull($sickRequest->keterangan);
    }
}