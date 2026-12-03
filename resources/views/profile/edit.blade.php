@extends('layouts.app')

@section('title', 'Profil Pengguna')

@section('content')
<div class="container-fluid py-3">
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-person-circle text-primary me-2"></i>Profil Akun Pengguna
        </h4>
        <p class="text-muted small mb-0">
            Kelola informasi akun login, biodata guru, dan keamanan kata sandi Anda.
        </p>
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center mb-4">
            <i class="bi bi-check-circle-fill fs-5 me-2"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @php
        $namaTampil = $guru->nama_lengkap ?? $user->name;
        $words      = preg_split('/\s+/', trim($namaTampil));
        $inisial    = strtoupper(
            mb_substr($words[0] ?? 'A', 0, 1) .
            (isset($words[1]) ? mb_substr($words[1], 0, 1) : mb_substr($words[0] ?? 'D', 1, 1))
        );
    @endphp

    <div class="row g-4">
        <!-- Kartu Ringkasan Profil & Biodata Guru (Kiri) -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm text-center p-4">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-primary text-white fw-bold shadow-sm"
                     style="width: 82px; height: 82px; font-size: 1.75rem;">
                    {{ $inisial }}
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $namaTampil }}</h5>
                <div class="mb-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 px-3 py-1">
                        {{ $user->isAdmin() ? 'Administrator' : 'Guru / Pendidik' }}
                    </span>
                </div>
                <hr class="my-2">
                <div class="text-start small mt-2">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Username Login</span>
                        <span class="fw-semibold text-dark">{{ $user->username ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 {{ $guru ? 'border-bottom' : '' }}">
                        <span class="text-muted">Email</span>
                        <span class="fw-semibold text-dark">{{ $user->email }}</span>
                    </div>

                    @if ($guru)
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">NIP</span>
                            <span class="fw-semibold text-dark font-monospace">{{ $guru->nip ?: '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Jenis Kelamin</span>
                            <span class="fw-semibold text-dark">
                                {{ $guru->jenis_kelamin === 'L' ? 'Laki-laki' : ($guru->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Tanggal Lahir</span>
                            <span class="fw-semibold text-dark">
                                {{ $guru->tanggal_lahir ? \Carbon\Carbon::parse($guru->tanggal_lahir)->translatedFormat('d F Y') : '-' }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">No. Telepon</span>
                            <span class="fw-semibold text-dark">{{ $guru->no_telp ?: '-' }}</span>
                        </div>
                        <div class="py-2">
                            <span class="text-muted d-block mb-1">Alamat</span>
                            <span class="fw-semibold text-dark">{{ $guru->alamat ?: '-' }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Form Edit Data Akun, Biodata Guru & Password (Kanan) -->
        <div class="col-12 col-lg-8">
            <!-- 1. Form Identitas Akun & Biodata Guru -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-person-lines-fill text-primary me-2"></i>
                        {{ $guru ? 'Informasi Akun & Biodata Guru' : 'Informasi Pengguna' }}
                    </h6>
                    @if ($guru)
                        <span class="badge bg-success-subtle text-success border border-success border-opacity-25">
                            <i class="bi bi-link-45deg me-1"></i>Terhubung Data Guru
                        </span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-bold text-secondary">
                                Nama Lengkap & Gelar <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                name="name"
                                id="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $guru->nama_lengkap ?? $user->name) }}"
                                required>
                            @if ($guru)
                                <div class="form-text small">
                                    Perubahan nama akan otomatis memperbarui nama pada Data Guru, Lembar Nilai, dan Rapor.
                                </div>
                            @endif
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 {{ $guru ? 'mb-4' : 'mb-4' }}">
                            <div class="col-md-6">
                                <label for="username" class="form-label small fw-bold text-secondary">
                                    Username Login <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">@</span>
                                    <input type="text"
                                        name="username"
                                        id="username"
                                        class="form-control @error('username') is-invalid @enderror"
                                        value="{{ old('username', $user->username) }}"
                                        required>
                                    @error('username')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-bold text-secondary">
                                    Alamat Email <span class="text-danger">*</span>
                                </label>
                                <input type="email"
                                    name="email"
                                    id="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $user->email) }}"
                                    required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @if ($guru)
                            <hr class="my-4">
                            <h6 class="fw-bold text-dark small text-uppercase mb-3">
                                <i class="bi bi-card-list text-primary me-1"></i> Biodata Guru
                            </h6>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="nip" class="form-label small fw-bold text-secondary">
                                        NIP
                                    </label>
                                    <input type="text"
                                        name="nip"
                                        id="nip"
                                        class="form-control @error('nip') is-invalid @enderror"
                                        value="{{ old('nip', $guru->nip) }}"
                                        placeholder="Opsional (kosongkan jika tidak ada)">
                                    @error('nip')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="no_telp" class="form-label small fw-bold text-secondary">
                                        No. Telepon / WhatsApp
                                    </label>
                                    <input type="text"
                                        name="no_telp"
                                        id="no_telp"
                                        class="form-control @error('no_telp') is-invalid @enderror"
                                        value="{{ old('no_telp', $guru->no_telp) }}"
                                        placeholder="Contoh: 081234567890">
                                    @error('no_telp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="jenis_kelamin" class="form-label small fw-bold text-secondary">
                                        Jenis Kelamin <span class="text-danger">*</span>
                                    </label>
                                    <select name="jenis_kelamin"
                                        id="jenis_kelamin"
                                        class="form-select @error('jenis_kelamin') is-invalid @enderror"
                                        required>
                                        <option value="">-- Pilih Jenis Kelamin --</option>
                                        <option value="L" {{ old('jenis_kelamin', $guru->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="P" {{ old('jenis_kelamin', $guru->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan</option>
                                    </select>
                                    @error('jenis_kelamin')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="tanggal_lahir" class="form-label small fw-bold text-secondary">
                                        Tanggal Lahir <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                        name="tanggal_lahir"
                                        id="tanggal_lahir"
                                        class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                        value="{{ old('tanggal_lahir', $guru->tanggal_lahir ? \Carbon\Carbon::parse($guru->tanggal_lahir)->format('Y-m-d') : '') }}"
                                        required>
                                    @error('tanggal_lahir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="alamat" class="form-label small fw-bold text-secondary">
                                    Alamat Lengkap
                                </label>
                                <textarea name="alamat"
                                    id="alamat"
                                    rows="2"
                                    class="form-control @error('alamat') is-invalid @enderror"
                                    placeholder="Masukkan alamat tempat tinggal">{{ old('alamat', $guru->alamat) }}</textarea>
                                @error('alamat')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary fw-semibold px-4">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 2. Form Ganti Kata Sandi -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-shield-lock-fill text-warning me-2"></i>Ganti Kata Sandi (Password)
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('profile.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label small fw-bold text-secondary">
                                Kata Sandi Saat Ini <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password"
                                    name="current_password"
                                    id="current_password"
                                    class="form-control @error('current_password') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi lama"
                                    required>
                                <button type="button"
                                    class="btn btn-outline-secondary"
                                    style="z-index: 5; cursor: pointer;"
                                    onclick="togglePassword('current_password', this)"
                                    title="Tampilkan/Sembunyikan Kata Sandi">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-bold text-secondary">
                                    Kata Sandi Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password"
                                        name="password"
                                        id="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Minimal 6 karakter"
                                        required>
                                    <button type="button"
                                        class="btn btn-outline-secondary"
                                        style="z-index: 5; cursor: pointer;"
                                        onclick="togglePassword('password', this)"
                                        title="Tampilkan/Sembunyikan Kata Sandi">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label small fw-bold text-secondary">
                                    Konfirmasi Kata Sandi Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password"
                                        name="password_confirmation"
                                        id="password_confirmation"
                                        class="form-control"
                                        placeholder="Ulangi kata sandi baru"
                                        required>
                                    <button type="button"
                                        class="btn btn-outline-secondary"
                                        style="z-index: 5; cursor: pointer;"
                                        onclick="togglePassword('password_confirmation', this)"
                                        title="Tampilkan/Sembunyikan Kata Sandi">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-warning fw-semibold px-4 text-dark">
                                <i class="bi bi-key-fill me-1"></i> Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon  = btn.querySelector('i');
        if (!input) return;

        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    }
</script>
@endsection