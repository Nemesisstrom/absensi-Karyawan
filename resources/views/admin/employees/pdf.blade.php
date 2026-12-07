<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Karyawan - {{ $company_name }}</title>
    <style>
        @page {
            margin: 28px 30px 42px;
        }

        body {
            color: #243247;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .header {
            border-bottom: 2px solid #243b5a;
            margin-bottom: 15px;
            padding-bottom: 10px;
            text-align: center;
        }

        .company-name {
            color: #243b5a;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .report-title {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .report-meta {
            color: #536276;
            font-size: 8px;
            line-height: 1.6;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background: #243b5a;
            color: #fff;
            font-size: 8px;
            padding: 7px 5px;
            text-align: center;
        }

        td {
            border-bottom: 1px solid #d9e0e8;
            padding: 6px 5px;
            vertical-align: middle;
        }

        tbody tr:nth-child(even) {
            background: #f3f6f9;
        }

        .center {
            text-align: center;
        }

        .empty {
            color: #64748b;
            padding: 16px;
            text-align: center;
        }

        .footer {
            bottom: -25px;
            color: #64748b;
            font-size: 8px;
            position: fixed;
            text-align: right;
            width: 100%;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="company-name">{{ $company_name }}</div>
        <div class="report-title">DAFTAR KARYAWAN</div>
        <div class="report-meta">
            Total karyawan: {{ $employees->count() }}
            @if($search)
                &nbsp; | &nbsp; Pencarian: {{ $search }}
            @endif
            <br>
            Dicetak: {{ $generated_at->format('d/m/Y H:i') }} WIB
        </div>
    </header>

    <table>
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th width="13%">NIK</th>
                <th width="11%">NIP</th>
                <th width="18%">Nama Karyawan</th>
                <th width="20%">Email</th>
                <th width="12%">Jabatan</th>
                <th width="13%">Departemen</th>
                <th width="8%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $index => $employee)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $employee->nik ?: '-' }}</td>
                    <td>{{ $employee->nip ?: '-' }}</td>
                    <td>{{ $employee->name }}</td>
                    <td>{{ $employee->email }}</td>
                    <td>{{ $employee->jabatan ?: '-' }}</td>
                    <td>{{ $employee->departemen ?: '-' }}</td>
                    <td class="center">{{ $employee->status === 'active' ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="8">Tidak ada data karyawan ditemukan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dokumen dicetak otomatis oleh sistem absensi</div>
</body>
</html>
