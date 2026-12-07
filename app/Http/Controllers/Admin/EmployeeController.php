<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee; // Menggunakan model Employee
use App\Models\Absensi;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AbsensiNotification; // Pastikan namespace ini benar
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str; // Untuk membuat slug pada nama file
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the employees.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $query = $this->employeeQuery($request);

        // Mengambil data dengan paginasi
        $employees = $query->orderBy('name')->paginate(15)->appends(['search' => $search]);

        return view('admin.employees.index', compact('employees'));
    }

    public function exportPdf(Request $request)
    {
        $employees = $this->employeeQuery($request)->orderBy('name')->get();
        $data = [
            'employees' => $employees,
            'company_name' => Setting::getCompanyName(),
            'generated_at' => now('Asia/Jakarta'),
            'search' => $request->get('search'),
        ];

        return Pdf::loadView('admin.employees.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download('daftar-karyawan-' . now()->format('Y-m-d-H-i') . '.pdf');
    }

    private function employeeQuery(Request $request)
    {
        $query = Employee::where('role', 'karyawan');
        $search = $request->get('search');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create()
    {
        return view('admin.employees.create');
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request)
    {
        $request->merge(['work_schedule_mode' => $request->input('work_schedule_mode', 'company')]);
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validatedData = $request->validate([
            // Data Pribadi
            'nik' => 'required|string|max:20|unique:employees',
            'nip' => 'nullable|string|max:20|unique:employees',
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', 'unique:employees,email', 'unique:users,email'],
            'no_hp' => 'nullable|string|max:20',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'status_perkawinan' => 'nullable|in:belum_kawin,kawin,cerai',
            'alamat' => 'nullable|string',
            'pendidikan_terakhir' => 'nullable|string|max:100',

            // Data Kepegawaian
            'jabatan' => 'nullable|string|max:100',
            'departemen' => 'nullable|string|max:100',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'work_schedule_mode' => 'required|in:company,custom,none',
            'work_start_time' => 'required_if:work_schedule_mode,custom|nullable|date_format:H:i',
            'work_end_time' => 'required_if:work_schedule_mode,custom|nullable|date_format:H:i|after:work_start_time',
            'work_days' => 'required_if:work_schedule_mode,custom|nullable|array|min:1',
            'work_days.*' => 'required|integer|between:1,7',

            // Akun
            'password' => 'required|string|min:8|confirmed',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Validasi foto
        ], [
            // Pesan error kustom jika diperlukan
            'nik.unique' => 'NIK ini sudah digunakan.',
            'nip.unique' => 'NIP ini sudah digunakan.',
            'email.unique' => 'Email ini sudah digunakan.',
        ]);

        // Proses upload foto jika ada
        $photoPath = null;
        if ($request->hasFile('photo')) {
            // Membuat nama file yang unik
            $originalName = pathinfo($request->file('photo')->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $request->file('photo')->getClientOriginalExtension();
            $fileName = Str::slug($originalName) . '_' . time() . '.' . $extension;

            // Simpan foto ke direktori 'public/photos' (akan disimpan di storage/app/public/photos)
            $photoPath = $request->file('photo')->storeAs('photos', $fileName, 'public');
        }

        DB::transaction(function () use ($validatedData, $photoPath) {
            $user = User::create([
                'name' => trim($validatedData['name']),
                'email' => $validatedData['email'],
                'password' => $validatedData['password'],
                'role' => 'karyawan',
                'is_active' => $validatedData['status'] === 'active',
            ]);

            Employee::create([
                // Data Pribadi
                'nik' => trim($validatedData['nik']),
                'nip' => trim($validatedData['nip'] ?? '') ?: null,
                'name' => trim($validatedData['name']),
                'email' => $user->email,
                'no_hp' => trim($validatedData['no_hp'] ?? '') ?: null,
                'tempat_lahir' => trim($validatedData['tempat_lahir'] ?? '') ?: null,
                'tanggal_lahir' => $validatedData['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $validatedData['jenis_kelamin'] ?? null,
                'status_perkawinan' => $validatedData['status_perkawinan'] ?? null,
                'alamat' => $validatedData['alamat'] ?? null,
                'pendidikan_terakhir' => trim($validatedData['pendidikan_terakhir'] ?? '') ?: null,

                // Data Kepegawaian
                'jabatan' => trim($validatedData['jabatan'] ?? '') ?: null,
                'departemen' => trim($validatedData['departemen'] ?? '') ?: null,
                'tanggal_masuk' => $validatedData['tanggal_masuk'] ?? null,
                'status' => $validatedData['status'],
                'role' => 'karyawan',
                'work_schedule_mode' => $validatedData['work_schedule_mode'],
                'work_start_time' => $validatedData['work_schedule_mode'] === 'custom' ? $validatedData['work_start_time'] : null,
                'work_end_time' => $validatedData['work_schedule_mode'] === 'custom' ? $validatedData['work_end_time'] : null,
                'work_days' => $validatedData['work_schedule_mode'] === 'custom'
                    ? implode(',', $validatedData['work_days'])
                    : null,

                // Akun
                'password' => $user->password,
                'photo' => $photoPath, // Simpan path foto
            ]);
        });

        // Kirim notifikasi ke admin (opsional)
        // Anda mungkin ingin membuat notifikasi khusus untuk pembuatan karyawan
        // $admins = Employee::where('role', 'admin')->get(); // Jika admin juga menggunakan model Employee
        // foreach ($admins as $admin) {
        //     $admin->notify(new AbsensiNotification([
        //         'type' => 'employee_created',
        //         'employee_name' => $employee->name,
        //         'email' => $employee->email,
        //         'role' => $employee->role,
        //         'date' => now()->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY')
        //     ]));
        // }

        return redirect()->route('admin.employees.index')
            ->with('success', 'Karyawan baru berhasil ditambahkan.');
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        $userId = User::where('email', $employee->email)->value('id');
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $attendanceQuery = Absensi::query()
            ->where(function ($query) use ($employee, $userId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                }

                $query->orWhere('employee_id', $employee->id);
            })
            ->whereBetween('date', [$monthStart, $monthEnd]);

        $monthlyStats = (clone $attendanceQuery)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as hadir, '
                . 'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as terlambat, '
                . 'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as izin, '
                . 'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sakit, '
                . 'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as alpha',
                ['hadir', 'terlambat', 'izin', 'sakit', 'alpha']
            )
            ->first();

        return view('admin.employees.show', compact('employee', 'monthlyStats'));
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        return view('admin.employees.edit', compact('employee'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        $request->merge(['work_schedule_mode' => $request->input('work_schedule_mode', 'company')]);
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $user = User::where('email', $employee->email)->first();
        $userEmailRule = Rule::unique('users', 'email');
        if ($user) {
            $userEmailRule->ignore($user->id);
        }

        $validatedData = $request->validate([
            // Data Pribadi
            'nik' => 'required|string|max:20|unique:employees,nik,' . $employee->id,
            'nip' => 'nullable|string|max:20|unique:employees,nip,' . $employee->id,
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee->id), $userEmailRule],
            'no_hp' => 'nullable|string|max:20',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'status_perkawinan' => 'nullable|in:belum_kawin,kawin,cerai',
            'alamat' => 'nullable|string',
            'pendidikan_terakhir' => 'nullable|string|max:100',

            // Data Kepegawaian
            'jabatan' => 'nullable|string|max:100',
            'departemen' => 'nullable|string|max:100',
            'tanggal_masuk' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'work_schedule_mode' => 'required|in:company,custom,none',
            'work_start_time' => 'required_if:work_schedule_mode,custom|nullable|date_format:H:i',
            'work_end_time' => 'required_if:work_schedule_mode,custom|nullable|date_format:H:i|after:work_start_time',
            'work_days' => 'required_if:work_schedule_mode,custom|nullable|array|min:1',
            'work_days.*' => 'required|integer|between:1,7',

            // Akun
            'password' => 'nullable|string|min:8|confirmed', // Password bisa kosong jika tidak diubah
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Validasi foto
        ]);

        // Data untuk diupdate
        $updateData = [
            // Data Pribadi
            'nik' => trim($validatedData['nik']),
            'nip' => trim($validatedData['nip'] ?? '') ?: null,
            'name' => trim($validatedData['name']),
            'email' => strtolower(trim($validatedData['email'])),
            'no_hp' => trim($validatedData['no_hp'] ?? '') ?: null,
            'tempat_lahir' => trim($validatedData['tempat_lahir'] ?? '') ?: null,
            'tanggal_lahir' => $validatedData['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $validatedData['jenis_kelamin'] ?? null,
            'status_perkawinan' => $validatedData['status_perkawinan'] ?? null,
            'alamat' => $validatedData['alamat'] ?? null,
            'pendidikan_terakhir' => trim($validatedData['pendidikan_terakhir'] ?? '') ?: null,

            // Data Kepegawaian
            'jabatan' => trim($validatedData['jabatan'] ?? '') ?: null,
            'departemen' => trim($validatedData['departemen'] ?? '') ?: null,
            'tanggal_masuk' => $validatedData['tanggal_masuk'] ?? null,
            'status' => $validatedData['status'],
            'role' => 'karyawan',
            'work_schedule_mode' => $validatedData['work_schedule_mode'],
            'work_start_time' => $validatedData['work_schedule_mode'] === 'custom' ? $validatedData['work_start_time'] : null,
            'work_end_time' => $validatedData['work_schedule_mode'] === 'custom' ? $validatedData['work_end_time'] : null,
            'work_days' => $validatedData['work_schedule_mode'] === 'custom'
                ? implode(',', $validatedData['work_days'])
                : null,
        ];

        // Proses upload foto jika ada foto baru
        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }

            // Membuat nama file yang unik
            $originalName = pathinfo($request->file('photo')->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $request->file('photo')->getClientOriginalExtension();
            $fileName = Str::slug($originalName) . '_' . time() . '.' . $extension;

            // Simpan foto baru
            $photoPath = $request->file('photo')->storeAs('photos', $fileName, 'public');
            $updateData['photo'] = $photoPath;
        }

        // Update password hanya jika diisi
        if (!empty($validatedData['password'])) {
            $updateData['password'] = Hash::make($validatedData['password']);
        }

        DB::transaction(function () use ($employee, $updateData, $validatedData, $user) {
            $employee->update($updateData);

            $user = $user ?? new User();
            $user->name = $employee->name;
            $user->email = $employee->email;
            $user->role = $employee->role;
            $user->is_active = $employee->status === 'active';
            if (!empty($validatedData['password'])) {
                $user->password = $validatedData['password'];
            } elseif (!$user->exists) {
                $user->password = $employee->password;
            }
            $user->save();
        });

        // Kirim notifikasi ke admin (opsional)
        // $admins = Employee::where('role', 'admin')->get();
        // foreach ($admins as $admin) {
        //     $admin->notify(new AbsensiNotification([
        //         'type' => 'employee_updated',
        //         'employee_name' => $employee->name,
        //         'email' => $employee->email,
        //         'role' => $employee->role,
        //         'date' => now()->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY')
        //     ]));
        // }

        return redirect()->route('admin.employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        $employeeName = $employee->name;
        DB::transaction(function () use ($employee) {
            $employee->update(['status' => 'inactive']);
            User::where('email', $employee->email)->update(['is_active' => false]);
        });

        // Kirim notifikasi ke admin (opsional)
        // $admins = Employee::where('role', 'admin')->get();
        // foreach ($admins as $admin) {
        //     $admin->notify(new AbsensiNotification([
        //         'type' => 'employee_deleted',
        //         'employee_name' => $employeeName,
        //         'date' => now()->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY')
        //     ]));
        // }

        return redirect()->route('admin.employees.index')
            ->with('success', "Akun karyawan '{$employeeName}' dinonaktifkan; histori tetap tersimpan.");
    }

    public function setStatus(Request $request, Employee $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);
        $validated = $request->validate([
            'status' => 'required|in:active,inactive',
        ]);
        $active = $validated['status'] === 'active';

        DB::transaction(function () use ($employee, $active) {
            $employee->update(['status' => $active ? 'active' : 'inactive']);
            User::where('email', $employee->email)->update(['is_active' => $active]);
        });

        return redirect()->route('admin.employees.index')->with(
            'success',
            $active
                ? "Akun karyawan '{$employee->name}' berhasil diaktifkan."
                : "Akun karyawan '{$employee->name}' dinonaktifkan; histori tetap tersimpan."
        );
    }

    /**
     * Show the device information for the specified employee.
     */
    public function showDevice(Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        // Middleware sudah menangani autorisasi
        return view('admin.employees.device', compact('employee'));
    }

    /**
     * Reset the device fingerprint for the specified employee.
     */
    public function resetDevice(Employee $employee) // Menggunakan model Employee
    {
        abort_unless($employee->role === 'karyawan', 404);
        // Reset hanya field device fingerprint, IP, dan waktu login
        $employee->update([
            'device_fingerprint' => null,
            'last_login_ip' => null,
            'last_login_at' => null
        ]);

        // Kirim notifikasi ke admin (opsional)
        // $admins = Employee::where('role', 'admin')->get();
        // foreach ($admins as $admin) {
        //     $admin->notify(new AbsensiNotification([
        //         'type' => 'device_reset',
        //         'employee_name' => $employee->name,
        //         'date' => now()->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY')
        //     ]));
        // }

        return redirect()->back()->with('success', 'Device fingerprint karyawan berhasil direset.');
    }
}
