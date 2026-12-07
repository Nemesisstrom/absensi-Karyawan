<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    protected $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    public function index()
    {
        $settings = $this->settingService->getAllAsArray();
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'company_name'      => 'required|string|max:255',
            'company_address'   => 'required|string',
            'company_email'     => 'required|email',
            'company_phone'     => 'required|string',
            'work_start_time'   => 'required|date_format:H:i',
            'work_end_time'     => 'required|date_format:H:i|after:work_start_time',
            'timezone'          => 'required|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura',
            'time_format'       => 'required|in:12,24',
            'office_location'   => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $coordinates = array_map('trim', explode(',', $value));
                    if (count($coordinates) !== 2
                        || !is_numeric($coordinates[0])
                        || !is_numeric($coordinates[1])
                        || abs((float) $coordinates[0]) > 90
                        || abs((float) $coordinates[1]) > 180) {
                        $fail('Lokasi kantor harus berisi latitude dan longitude yang valid.');
                    }
                },
            ],
            'tolerance_radius'  => 'required|integer|min:1|max:100000',
            'attendance_location_mode' => 'required|in:restricted,unrestricted',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'required|integer|between:1,7',
            'holiday_dates' => 'nullable|string|max:10000',
            'company_logo'      => 'nullable|image|max:2048|mimes:jpg,jpeg,png,gif',
        ]);

        foreach (preg_split('/[\r\n,]+/', (string) $request->input('holiday_dates')) as $holiday) {
            $holiday = trim($holiday);
            if ($holiday === '') {
                continue;
            }

            $parsedDate = \DateTime::createFromFormat('!Y-m-d', $holiday);
            $dateErrors = \DateTime::getLastErrors();
            if (!$parsedDate
                || $parsedDate->format('Y-m-d') !== $holiday
                || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
                return back()->withErrors([
                    'holiday_dates' => 'Tanggal libur harus menggunakan format YYYY-MM-DD.',
                ])->withInput();
            }
        }

        // Simpan logo jika ada
        if ($request->hasFile('company_logo')) {
            $path = $request->file('company_logo')->store('logos', 'public');
            $this->settingService->set('company_logo', '/storage/' . $path);
        }

        // Simpan semua setting
        $this->settingService->setMultiple([
            'company_name'        => $request->company_name,
            'company_address'     => $request->company_address,
            'company_email'       => $request->company_email,
            'company_phone'       => $request->company_phone,
            'work_start_time'     => $request->work_start_time . ':00',
            'work_end_time'       => $request->work_end_time . ':00',
            'timezone'            => $request->timezone,
            'time_format'         => $request->time_format,
            'office_location'     => $request->office_location,
            'tolerance_radius'    => $request->tolerance_radius,
            'attendance_location_mode' => $request->attendance_location_mode,
            'work_days' => implode(',', array_unique(array_map('intval', $request->work_days))),
            'holiday_dates' => implode("\n", array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $request->holiday_dates)))),
        ]);

        return redirect()->back()->with('success', 'Pengaturan berhasil disimpan!');
    }
}
