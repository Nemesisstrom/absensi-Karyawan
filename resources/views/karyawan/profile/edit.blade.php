@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 pb-2 mb-4 border-bottom">
    <div>
        <h1 class="h2 mb-1">Edit Profil</h1>
        <p class="text-muted mb-0">Kelola informasi pribadi dan keamanan akun Anda.</p>
    </div>
    <a href="{{ route('karyawan.profile.show') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke profil
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Periksa kembali data yang dimasukkan.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="card profile-card">
    <div class="card-header bg-white">
        <ul class="nav nav-tabs card-header-tabs" id="profileTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile"
                        type="button" role="tab" aria-controls="profile" aria-selected="true">
                    <i class="bi bi-person me-1" aria-hidden="true"></i> Data pribadi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password"
                        type="button" role="tab" aria-controls="password" aria-selected="false">
                    <i class="bi bi-lock me-1" aria-hidden="true"></i> Password
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content">
            <section class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
                <form action="{{ route('karyawan.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <h2 class="h5 mb-3">Informasi akun</h2>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    @if ($employee)
                        <hr class="my-4">
                        <h2 class="h5 mb-3">Data pribadi</h2>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="no_hp" class="form-label">Nomor telepon</label>
                                <input type="text" class="form-control @error('no_hp') is-invalid @enderror"
                                       id="no_hp" name="no_hp" value="{{ old('no_hp', $employee->no_hp) }}"
                                       maxlength="20" autocomplete="tel">
                                @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="pendidikan_terakhir" class="form-label">Pendidikan terakhir</label>
                                <input type="text" class="form-control @error('pendidikan_terakhir') is-invalid @enderror"
                                       id="pendidikan_terakhir" name="pendidikan_terakhir"
                                       value="{{ old('pendidikan_terakhir', $employee->pendidikan_terakhir) }}" maxlength="100">
                                @error('pendidikan_terakhir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tempat_lahir" class="form-label">Tempat lahir</label>
                                <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror"
                                       id="tempat_lahir" name="tempat_lahir"
                                       value="{{ old('tempat_lahir', $employee->tempat_lahir) }}" maxlength="100">
                                @error('tempat_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tanggal_lahir" class="form-label">Tanggal lahir</label>
                                <input type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                       id="tanggal_lahir" name="tanggal_lahir"
                                       value="{{ old('tanggal_lahir', $employee->tanggal_lahir?->format('Y-m-d')) }}"
                                       max="{{ now()->toDateString() }}">
                                @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="jenis_kelamin" class="form-label">Jenis kelamin</label>
                                <select class="form-select @error('jenis_kelamin') is-invalid @enderror"
                                        id="jenis_kelamin" name="jenis_kelamin">
                                    <option value="">Pilih jenis kelamin</option>
                                    <option value="L" @selected(old('jenis_kelamin', $employee->jenis_kelamin) === 'L')>Laki-laki</option>
                                    <option value="P" @selected(old('jenis_kelamin', $employee->jenis_kelamin) === 'P')>Perempuan</option>
                                </select>
                                @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status_perkawinan" class="form-label">Status perkawinan</label>
                                <select class="form-select @error('status_perkawinan') is-invalid @enderror"
                                        id="status_perkawinan" name="status_perkawinan">
                                    <option value="">Pilih status</option>
                                    @foreach (['belum_kawin' => 'Belum kawin', 'kawin' => 'Kawin', 'cerai' => 'Cerai'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status_perkawinan', $employee->status_perkawinan) === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status_perkawinan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 mb-3">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea class="form-control @error('alamat') is-invalid @enderror"
                                          id="alamat" name="alamat" rows="3" maxlength="5000">{{ old('alamat', $employee->alamat) }}</textarea>
                                @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endif

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a href="{{ route('karyawan.profile.show') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i> Simpan perubahan
                        </button>
                    </div>
                </form>
            </section>

            <section class="tab-pane fade" id="password" role="tabpanel" aria-labelledby="password-tab">
                <form action="{{ route('karyawan.profile.password') }}" method="POST" class="profile-password-form">
                    @csrf
                    @method('PUT')
                    <h2 class="h5 mb-3">Ubah password</h2>
                    <p class="text-muted mb-4">Gunakan password yang kuat dan jangan bagikan kepada orang lain.</p>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="current_password" class="form-label">Password saat ini <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                   id="current_password" name="current_password" autocomplete="current-password" required>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" minlength="8" autocomplete="new-password" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi password baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirmation"
                                   name="password_confirmation" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a href="{{ route('karyawan.profile.show') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i> Ubah password
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    .profile-card {
        border: 0;
        border-radius: .75rem;
        box-shadow: 0 .25rem 1.5rem rgba(23, 43, 58, .08);
    }

    .profile-card .card-header {
        border-bottom-color: #e8eef0;
        padding: .5rem 1rem 0;
    }

    .profile-card .nav-link {
        color: #667784;
        font-weight: 600;
    }

    .profile-card .nav-link.active {
        color: #087e78;
        border-color: #e8eef0 #e8eef0 #fff;
    }
</style>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const shouldShowPassword = @json($errors->has('current_password') || $errors->has('password'))
            || window.location.hash === '#password';
        if (shouldShowPassword) {
            bootstrap.Tab.getOrCreateInstance(document.getElementById('password-tab')).show();
        }
    });
</script>
@endsection
