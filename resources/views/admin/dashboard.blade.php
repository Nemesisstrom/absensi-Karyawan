@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">📊 Dashboard Admin</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan
        </a>
    </div>
</div>

<div class="row g-3 g-xl-4 mb-4 dashboard-stat-cards">
    @foreach ([
        ['title' => 'Total Karyawan', 'value' => $totalKaryawan, 'hint' => 'Terdaftar', 'icon' => 'bi-people-fill', 'color' => 'primary'],
        ['title' => 'Hadir Hari Ini', 'value' => $hadirHariIni, 'hint' => 'Termasuk terlambat', 'icon' => 'bi-calendar-check-fill', 'color' => 'success'],
        ['title' => 'Tidak Hadir', 'value' => $tidakHadir, 'hint' => 'Status alpha', 'icon' => 'bi-calendar-x-fill', 'color' => 'danger'],
    ] as $stat)
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card dashboard-stat-card dashboard-stat-{{ $stat['color'] }} h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="min-w-0">
                        <div class="dashboard-stat-title">{{ $stat['title'] }}</div>
                        <div class="dashboard-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="dashboard-stat-hint">{{ $stat['hint'] }}</div>
                    </div>
                    <div class="dashboard-stat-icon">
                        <i class="bi {{ $stat['icon'] }}"></i>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <!-- Statistik Absensi Harian -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <i class="bi bi-graph-up me-2 text-primary"></i>
                <h5 class="mb-0 me-auto">Statistik Absensi Harian</h5>
                <span class="text-muted small">7 hari terakhir</span>
            </div>
            <div class="card-body">
                <div class="attendance-chart-container">
                    <canvas id="dailyAttendanceChart" aria-label="Grafik statistik absensi harian 7 hari terakhir" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Absensi Hari Ini -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-calendar-week text-primary"></i> Hari Ini
                </h5>
                <span class="text-muted small">{{ now()->timezone('Asia/Jakarta')->isoFormat('D MMM') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Nama</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($absensiHariIni as $absensi)
                                <tr>
                                    <td>{{ $absensi->user?->name ?? 'Tidak diketahui' }}</td>
                                    <td>
                                        <span class="badge bg-{{ in_array($absensi->status, ['hadir', 'terlambat']) ? 'success' : ($absensi->status == 'alpha' ? 'danger' : 'warning') }} rounded-pill px-2">
                                            {{ ucfirst($absensi->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-3">
                                        <i class="bi bi-calendar2-x"></i> Tidak ada data absensi
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statistics = @json($dailyStatistics);
    const canvas = document.getElementById('dailyAttendanceChart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: statistics.map((day) => day.label),
            datasets: [
                {
                    label: 'Hadir',
                    data: statistics.map((day) => day.hadir),
                    borderColor: '#168a62',
                    backgroundColor: 'rgba(22, 138, 98, 0.12)',
                    pointBackgroundColor: '#168a62',
                    tension: 0.35,
                    fill: true,
                },
                {
                    label: 'Terlambat',
                    data: statistics.map((day) => day.terlambat),
                    borderColor: '#e49b17',
                    backgroundColor: '#e49b17',
                    pointBackgroundColor: '#e49b17',
                    tension: 0.35,
                },
                {
                    label: 'Alpha',
                    data: statistics.map((day) => day.alpha),
                    borderColor: '#d94b45',
                    backgroundColor: '#d94b45',
                    pointBackgroundColor: '#d94b45',
                    tension: 0.35,
                },
                {
                    label: 'Izin',
                    data: statistics.map((day) => day.izin),
                    borderColor: '#3983c6',
                    backgroundColor: '#3983c6',
                    pointBackgroundColor: '#3983c6',
                    tension: 0.35,
                },
                {
                    label: 'Sakit',
                    data: statistics.map((day) => day.sakit),
                    borderColor: '#8164b8',
                    backgroundColor: '#8164b8',
                    pointBackgroundColor: '#8164b8',
                    tension: 0.35,
                },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.dataset.label}: ${context.raw} orang`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                    },
                    title: {
                        display: true,
                        text: 'Jumlah karyawan',
                    },
                }
            }
        }
    });
});
</script>

<style>
.dashboard-stat-card {
    border: 1px solid #e8edf3;
    border-left: 4px solid currentColor;
    border-radius: 0.85rem;
    box-shadow: 0 0.25rem 1rem rgba(36, 50, 71, 0.06);
}
.dashboard-stat-primary {
    border-left-color: #3976cf;
}
.dashboard-stat-success {
    border-left-color: #168a62;
}
.dashboard-stat-danger {
    border-left-color: #d94b45;
}
.dashboard-stat-title {
    color: #64748b;
    font-size: 0.85rem;
    font-weight: 600;
}
.dashboard-stat-value {
    color: #243247;
    font-size: clamp(1.65rem, 4vw, 2rem);
    font-weight: 700;
    line-height: 1.3;
}
.dashboard-stat-hint {
    color: #8290a2;
    font-size: 0.75rem;
}
.dashboard-stat-icon {
    align-items: center;
    background: #edf3fc;
    border-radius: 0.8rem;
    color: #3976cf;
    display: inline-flex;
    flex: 0 0 48px;
    font-size: 1.25rem;
    height: 48px;
    justify-content: center;
    margin-left: 0.75rem;
    width: 48px;
}
.dashboard-stat-success .dashboard-stat-icon {
    background: #eaf7f1;
    color: #168a62;
}
.dashboard-stat-danger .dashboard-stat-icon {
    background: #fff0ef;
    color: #d94b45;
}
.attendance-chart-container {
    height: 320px;
    position: relative;
}
@media (max-width: 575.98px) {
    .dashboard-stat-cards {
        --bs-gutter-x: 0.75rem;
    }
    .dashboard-stat-card .card-body {
        text-align: left;
    }
    .attendance-chart-container {
        height: 280px;
    }
}

/* Card Hover Effect */
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
    transition: all 0.3s ease;
}

/* Table Styling */
.table th, .table td {
    vertical-align: middle;
    font-size: 0.875rem;
}

/* Badge Styling */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.5em 0.7em;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .card-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .card-body {
        text-align: center;
    }
    .fs-3 {
        font-size: 1.75rem !important;
    }
}
</style>
@endsection