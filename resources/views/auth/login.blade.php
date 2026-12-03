<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Rapor - {{ $pengaturan->nama_sekolah ?? 'SMKS Wira Harapan' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding: 1rem;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 1.25rem;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.28);
            overflow: hidden;
            background: #ffffff;
        }
        .login-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 1.75rem 1.5rem 1.35rem;
            text-align: center;
        }
        .logo-box {
            width: 74px;
            height: 74px;
            margin: 0 auto 0.85rem;
            border-radius: 1rem;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            padding: 6px;
        }
        .logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
        }
        .btn-login {
            background: #2563eb;
            border: none;
            padding: 0.68rem 1rem;
            font-weight: 600;
            border-radius: 0.65rem;
            transition: all 0.2s ease;
        }
        .btn-login:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    @php
        // Ambil logo sekolah dari folder storage/sekolah_logo jika tersedia
        $logoUrl = null;
        $folderLogo = public_path('storage/sekolah_logo');
        if (is_dir($folderLogo)) {
            $files = glob($folderLogo . '/*.{png,jpg,jpeg,webp,PNG,JPG,JPEG}', GLOB_BRACE);
            if (!empty($files)) {
                usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
                $logoUrl = asset('storage/sekolah_logo/' . basename($files[0]));
            }
        }
    @endphp

    <div class="login-card">
        <div class="login-header">
            <div class="logo-box">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo Sekolah">
                @else
                    <i class="bi bi-mortarboard-fill text-primary fs-1"></i>
                @endif
            </div>
            <h5 class="fw-bold text-dark mb-1">Sistem Informasi Nilai & Rapor</h5>
            <p class="text-muted small mb-2">{{ $pengaturan->nama_sekolah ?? 'SMKS Wira Harapan' }}</p>
            @if ($pengaturan)
                <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 px-3 py-1">
                    TA {{ $pengaturan->tahun_ajaran }} &bull; Semester {{ $pengaturan->semester }}
                </span>
            @endif
        </div>

        <div class="p-4">
            @if (session('success'))
                <div class="alert alert-success py-2 px-3 small d-flex align-items-center mb-3">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form action="{{ route('login.proses') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label small fw-bold text-secondary">
                        Username atau Email
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">
                            <i class="bi bi-person-fill"></i>
                        </span>
                        <input type="text"
                            name="login"
                            id="login"
                            class="form-control @error('login') is-invalid @enderror"
                            value="{{ old('login') }}"
                            placeholder="Masukkan username atau email"
                            autofocus
                            required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-bold text-secondary">
                        Kata Sandi
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan kata sandi"
                            required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePassword" title="Lihat/Sembunyikan Sandi">
                            <i class="bi bi-eye" id="iconPassword"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label small text-muted" for="remember">
                            Ingat sesi saya
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-login w-100 shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Aplikasi
                </button>
            </form>
        </div>

        <div class="bg-light border-top py-2 px-4 text-center">
            <small class="text-muted" style="font-size: 0.75rem;">
                &copy; {{ date('Y') }} {{ $pengaturan->nama_sekolah ?? 'SMKS Wira Harapan' }} &bull; E-Rapor Kurikulum Merdeka
            </small>
        </div>
    </div>

    <script>
        document.getElementById('togglePassword')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon  = document.getElementById('iconPassword');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        });
    </script>
</body>
</html>