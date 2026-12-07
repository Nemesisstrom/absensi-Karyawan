<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Absensi - {{ $company_name }}</title>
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

        .attendance-table {
            margin-top: 12px;
        }

        th {
            background: #243b5a;
            color: #fff;
            font-size: 8px;
            font-weight: bold;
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

        .summary-title {
            color: #243b5a;
            font-size: 10px;
            font-weight: bold;
            margin: 16px 0 7px;
        }

        .summary-table {
            width: 55%;
        }

        .summary-table td {
            padding: 5px 7px;
        }

        .summary-table td:last-child {
            font-weight: bold;
            text-align: right;
            width: 25%;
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
        <div class="report-title">LAPORAN ABSENSI KARYAWAN</div>
        <div class="report-meta">
            Periode: {{ $start_date->format('d/m/Y') }} - {{ $end_date->format('d/m/Y') }}
            &nbsp; | &nbsp; Karyawan: {{ $employee_name }}
            <br>
            Dicetak: {{ $generated_at->format('d/m/Y H:i') }} WIB
        </div>
    </header>

    <table class="attendance-table">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th width="25%">Nama Karyawan</th>
                <th width="12%">Tanggal</th>
                <th width="12%">Jam Masuk</th>
                <th width="12%">Jam Pulang</th>
                <th width="12%">Status</th>
                <th width="22%">Alasan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($absensis as $index => $absensi)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $absensi->user?->name ?? 'Tidak diketahui' }}</td>
                    <td class="center">{{ \Carbon\Carbon::parse($absensi->date)->format('d/m/Y') }}</td>
                    <td class="center">{{ $absensi->check_in_formatted }}</td>
                    <td class="center">{{ $absensi->check_out_formatted }}</td>
                    <td class="center">{{ ucfirst($absensi->status) }}</td>
                    <td>{{ $absensi->keterangan ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="8">Tidak ada data absensi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-title">RINGKASAN</div>
    <table class="summary-table">
        <tbody>
            <tr><td>Total data absensi</td><td>{{ $absensis->count() }}</td></tr>
            <tr><td>Hadir</td><td>{{ $absensis->where('status', 'hadir')->count() }}</td></tr>
            <tr><td>Terlambat</td><td>{{ $absensis->where('status', 'terlambat')->count() }}</td></tr>
            <tr><td>Alpha</td><td>{{ $absensis->where('status', 'alpha')->count() }}</td></tr>
            <tr><td>Izin</td><td>{{ $absensis->where('status', 'izin')->count() }}</td></tr>
            <tr><td>Sakit</td><td>{{ $absensis->where('status', 'sakit')->count() }}</td></tr>
            <tr><td>Cuti</td><td>{{ $absensis->where('status', 'cuti')->count() }}</td></tr>
        </tbody>
    </table>

    <div class="footer">
        Dokumen dicetak otomatis oleh sistem absensi
    </div>
</body>
</html>
