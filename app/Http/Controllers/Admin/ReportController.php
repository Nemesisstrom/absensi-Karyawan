<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Absensi;
use App\Models\Setting;
use App\Services\AttendanceReportExcel;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index()
    {
        $employees = User::where('role', 'karyawan')->get();
        return view('admin.reports.index', compact('employees'));
    }

    public function generate(Request $request, AttendanceScheduleService $schedule)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'employee_id' => 'nullable|exists:users,id',
            'format' => 'required|in:pdf,excel'
        ]);

        $query = Absensi::with('user')
            ->whereBetween('date', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay(),
            ]);

        if ($request->filled('employee_id')) {
            $query->where('user_id', $request->employee_id);
        }

        $absensis = $this->eligibleReportRows($query->orderBy('date')->orderBy('user_id')->get(), $schedule);

        if ($request->format === 'pdf') {
            return $this->generatePDF($absensis, $request);
        } else {
            return $this->generateExcel($absensis, $request);
        }
    }

    protected function generatePDF($absensis, $request)
    {
        $data = [
            'absensis' => $absensis,
            'start_date' => Carbon::parse($request->start_date),
            'end_date' => Carbon::parse($request->end_date),
            'employee_name' => $request->employee_id
                ? User::find($request->employee_id)?->name ?? 'Karyawan tidak ditemukan'
                : 'Semua karyawan',
            'company_name' => Setting::getCompanyName(),
            'generated_at' => Carbon::now('Asia/Jakarta'),
        ];

        $pdf = PDF::loadView('admin.reports.pdf', $data)->setPaper('a4', 'landscape');
        $filename = 'laporan-absensi-' . now()->format('Y-m-d-H-i') . '.pdf';
        return $pdf->download($filename);
    }

    protected function generateExcel($absensis, $request)
    {
        $filename = 'laporan-absensi-' . now()->format('Y-m-d-H-i') . '.xlsx';
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $employeeName = $request->filled('employee_id')
            ? User::find($request->employee_id)?->name ?? 'Karyawan tidak ditemukan'
            : 'Semua karyawan';

        $contents = (new AttendanceReportExcel())->create($absensis, [
            'company_name' => Setting::getCompanyName(),
            'start_date' => Carbon::parse($request->start_date),
            'end_date' => Carbon::parse($request->end_date),
            'employee_name' => $employeeName,
            'generated_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return response($contents, 200, $headers)->header(
            'Content-Disposition',
            'attachment; filename="' . $filename . '"'
        );
    }

    // Method untuk export semua data tanpa filter
    public function exportAll(Request $request, AttendanceScheduleService $schedule)
    {
        $validated = $request->validate([
            'format' => 'nullable|in:pdf,excel',
        ]);
        $format = $validated['format'] ?? 'excel';

        $startDate = now(Setting::getTimezone())->subDays(30)->toDateString();
        $endDate = now(Setting::getTimezone())->toDateString();
        $absensis = $this->eligibleReportRows(
            Absensi::with('user')
                ->whereBetween('date', [$startDate, $endDate])
                ->orderBy('date', 'desc')
                ->limit(1000)
                ->get(),
            $schedule
        );

        $requestData = new Request([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'employee_id' => '',
        ]);

        if ($format === 'pdf') {
            return $this->generatePDF($absensis, $requestData);
        } else {
            return $this->generateExcel($absensis, $requestData);
        }
    }

    private function eligibleReportRows($absensis, AttendanceScheduleService $schedule)
    {
        return $absensis->filter(fn (Absensi $absensi) => $schedule->isEligibleAlpha($absensi))->values();
    }
}
