@extends('layouts.app')

@section('title', 'Tambah Karyawan Baru')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">👤 Tambah Karyawan Baru</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="{{ route('admin.employees.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> Terdapat beberapa kesalahan dalam input:
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-person-plus"></i> Formulir Karyawan Baru</h5>
            </div>
            <div class="card-body">
                <form id="employee-create-form" action="{{ route('admin.employees.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf

                    <ul class="nav nav-tabs" id="employeeTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal" type="button" role="tab">
                                <i class="bi bi-person"></i> Data Pribadi <span class="step-state ms-1" aria-hidden="true"></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="employment-tab" data-bs-toggle="tab" data-bs-target="#employment" type="button" role="tab">
                                <i class="bi bi-briefcase"></i> Data Kepegawaian <span class="step-state ms-1" aria-hidden="true"></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="account-tab" data-bs-toggle="tab" data-bs-target="#account" type="button" role="tab">
                                <i class="bi bi-shield-lock"></i> Akun <span class="step-state ms-1" aria-hidden="true"></span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content mt-4" id="employeeTabsContent">
                        <!-- Tab Data Pribadi -->
                        <div class="tab-pane fade show active" id="personal" role="tabpanel" aria-labelledby="personal-tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nik" class="form-label">NIK <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                        <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik') }}" maxlength="20" required>
                                    </div>
                                    @error('nik')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                                    </div>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" maxlength="255" required>
                                    </div>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="no_hp" class="form-label">No. HP</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="tel" class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" maxlength="20">
                                    </div>
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                        <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" maxlength="100">
                                    </div>
                                    @error('tempat_lahir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                        <input type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
                                    </div>
                                    @error('tanggal_lahir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-gender-ambiguous"></i></span>
                                        <select class="form-select @error('jenis_kelamin') is-invalid @enderror" id="jenis_kelamin" name="jenis_kelamin">
                                            <option value="">-- Pilih --</option>
                                            <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                            <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                                        </select>
                                    </div>
                                    @error('jenis_kelamin')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="status_perkawinan" class="form-label">Status Perkawinan</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-heart"></i></span>
                                        <select class="form-select @error('status_perkawinan') is-invalid @enderror" id="status_perkawinan" name="status_perkawinan">
                                            <option value="">-- Pilih --</option>
                                            <option value="belum_kawin" {{ old('status_perkawinan') == 'belum_kawin' ? 'selected' : '' }}>Belum Kawin</option>
                                            <option value="kawin" {{ old('status_perkawinan') == 'kawin' ? 'selected' : '' }}>Kawin</option>
                                            <option value="cerai" {{ old('status_perkawinan') == 'cerai' ? 'selected' : '' }}>Cerai</option>
                                        </select>
                                    </div>
                                    @error('status_perkawinan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="alamat" class="form-label">Alamat</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-house"></i></span>
                                        <textarea class="form-control @error('alamat') is-invalid @enderror" id="alamat" name="alamat" rows="3" maxlength="2000">{{ old('alamat') }}</textarea>
                                    </div>
                                    @error('alamat')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="pendidikan_terakhir" class="form-label">Pendidikan Terakhir</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-mortarboard"></i></span>
                                        <input type="text" class="form-control @error('pendidikan_terakhir') is-invalid @enderror" id="pendidikan_terakhir" name="pendidikan_terakhir" value="{{ old('pendidikan_terakhir') }}" maxlength="100">
                                    </div>
                                    @error('pendidikan_terakhir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-3">
                                <button type="button" class="btn btn-primary" data-step-next>
                                    Lanjut ke Data Kepegawaian <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Tab Data Kepegawaian -->
                        <div class="tab-pane fade" id="employment" role="tabpanel" aria-labelledby="employment-tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nip" class="form-label">NIP</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                        <input type="text" class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" maxlength="20">
                                    </div>
                                    @error('nip')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="jabatan" class="form-label">Jabatan</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                        <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" name="jabatan" value="{{ old('jabatan') }}" maxlength="100">
                                    </div>
                                    @error('jabatan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="departemen" class="form-label">Departemen</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-diagram-3"></i></span>
                                        <input type="text" class="form-control @error('departemen') is-invalid @enderror" id="departemen" name="departemen" value="{{ old('departemen') }}" maxlength="100">
                                    </div>
                                    @error('departemen')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-calendar-plus"></i></span>
                                        <input type="date" class="form-control @error('tanggal_masuk') is-invalid @enderror" id="tanggal_masuk" name="tanggal_masuk" value="{{ old('tanggal_masuk') }}">
                                    </div>
                                    @error('tanggal_masuk')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-flag"></i></span>
                                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                            <option value="" disabled {{ old('status') ? '' : 'selected' }}>Pilih status</option>
                                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="work_schedule_mode" class="form-label">Jadwal Kerja <span class="text-danger">*</span></label>
                                    <select class="form-select @error('work_schedule_mode') is-invalid @enderror" id="work_schedule_mode" name="work_schedule_mode" required>
                                        <option value="company" {{ old('work_schedule_mode', 'company') === 'company' ? 'selected' : '' }}>Ikuti jadwal perusahaan</option>
                                        <option value="custom" {{ old('work_schedule_mode') === 'custom' ? 'selected' : '' }}>Jadwal khusus karyawan</option>
                                        <option value="none" {{ old('work_schedule_mode') === 'none' ? 'selected' : '' }}>Tidak memiliki jadwal kerja</option>
                                    </select>
                                    @error('work_schedule_mode')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div id="custom-work-schedule" class="col-12 row g-3 mx-0 px-0">
                                    <div class="col-md-6 mb-3">
                                        <label for="work_start_time" class="form-label">Jam Masuk Khusus</label>
                                        <input type="time" class="form-control @error('work_start_time') is-invalid @enderror" id="work_start_time" name="work_start_time" value="{{ old('work_start_time') }}">
                                        @error('work_start_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="work_end_time" class="form-label">Jam Pulang Khusus</label>
                                        <input type="time" class="form-control @error('work_end_time') is-invalid @enderror" id="work_end_time" name="work_end_time" value="{{ old('work_end_time') }}">
                                        @error('work_end_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Hari Kerja Khusus</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            @php($selectedDays = array_map('strval', old('work_days', [])))
                                            @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $day => $label)
                                                <label class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="work_days[]" value="{{ $day }}" {{ in_array((string) $day, $selectedDays, true) ? 'checked' : '' }}>
                                                    <span class="form-check-label">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('work_days')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-3">
                                <button type="button" class="btn btn-outline-secondary" data-step-previous>
                                    <i class="bi bi-arrow-left me-1"></i> Data Pribadi
                                </button>
                                <button type="button" class="btn btn-primary" data-step-next>
                                    Lanjut ke Akun <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Tab Akun -->
                        <div class="tab-pane fade" id="account" role="tabpanel" aria-labelledby="account-tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" maxlength="255" required>
                                    </div>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">
                                        Password minimal 8 karakter.
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="255" required>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="photo" class="form-label">Foto Profil</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-image"></i></span>
                                        <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" accept="image/jpeg,image/png,image/gif">
                                    </div>
                                    @error('photo')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">
                                        Format: JPG, PNG, GIF (Max 2MB)
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-3">
                                <button type="button" class="btn btn-outline-secondary" data-step-previous>
                                    <i class="bi bi-arrow-left me-1"></i> Data Kepegawaian
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('admin.employees.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan Karyawan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<style>
    #employeeTabs .nav-link.step-complete:not(.active) {
        color: #198754;
        border-color: #198754;
    }

    #employeeTabs .nav-link.step-complete .step-state {
        color: #198754;
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('employee-create-form');
        const scheduleMode = document.getElementById('work_schedule_mode');
        const customSchedule = document.getElementById('custom-work-schedule');
        function updateCustomSchedule() {
            const enabled = scheduleMode.value === 'custom';
            customSchedule.hidden = !enabled;
            customSchedule.querySelectorAll('input').forEach(input => {
                input.disabled = !enabled;
                input.required = enabled && ['work_start_time', 'work_end_time'].includes(input.name);
            });
            const workDays = customSchedule.querySelectorAll('input[name="work_days[]"]');
            workDays.forEach(input => input.required = false);
            if (enabled && workDays.length) workDays[0].required = true;
        }
        scheduleMode.addEventListener('change', updateCustomSchedule);
        updateCustomSchedule();
        const tabButtons = Array.from(document.querySelectorAll('#employeeTabs [data-bs-toggle="tab"]'));
        const panes = tabButtons.map(button => document.querySelector(button.dataset.bsTarget));
        const password = document.getElementById('password');
        const confirmation = document.getElementById('password_confirmation');

        function prepareField(field) {
            const label = form.querySelector(`label[for="${field.id}"]`)?.textContent.replace('*', '').trim() || 'Kolom ini';
            let message = '';

            if (field.required && !field.value.trim()) {
                message = `${label} wajib diisi.`;
            } else if (field === confirmation && confirmation.value !== password.value) {
                message = 'Konfirmasi password harus sama.';
            }

            field.setCustomValidity(message);
        }

        function firstInvalidField(index) {
            const requiredFields = Array.from(panes[index].querySelectorAll('[required]'));
            requiredFields.forEach(prepareField);
            return requiredFields.find(field => !field.checkValidity());
        }

        function updateStepIndicators() {
            tabButtons.forEach((button, index) => {
                const fields = Array.from(panes[index].querySelectorAll('[required]'));
                fields.forEach(prepareField);
                const complete = fields.length > 0 && fields.every(field => field.checkValidity());
                button.classList.toggle('step-complete', complete);
                button.querySelector('.step-state').innerHTML = complete
                    ? '<i class="bi bi-check-circle-fill"></i>'
                    : '';
            });
        }

        function showValidationMessage(index) {
            const invalidField = firstInvalidField(index);
            if (!invalidField) {
                return true;
            }

            invalidField.reportValidity();
            invalidField.focus();
            return false;
        }

        tabButtons.forEach((button, index) => {
            button.addEventListener('show.bs.tab', function (event) {
                const activeIndex = tabButtons.findIndex(tab => tab.classList.contains('active'));
                if (index > activeIndex + 1) {
                    event.preventDefault();
                    alert('Selesaikan tahap secara berurutan.');
                    return;
                }

                if (index > activeIndex && !showValidationMessage(activeIndex)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-step-next]').forEach(button => {
            button.addEventListener('click', function () {
                const activeIndex = tabButtons.findIndex(tab => tab.classList.contains('active'));
                if (activeIndex < tabButtons.length - 1 && showValidationMessage(activeIndex)) {
                    bootstrap.Tab.getOrCreateInstance(tabButtons[activeIndex + 1]).show();
                }
            });
        });

        document.querySelectorAll('[data-step-previous]').forEach(button => {
            button.addEventListener('click', function () {
                const activeIndex = tabButtons.findIndex(tab => tab.classList.contains('active'));
                if (activeIndex > 0) {
                    bootstrap.Tab.getOrCreateInstance(tabButtons[activeIndex - 1]).show();
                }
            });
        });

        form.addEventListener('input', updateStepIndicators);
        form.addEventListener('change', updateStepIndicators);
        password.addEventListener('input', updateStepIndicators);
        confirmation.addEventListener('input', updateStepIndicators);
        form.addEventListener('submit', function (event) {
            for (let index = 0; index < panes.length; index++) {
                const invalidField = firstInvalidField(index);
                if (invalidField) {
                    event.preventDefault();
                    const activeIndex = tabButtons.findIndex(tab => tab.classList.contains('active'));
                    if (activeIndex !== index) {
                        tabButtons[index].addEventListener('shown.bs.tab', () => {
                            invalidField.reportValidity();
                            invalidField.focus();
                        }, { once: true });
                        bootstrap.Tab.getOrCreateInstance(tabButtons[index]).show();
                    } else {
                        invalidField.reportValidity();
                        invalidField.focus();
                    }
                    return;
                }
            }
        });

        updateStepIndicators();

        const errorFields = document.querySelectorAll('.is-invalid');
        if (errorFields.length > 0) {
            let tabToShow = 'personal'; // default
            errorFields.forEach(field => {
                if (document.querySelector('#employment').contains(field)) {
                    tabToShow = 'employment';
                } else if (document.querySelector('#account').contains(field)) {
                    tabToShow = 'account';
                }
            });

            // Aktifkan tab yang sesuai
            if (tabToShow !== 'personal') {
                const triggerEl = document.querySelector(`[data-bs-target="#${tabToShow}"]`);
                if (triggerEl) {
                    bootstrap.Tab.getOrCreateInstance(triggerEl).show();
                }
            }
        }
    });
</script>
@endsection