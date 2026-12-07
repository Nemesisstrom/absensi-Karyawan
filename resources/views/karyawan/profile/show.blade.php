@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 pb-2 mb-4 border-bottom">
    <div>
        <h1 class="h2 mb-1">Profil Saya</h1>
        <p class="text-muted mb-0">Informasi akun dan data pribadi Anda.</p>
    </div>
    <a href="{{ route('karyawan.profile.edit') }}" class="btn btn-primary">
        <i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit profil
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <section class="card profile-card h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    @if ($user->profile_photo_path)
                        <img src="{{ asset('storage/' . $user->profile_photo_path) }}"
                             alt="Foto profil {{ $user->name }}" class="profile-avatar">
                    @else
                        <div class="profile-avatar profile-avatar-placeholder" aria-hidden="true">
                            {{ mb_substr($user->name, 0, 1) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h2 class="h4 mb-1 text-break">{{ $user->name }}</h2>
                        <p class="text-muted mb-0 text-break">{{ $user->email }}</p>
                    </div>
                </div>

                <h3 class="h6 text-uppercase text-muted profile-section-title">Data akun</h3>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="profile-field-label">Nama lengkap</div>
                        <div>{{ $user->name }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="profile-field-label">Email</div>
                        <div class="text-break">{{ $user->email }}</div>
                    </div>
                </div>

                @if ($employee)
                    <h3 class="h6 text-uppercase text-muted profile-section-title">Data pribadi</h3>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="profile-field-label">Nomor telepon</div>
                            <div>{{ $employee->no_hp ?: '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-field-label">Pendidikan terakhir</div>
                            <div>{{ $employee->pendidikan_terakhir ?: '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-field-label">Tempat lahir</div>
                            <div>{{ $employee->tempat_lahir ?: '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-field-label">Tanggal lahir</div>
                            <div>{{ $employee->tanggal_lahir?->isoFormat('D MMMM YYYY') ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-field-label">Jenis kelamin</div>
                            <div>{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$employee->jenis_kelamin] ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-field-label">Status perkawinan</div>
                            <div>{{ ['belum_kawin' => 'Belum kawin', 'kawin' => 'Kawin', 'cerai' => 'Cerai'][$employee->status_perkawinan] ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="profile-field-label">Alamat</div>
                            <div class="text-break">{{ $employee->alamat ?: '-' }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="card profile-card h-100">
            <div class="card-body p-4">
                <h2 class="h5 mb-3"><i class="bi bi-shield-check me-2 text-success" aria-hidden="true"></i>Keamanan akun</h2>
                <p class="text-muted">Perbarui password secara berkala dan jangan bagikan kepada orang lain.</p>
                <div class="small text-muted mb-3">
                    Akun dibuat {{ $user->created_at?->isoFormat('D MMMM YYYY') ?? '-' }}
                </div>
                <a href="{{ route('karyawan.profile.edit') }}#password" class="btn btn-outline-primary">
                    <i class="bi bi-lock me-1" aria-hidden="true"></i> Ubah password
                </a>
            </div>
        </section>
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

    .profile-avatar {
        width: 76px;
        height: 76px;
        flex: 0 0 76px;
        border-radius: 50%;
        object-fit: cover;
    }

    .profile-avatar-placeholder {
        display: grid;
        place-items: center;
        background: #e7f3f1;
        color: #087e78;
        font-size: 1.8rem;
        font-weight: 700;
    }

    .profile-section-title {
        border-bottom: 1px solid #e8eef0;
        padding-bottom: .65rem;
        margin-bottom: 1rem;
    }

    .profile-field-label {
        color: #667784;
        font-size: .8rem;
        margin-bottom: .2rem;
    }
</style>
@endsection
