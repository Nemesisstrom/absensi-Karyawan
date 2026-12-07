<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        $employee = Employee::where('email', $user->email)->first();
        return view('karyawan.profile.show', compact('user', 'employee'));
    }

    public function edit()
    {
        $user = Auth::user();
        $employee = Employee::where('email', $user->email)->first();
        return view('karyawan.profile.edit', compact('user', 'employee'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('employees', 'email')->ignore(
                Employee::where('email', $user->email)->value('id')
            )],
            'no_hp' => 'nullable|string|max:20',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date|before_or_equal:today',
            'jenis_kelamin' => 'nullable|in:L,P',
            'status_perkawinan' => 'nullable|in:belum_kawin,kawin,cerai',
            'alamat' => 'nullable|string|max:5000',
            'pendidikan_terakhir' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $employee = Employee::where('email', $user->email)->first();
            $user->update([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
            ]);

            if ($employee) {
                $employee->update([
                    'name' => $validated['name'],
                    'email' => strtolower($validated['email']),
                    'no_hp' => $validated['no_hp'] ?? null,
                    'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                    'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                    'status_perkawinan' => $validated['status_perkawinan'] ?? null,
                    'alamat' => $validated['alamat'] ?? null,
                    'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
                ]);
            }
        });

        return redirect()->route('karyawan.profile.show')->with('success', 'Profil berhasil diupdate.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $passwordHash = Hash::make($request->password);
        DB::transaction(function () use ($user, $passwordHash) {
            $user->update(['password' => $passwordHash]);
            Employee::where('email', $user->email)->update(['password' => $passwordHash]);
        });

        return back()->with('success', 'Password berhasil diubah.');
    }
}