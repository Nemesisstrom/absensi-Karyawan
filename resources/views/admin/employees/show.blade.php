@extends('layouts.app')

@section('title', 'Detail Karyawan - ' . $employee->name)

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">👤 Detail Karyawan</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="{{ route('admin.employees.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="{{ route('admin.employees.edit', $employee->id) }}" class="btn btn-sm btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('admin.employees.status', $employee) }}" method="POST" class="d-inline">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $employee->status === 'active' ? 'inactive' : 'active' }}">
                <button type="submit" class="btn btn-sm btn-{{ $employee->status === 'active' ? 'danger' : 'success' }}" data-confirm="{{ $employee->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }} akun karyawan {{ $employee->name }}?">
                    <i class="bi bi-person-{{ $employee->status === 'active' ? 'x' : 'check' }}"></i> {{ $employee->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
        </div>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row">
    <!-- Profil Karyawan -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center">
                <div class="mb-3">
                    <div class="avatar avatar-xl mx-auto">
                        <div class="avatar-content bg-{{ $employee->avatar_color }} text-white rounded-circle" style="width: 80px; height: 80px; font-size: 2rem;">
                            {{ $employee->initials }}
                        </div>
                    </div>
                </div>
                <h4>{{ $employee->name }}</h4>
                <p class="text-muted mb-1">{{ $employee->jabatan ?? '-' }}</p>
                <p class="text-muted">{{ $employee->departemen ?? '-' }}</p>
                
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0"><i class="bi bi-bar-chart me-1"></i> Statistik Bulan Ini</h5>
                    <span class="small text-muted">{{ now()->isoFormat('MMMM YYYY') }}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row row-cols-2 g-2">
                    <div class="col">
                        <div class="h-100 p-3 border-start border-4 border-success bg-light rounded-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="small text-muted">Hadir</div>
                                    <div class="h4 mb-0 fw-bold text-success" data-statistic="hadir">{{ $monthlyStats->hadir }}</div>
                                </div>
                                <i class="bi bi-calendar-check text-success fs-5"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="h-100 p-3 border-start border-4 border-warning bg-light rounded-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="small text-muted">Terlambat</div>
                                    <div class="h4 mb-0 fw-bold text-warning" data-statistic="terlambat">{{ $monthlyStats->terlambat }}</div>
                                </div>
                                <i class="bi bi-clock-history text-warning fs-5"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="h-100 p-3 border-start border-4 border-info bg-light rounded-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="small text-muted">Izin</div>
                                    <div class="h4 mb-0 fw-bold text-info" data-statistic="izin">{{ $monthlyStats->izin }}</div>
                                </div>
                                <i class="bi bi-calendar2-minus text-info fs-5"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="h-100 p-3 border-start border-4 border-primary bg-light rounded-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="small text-muted">Sakit</div>
                                    <div class="h4 mb-0 fw-bold text-primary" data-statistic="sakit">{{ $monthlyStats->sakit }}</div>
                                </div>
                                <i class="bi bi-heart-pulse text-primary fs-5"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="h-100 p-3 border-start border-4 border-danger bg-light rounded-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="small text-muted">Alpha</div>
                                    <div class="h4 mb-0 fw-bold text-danger" data-statistic="alpha">{{ $monthlyStats->alpha }}</div>
                                </div>
                                <i class="bi bi-calendar-x text-danger fs-5"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Informasi Detail -->
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-person-vcard"></i> Informasi Pribadi</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">NIK</label>
                        <div>{{ $employee->nik ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">NIP</label>
                        <div>{{ $employee->nip ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Email</label>
                        <div>{{ $employee->email }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">No. HP</label>
                        <div>{{ $employee->no_hp_formatted }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Tempat, Tanggal Lahir</label>
                        <div>{{ $employee->tempat_lahir ?? '-' }}, {{ $employee->tanggal_lahir_formatted }}</div>
                        <small class="text-muted">(Usia: {{ $employee->age }} tahun)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Jenis Kelamin</label>
                        <div><i class="{{ $employee->jenis_kelamin_icon }}"></i> {{ $employee->jenis_kelamin == 'L' ? 'Laki-laki' : ($employee->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Status Perkawinan</label>
                        <div>{{ $employee->status_perkawinan_formatted }}</div>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="small text-muted">Alamat</label>
                        <div>{{ $employee->alamat_singkat }}</div>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="small text-muted">Pendidikan Terakhir</label>
                        <div>{{ $employee->pendidikan_terakhir_singkat }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-briefcase"></i> Informasi Kepegawaian</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Jabatan</label>
                        <div>{{ $employee->jabatan ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Departemen</label>
                        <div>{{ $employee->departemen ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Tanggal Masuk</label>
                        <div>{{ $employee->tanggal_masuk_formatted }}</div>
                        <small class="text-muted">(Masa Kerja: {{ $employee->masa_kerja }})</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Status</label>
                        <div>
                            <span class="badge bg-{{ $employee->status_badge_color }}">{{ ucfirst($employee->status) }}</span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Role</label>
                        <div>
                            <span class="badge bg-{{ $employee->role_badge_color }}">{{ ucfirst($employee->role) }}</span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small text-muted">Terakhir Login</label>
                        <div>{{ $employee->last_login_at_formatted }}</div>
                        <small class="text-muted">IP: {{ $employee->last_login_ip ?? '-' }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
document.querySelectorAll('form[action*="/status"]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.querySelector('[data-confirm]').dataset.confirm)) {
            event.preventDefault();
        }
    });
});
</script>
@endsection