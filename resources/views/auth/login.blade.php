@extends('layouts.app')

@section('title', 'Login - Sistem Absensi Karyawan')

@section('content')
<main class="login-page">
    <section class="login-shell" aria-label="Login Sistem Absensi Karyawan">
        <div class="login-brand-panel">
            <div class="brand-lockup">
                <img
                    class="company-logo"
                    src="{{ \App\Models\Setting::getCompanyLogo() }}"
                    alt="Logo {{ \App\Models\Setting::getCompanyName() }}"
                    onerror="this.onerror=null;this.src='{{ asset('images/logo_default.png') }}';"
                >
                <div>
                    <p class="brand-kicker">PORTAL INTERNAL</p>
                    <h1>{{ \App\Models\Setting::getCompanyName() }}</h1>
                </div>
            </div>
            <div class="brand-message">
                <span class="brand-rule"></span>
                <p>Absensi dan informasi kerja, dalam satu tempat.</p>
            </div>
            <div class="brand-date">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                {{ now()->timezone(\App\Models\Setting::getTimezone())->isoFormat('dddd, D MMMM YYYY') }}
            </div>
        </div>

        <div class="login-form-panel">
            <div class="form-heading">
                <p class="form-eyebrow">AKSES AMAN</p>
                <h2>Masuk ke akun</h2>
                <p>Gunakan email dan password terdaftar untuk melanjutkan.</p>
            </div>

            @foreach ([
                'credentials' => ['danger', 'Gagal masuk'],
                'inactive' => ['warning', 'Akun tidak aktif'],
                'throttle' => ['warning', 'Percobaan dibatasi'],
            ] as $errorKey => [$alertStyle, $alertTitle])
                @if ($errors->has($errorKey))
                    <div class="alert alert-{{ $alertStyle }} login-alert" role="alert" data-persistent>
                        <strong>{{ $alertTitle }}.</strong> {{ $errors->first($errorKey) }}
                    </div>
                @endif
            @endforeach

            @if (session('error'))
                <div class="alert alert-warning login-alert" role="alert" data-persistent>
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->has('email') || $errors->has('password'))
                <div class="alert alert-info login-alert" role="alert" data-persistent>
                    Periksa kembali isian email dan password yang ditandai.
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="loginForm">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                           id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary password-toggle"
                                onclick="togglePasswordVisibility()" id="togglePasswordBtn"
                                aria-label="Tampilkan password" title="Tampilkan password">
                            <i class="bi bi-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary login-submit w-100">
                    Masuk <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                </button>
            </form>

            <p class="login-footer">&copy; {{ date('Y') }} {{ \App\Models\Setting::getCompanyName() }}</p>
        </div>
    </section>
</main>
@endsection

@section('styles')
<style>
    .login-page {
        --login-ink: #172b3a;
        --login-muted: #667784;
        --login-teal: #087e78;
        --login-lime: #d4e977;
        min-height: calc(100vh - 2rem);
        display: grid;
        place-items: center;
        padding: clamp(1rem, 4vw, 3rem);
        position: relative;
        isolation: isolate;
        overflow: hidden;
        background:
            linear-gradient(135deg, #f3f7f5, #eaf2ef 55%, #f5f7f2);
    }

    .login-page::before {
        content: "";
        position: absolute;
        z-index: -1;
        inset: -35%;
        pointer-events: none;
        background:
            radial-gradient(ellipse at 22% 30%, rgba(212, 233, 119, .44), transparent 27%),
            radial-gradient(ellipse at 76% 66%, rgba(8, 126, 120, .2), transparent 32%),
            radial-gradient(ellipse at 82% 18%, rgba(72, 160, 138, .13), transparent 25%);
        filter: blur(12px);
        animation: login-background-drift 18s ease-in-out infinite alternate;
    }

    .login-shell {
        position: relative;
        z-index: 1;
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(360px, .95fr);
        width: min(100%, 960px);
        min-height: 560px;
        overflow: hidden;
        background: #fff;
        border: 1px solid rgba(23, 43, 58, .08);
        border-radius: 12px;
        box-shadow: 0 28px 70px rgba(23, 43, 58, .13);
        animation: login-arrive .55s ease-out both;
    }

    .login-brand-panel {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 100%;
        padding: clamp(2rem, 5vw, 4rem);
        color: #fff;
        background: linear-gradient(145deg, #075b62 0%, #087e78 55%, #1d8b71 100%);
        position: relative;
        isolation: isolate;
    }

    .login-brand-panel::after {
        content: "";
        position: absolute;
        z-index: -1;
        width: 280px;
        height: 280px;
        right: -100px;
        bottom: 50px;
        border: 1px solid rgba(255, 255, 255, .2);
        border-radius: 50%;
        box-shadow: 0 0 0 35px rgba(255, 255, 255, .04), 0 0 0 70px rgba(255, 255, 255, .035);
    }

    .brand-lockup {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }

    .company-logo {
        width: 68px;
        height: 68px;
        flex: 0 0 68px;
        object-fit: contain;
        padding: 8px;
        background: #fff;
        border-radius: 10px;
    }

    .brand-kicker,
    .form-eyebrow {
        margin: 0 0 .45rem;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: 0;
    }

    .brand-kicker {
        color: var(--login-lime);
    }

    .brand-lockup h1 {
        margin: 0;
        font-size: clamp(1.15rem, 2.2vw, 1.65rem);
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .brand-message {
        max-width: 330px;
        margin: auto 0;
        padding: 4rem 0;
    }

    .brand-rule {
        display: block;
        width: 44px;
        height: 4px;
        margin-bottom: 1.25rem;
        background: var(--login-lime);
        border-radius: 2px;
    }

    .brand-message p {
        margin: 0;
        font-size: clamp(1.5rem, 3vw, 2.15rem);
        font-weight: 600;
        line-height: 1.25;
    }

    .brand-date {
        display: flex;
        align-items: center;
        gap: .55rem;
        color: rgba(255, 255, 255, .8);
        font-size: .875rem;
    }

    .login-form-panel {
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: clamp(2rem, 5vw, 4.5rem);
        color: var(--login-ink);
    }

    .form-heading {
        margin-bottom: 2rem;
    }

    .form-eyebrow {
        color: var(--login-teal);
    }

    .form-heading h2 {
        margin: 0 0 .6rem;
        font-size: 2rem;
        font-weight: 700;
    }

    .form-heading > p:last-child {
        margin: 0;
        color: var(--login-muted);
        line-height: 1.5;
    }

    .login-form-panel .form-label {
        color: var(--login-ink);
        font-size: .875rem;
        font-weight: 600;
    }

    .login-form-panel .form-control {
        min-height: 48px;
        border-color: #d6e0e2;
        border-radius: 6px;
    }

    .login-form-panel .form-control:focus {
        border-color: var(--login-teal);
        box-shadow: 0 0 0 .2rem rgba(8, 126, 120, .12);
    }

    .login-form-panel .input-group .form-control {
        border-radius: 6px 0 0 6px;
    }

    .password-toggle {
        min-width: 48px;
        border-color: #d6e0e2;
        border-radius: 0 6px 6px 0;
    }

    .forgot-link {
        color: var(--login-teal);
        font-size: .85rem;
        font-weight: 600;
        text-decoration: none;
    }

    .forgot-link:hover {
        text-decoration: underline;
    }

    .login-submit {
        min-height: 50px;
        background: var(--login-teal);
        border-color: var(--login-teal);
        border-radius: 6px;
        font-weight: 700;
    }

    .login-submit:hover,
    .login-submit:focus-visible {
        background: #066760;
        border-color: #066760;
    }

    .login-footer {
        margin: 2rem 0 0;
        color: var(--login-muted);
        font-size: .8rem;
        text-align: center;
    }

    @keyframes login-arrive {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes login-background-drift {
        from { transform: translate3d(-2%, -1%, 0) rotate(-2deg) scale(1); }
        to { transform: translate3d(2%, 1%, 0) rotate(2deg) scale(1.08); }
    }

    @media (max-width: 767.98px) {
        .login-page {
            min-height: calc(100vh - 1rem);
            padding: .75rem;
        }

        .login-shell {
            grid-template-columns: minmax(0, 1fr);
            min-height: 0;
            max-width: 480px;
        }

        .login-brand-panel {
            min-height: 180px;
            padding: 1.4rem;
        }

        .company-logo {
            width: 54px;
            height: 54px;
            flex-basis: 54px;
        }

        .brand-message {
            display: none;
        }

        .brand-date {
            margin-top: 1.25rem;
            font-size: .8rem;
        }

        .login-form-panel {
            padding: 1.5rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .login-shell,
        .login-page::before { animation: none; }
    }
</style>
@endsection

@section('scripts')
<script>
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('togglePasswordIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('bi-eye');
            toggleIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('bi-eye-slash');
            toggleIcon.classList.add('bi-eye');
        }
    }
    
</script>
@endsection