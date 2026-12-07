<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin',
                'email' => 'Sachdar@gmail.com',
                'role' => 'admin',
            ],
            [
                'nik_sequence' => 1,
                'nip_sequence' => 1,
                'legacy_nik' => '0000000000000002',
                'legacy_nip' => 'KRY-001',
                'name' => 'Karyawan 1',
                'email' => 'karyawan1@example.com',
                'role' => 'karyawan',
                'jabatan' => 'Staff',
                'departemen' => 'Operasional',
            ],
            [
                'nik_sequence' => 2,
                'nip_sequence' => 2,
                'legacy_nik' => '0000000000000003',
                'legacy_nip' => 'KRY-002',
                'name' => 'Karyawan 2',
                'email' => 'karyawan2@example.com',
                'role' => 'karyawan',
                'jabatan' => 'Staff',
                'departemen' => 'Operasional',
            ],
        ];

        foreach ($accounts as $employeeData) {
            $user = User::firstOrCreate(
                ['email' => $employeeData['email']],
                [
                    'name' => $employeeData['name'],
                    'password' => Hash::make('password'),
                    'role' => $employeeData['role'],
                ]
            );

            if ($user->role !== 'karyawan') {
                continue;
            }

            $employee = Employee::firstOrCreate(
                ['email' => $user->email],
                [
                    'nik' => $this->availableIdentifier(
                        'nik',
                        'DUMMY',
                        $employeeData['nik_sequence']
                    ),
                    'nip' => $this->availableIdentifier(
                        'nip',
                        'DEMO-',
                        $employeeData['nip_sequence']
                    ),
                    'name' => $user->name,
                    'password' => $user->password,
                    'role' => $user->role,
                    'jabatan' => 'Staff',
                    'departemen' => 'Operasional',
                    'status' => 'active',
                    'tanggal_masuk' => now()->toDateString(),
                ]
            );

            $legacyIdentifiers = [];
            if ($employee->nik === $employeeData['legacy_nik']) {
                $legacyIdentifiers['nik'] = $this->availableIdentifier(
                    'nik',
                    'DUMMY',
                    $employeeData['nik_sequence']
                );
            }
            if ($employee->nip === $employeeData['legacy_nip']) {
                $legacyIdentifiers['nip'] = $this->availableIdentifier(
                    'nip',
                    'DEMO-',
                    $employeeData['nip_sequence']
                );
            }
            if ($legacyIdentifiers !== []) {
                $employee->update($legacyIdentifiers);
            }
        }
    }

    private function availableIdentifier(string $column, string $prefix, int $sequence): string
    {
        do {
            $identifier = $prefix . str_pad((string) $sequence, 12, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Employee::where($column, $identifier)->exists());

        return $identifier;
    }
}
