@extends('layouts.app')

@section('title', 'Dashboard Karyawan')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Halo, {{ Auth::user()->name }}!</h1>
    <div class="text-muted">
        <i class="bi bi-calendar-event"></i> {{ now()->timezone('Asia/Jakarta')->isoFormat('dddd, D MMMM YYYY') }}
    </div>
</div>

<!-- Statistik Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-left-success shadow-sm h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Hadir Bulan Ini
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalHadir }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-check fs-2 text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-left-warning shadow-sm h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Terlambat Bulan Ini
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalTerlambat }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-clock-history fs-2 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-left-danger shadow-sm h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Tidak Hadir (Alpha) Bulan Ini
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalAlpha }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-x fs-2 text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Absen Hari Ini -->
<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 d-flex align-items-center">
                <i class="bi bi-calendar-check me-2 text-primary"></i>
                <h5 class="mb-0">Absen Hari Ini</h5>
                <div class="ms-auto text-muted small">
                    <i class="bi bi-geo-alt"></i> Lokasi Kantor
                </div>
            </div>
            <div class="card-body">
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

                @if($todayAbsensi && in_array($todayAbsensi->status, ['izin', 'sakit', 'cuti']))
                    <div class="text-center py-4">
                        <i class="bi bi-calendar2-check text-warning" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">{{ ucfirst($todayAbsensi->status) }} Hari Ini</h4>
                        <p class="text-muted mb-0">{{ $todayAbsensi->keterangan }}</p>
                    </div>
                @elseif(!$todayAbsensi || !$todayAbsensi->check_in)
                    <div class="text-center py-4">
                        <div class="mb-4">
                            <i class="bi bi-box-arrow-in-right text-success" style="font-size: 3rem;"></i>
                        </div>
                        <h4 class="mb-3">Saatnya Absen Masuk!</h4>
                        <p class="text-muted mb-4">Silakan catat kehadiran Anda hari ini.</p>
                        <p class="small text-muted mb-3">
                            @if($locationRestricted)
                                Mode lokasi Restricted aktif. Izinkan akses lokasi agar sistem dapat memvalidasi jarak Anda dari kantor.
                            @else
                                Mode lokasi Unrestricted aktif. GPS bersifat opsional dan lokasi tidak membatasi absensi.
                            @endif
                        </p>
                        
                        <div class="d-grid gap-3 col-md-6 mx-auto">
                            @if($canCheckIn)
                            <form id="checkin-form" action="{{ route('karyawan.absensi.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="type" value="in">
                                <input type="hidden" name="location" value="office">
                                <input type="hidden" name="latitude">
                                <input type="hidden" name="longitude">
                                <button id="checkin-submit" type="submit" class="btn btn-outline-success w-100">
                                    <i class="bi bi-box-arrow-in-right"></i> Absen Masuk
                                </button>
                            </form>
                            @else
                                <button type="button" class="btn btn-outline-success w-100" disabled>
                                    <i class="bi bi-lock"></i> {{ $checkInUnavailableReason }}
                                </button>
                            @endif
                        </div>
                    </div>
                @elseif($todayAbsensi->check_in && !$todayAbsensi->check_out)
                    <div class="text-center py-4">
                        <div class="mb-4">
                            <i class="bi bi-box-arrow-right text-danger" style="font-size: 3rem;"></i>
                        </div>
                        <h4 class="mb-3">Saatnya Absen Pulang!</h4>
                        <p class="text-muted mb-2">Anda masuk pada: <strong>{{ $todayAbsensi->check_in_formatted }}</strong></p>
                        <p class="text-muted mb-4">
                            @if($canCheckOut)
                                Silakan selesaikan absensi Anda.
                            @else
                                {{ $checkOutUnavailableReason }}
                            @endif
                        </p>
                        <p class="small text-muted mb-3">
                            @if($locationRestricted)
                                Mode lokasi Restricted aktif. Izinkan akses lokasi agar sistem dapat memvalidasi jarak Anda dari kantor.
                            @else
                                Mode lokasi Unrestricted aktif. GPS bersifat opsional dan lokasi tidak membatasi absensi.
                            @endif
                        </p>
                        
                        <div class="d-grid gap-3 col-md-6 mx-auto">
                            @if($canCheckOut)
                                <form id="checkout-form" action="{{ route('karyawan.absensi.store') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="type" value="out">
                                    <input type="hidden" name="location" value="office">
                                    <input type="hidden" name="latitude">
                                    <input type="hidden" name="longitude">
                                    <button type="submit" class="btn btn-outline-danger w-100">
                                        <i class="bi bi-box-arrow-right"></i> Absen Pulang
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-outline-danger w-100" disabled>
                                    <i class="bi bi-lock"></i> {{ $checkOutUnavailableReason }}
                                </button>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                        </div>
                        <h4 class="mb-3">Absensi Hari Ini Selesai!</h4>
                        <div class="row justify-content-center">
                            <div class="col-md-8">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="row text-center">
                                            <div class="col-6 border-end">
                                                <small class="text-muted">Masuk</small>
                                                <div class="fw-bold">{{ $todayAbsensi->check_in_formatted }}</div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Pulang</small>
                                                <div class="fw-bold">{{ $todayAbsensi->check_out_formatted }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="text-muted mt-3">
                            Terima kasih atas kerja keras Anda hari ini.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-calendar-plus me-2 text-primary"></i>Pengajuan Izin, Sakit, atau Cuti</h5>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger py-2" role="alert">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <form action="{{ route('karyawan.absensi.leave-request') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="leave_type" class="form-label">Jenis</label>
                            <select id="leave_type" name="type" class="form-select" required>
                                <option value="izin" {{ old('type') === 'izin' ? 'selected' : '' }}>Izin</option>
                                <option value="sakit" {{ old('type') === 'sakit' ? 'selected' : '' }}>Sakit</option>
                                <option value="cuti" {{ old('type') === 'cuti' ? 'selected' : '' }}>Cuti</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Tanggal Mulai</label>
                            <input id="start_date" type="date" name="start_date" class="form-control"
                                   min="{{ now(\App\Models\Setting::getTimezone())->toDateString() }}" value="{{ old('start_date') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">Tanggal Selesai</label>
                            <input id="end_date" type="date" name="end_date" class="form-control"
                                   min="{{ now(\App\Models\Setting::getTimezone())->toDateString() }}" value="{{ old('end_date') }}" required>
                        </div>
                        <div id="leave-reason-group" class="col-md-3">
                            <label for="leave_reason" class="form-label">Alasan <span class="text-danger">*</span></label>
                            <input id="leave_reason" type="text" name="reason" class="form-control" maxlength="255"
                                   value="{{ old('reason') }}">
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>Ajukan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const leaveType = document.getElementById('leave_type');
        const reasonGroup = document.getElementById('leave-reason-group');
        const reasonInput = document.getElementById('leave_reason');

        function updateReasonField() {
            const isPermit = leaveType.value === 'izin';
            reasonGroup.hidden = !isPermit;
            reasonInput.required = isPermit;
            reasonInput.disabled = !isPermit;
            if (!isPermit) {
                reasonInput.value = '';
            }
        }

        leaveType.addEventListener('change', updateReasonField);
        updateReasonField();
    });

    // Auto-hide alerts setelah 5 detik
    document.addEventListener('DOMContentLoaded', function () {
        const checkInForm = document.getElementById('checkin-form');
        if (checkInForm) {
            checkInForm.addEventListener('submit', function (event) {
                event.preventDefault();
                const submitButton = document.getElementById('checkin-submit');

                if (!@json($locationRestricted)) {
                    HTMLFormElement.prototype.submit.call(checkInForm);
                    return;
                }

                if (!navigator.geolocation) {
                    alert('Browser ini tidak mendukung akses lokasi yang diperlukan untuk mode Restricted.');
                    return;
                }

                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="bi bi-geo-alt"></i> Memvalidasi lokasi...';
                navigator.geolocation.getCurrentPosition(function (position) {
                    checkInForm.elements.latitude.value = position.coords.latitude;
                    checkInForm.elements.longitude.value = position.coords.longitude;
                    HTMLFormElement.prototype.submit.call(checkInForm);
                }, function (error) {
                    const message = error.code === error.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk melakukan absensi pada mode Restricted.'
                        : 'Lokasi tidak dapat diperoleh. Periksa pengaturan lokasi lalu coba lagi.';
                    alert(message);
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Absen Masuk';
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            });
        }

        const checkOutForm = document.getElementById('checkout-form');
        if (checkOutForm && @json($locationRestricted)) {
            checkOutForm.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!navigator.geolocation) {
                    alert('Browser ini tidak mendukung akses lokasi yang diperlukan untuk mode Restricted.');
                    return;
                }

                const submitButton = checkOutForm.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                navigator.geolocation.getCurrentPosition(function (position) {
                    checkOutForm.elements.latitude.value = position.coords.latitude;
                    checkOutForm.elements.longitude.value = position.coords.longitude;
                    HTMLFormElement.prototype.submit.call(checkOutForm);
                }, function (error) {
                    const message = error.code === error.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk melakukan absensi pada mode Restricted.'
                        : 'Lokasi tidak dapat diperoleh. Periksa pengaturan lokasi lalu coba lagi.';
                    alert(message);
                    submitButton.disabled = false;
                }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
            });
        }

        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                bsAlert.close();
            });
        }, 5000);
    });
</script>
@endsection