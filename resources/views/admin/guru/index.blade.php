@extends('layouts.app')

@section('title', 'Manajemen Data Guru')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .modal .ts-dropdown {
            z-index: 1065 !important;
        }
    </style>

    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-person-workspace text-primary me-2"></i>Master Data Guru
            </h4>
            <p class="text-muted small mb-0">Kelola data pendidik, NIP, akun login, tugas tambahan, kontak, dan status kepegawaian.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('guru.export', ['search' => request('search')]) }}"
                class="btn btn-info btn-sm px-3 py-2 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
            </a>
            <button class="btn btn-success btn-sm px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal"
                data-bs-target="#modalImportGuru">
                <i class="bi bi-file-earmark-excel me-1"></i> Import Data
            </button>
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Guru
            </button>
        </div>
    </div>

    <!-- 4 Kartu Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Guru</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['total'] }} Guru</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Guru Tetap</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['tetap'] }} Guru</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Guru Kontrak</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['kontrak'] }} Guru</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Guru Honor</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['honor'] }} Guru</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Data Guru -->
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <form action="{{ route('guru.index') }}" method="GET"
                class="row g-2 align-items-center justify-content-between">
                <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                <input type="hidden" name="sort_dir" value="{{ $sortDir }}">

                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <label for="perPage" class="small text-muted mb-0">Tampilkan:</label>
                    <select name="perPage" id="perPage" class="form-select form-select-sm" style="width: 80px;"
                        onchange="this.form.submit()">
                        @foreach ([5, 10, 20, 50, 100] as $limit)
                            <option value="{{ $limit }}" {{ $perPage == $limit ? 'selected' : '' }}>
                                {{ $limit }}</option>
                        @endforeach
                    </select>
                    <span class="small text-muted mb-0">data</span>
                </div>

                <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                    <select name="status" class="form-select form-select-sm" style="width: 150px;"
                        onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="Tetap" {{ $status == 'Tetap' ? 'selected' : '' }}>Tetap</option>
                        <option value="Kontrak" {{ $status == 'Kontrak' ? 'selected' : '' }}>Kontrak</option>
                        <option value="Honor" {{ $status == 'Honor' ? 'selected' : '' }}>Honor</option>
                    </select>

                    <div class="input-group input-group-sm" style="width: 280px;">
                        <input type="text" name="search" class="form-control" value="{{ $search }}"
                            placeholder="Cari NIP, Nama, Tugas Tambahan...">
                        <button class="btn btn-primary" type="submit" title="Cari"><i class="bi bi-search"></i></button>
                        @if ($search || $status)
                            <a href="{{ route('guru.index') }}" class="btn btn-outline-secondary" title="Reset"><i
                                    class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary text-uppercase">
                        <tr>
                            <th class="ps-4 py-3" style="width: 55px;">No</th>
                            <th class="py-3">
                                @php $nextDirNip = ($sortBy == 'nip' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nip', 'sort_dir' => $nextDirNip]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    NIP
                                    @if ($sortBy == 'nip')
                                        <i
                                            class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>
                            <th class="py-3">Username</th>
                            <th class="py-3">
                                @php $nextDirNama = ($sortBy == 'nama_lengkap' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nama_lengkap', 'sort_dir' => $nextDirNama]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Nama Lengkap
                                    @if ($sortBy == 'nama_lengkap')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>
                            <th class="py-3">Tugas Tambahan</th>
                            <th class="py-3">L/P</th>
                            <th class="py-3">Kontak (WA & Email)</th>
                            <th class="text-center py-3">
                                @php $nextDirStatus = ($sortBy == 'status_guru' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'status_guru', 'sort_dir' => $nextDirStatus]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center justify-content-center gap-1">
                                    Status
                                    @if ($sortBy == 'status_guru')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>
                            <th class="text-center pe-4 py-3" style="width: 165px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($gurus as $index => $item)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">{{ $gurus->firstItem() + $index }}</td>
                                <td>
                                    @if ($item->nip)
                                        <span
                                            class="badge bg-primary-subtle text-primary border font-monospace px-2 py-1">{{ $item->nip }}</span>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1">(Kosong)</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->user && $item->user->username)
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            {{ '@' . $item->user->username }}
                                        </span>
                                    @else
                                        <span
                                            class="badge bg-warning-subtle text-warning-emphasis border border-warning border-opacity-25 px-2 py-1">
                                            Belum ada akun
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                            style="width: 34px; height: 34px; flex-shrink: 0;">
                                            {{ strtoupper(substr($item->nama_lengkap, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $item->nama_lengkap }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                Lahir:
                                                {{ \Carbon\Carbon::parse($item->tanggal_lahir)->translatedFormat('d M Y') }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($item->tugasTambahans && $item->tugasTambahans->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($item->tugasTambahans as $tt)
                                                <span
                                                    class="badge bg-indigo-subtle bg-primary-subtle text-primary border border-primary-subtle fw-normal">
                                                    {{ $tt->nama_tugas }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @elseif (!empty($item->tugas_tambahan))
                                        <span
                                            class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal">
                                            {{ $item->tugas_tambahan }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->jenis_kelamin == 'L')
                                        <span class="badge bg-info-subtle text-info-emphasis px-2">L</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger-emphasis px-2">P</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span><i class="bi bi-whatsapp text-success me-1"></i>
                                            {{ $item->no_telp ?? '-' }}</span>
                                        <span class="text-muted"><i class="bi bi-envelope me-1"></i>
                                            {{ $item->email ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @php
                                        $badgeClass = match ($item->status_guru) {
                                            'Tetap' => 'bg-success-subtle text-success border-success',
                                            'Kontrak' => 'bg-info-subtle text-info-emphasis border-info',
                                            'Honor' => 'bg-warning-subtle text-warning-emphasis border-warning',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span
                                        class="badge {{ $badgeClass }} border border-opacity-25 px-3 py-1 rounded-pill">
                                        {{ $item->status_guru }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        <button type="button" class="btn btn-light border text-info"
                                            onclick="bukaModalDetail({{ $item->id }})"
                                            title="Detail Biodata & Riwayat Mengajar">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        <button type="button" class="btn btn-light border text-primary btn-edit-guru"
                                            data-guru='@json($item)' title="Edit Guru">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-reset-pwd-{{ $item->id }}"
                                            action="{{ route('guru.reset-password', $item->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            <button type="button"
                                                class="btn btn-light border text-warning btn-reset-password"
                                                data-form="form-reset-pwd-{{ $item->id }}"
                                                data-nama="{{ $item->nama_lengkap }}"
                                                data-username="{{ $item->user->username ?? 'otomatis' }}"
                                                title="{{ $item->user ? 'Reset Password ke Default (guru123)' : 'Buat Akun Login & Set Password (guru123)' }}">
                                                <i class="bi bi-key-fill"></i>
                                            </button>
                                        </form>
                                        <form id="form-hapus-{{ $item->id }}"
                                            action="{{ route('guru.destroy', $item->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->id }}', 'Guru {{ addslashes($item->nama_lengkap) }}')"
                                                title="Hapus Guru">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data guru. Silakan klik tombol <strong>Tambah Guru</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($gurus->hasPages() || $gurus->total() > 0)
            <div
                class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $gurus->firstItem() ?? 0 }}</strong> -
                    <strong>{{ $gurus->lastItem() ?? 0 }}</strong> dari total <strong>{{ $gurus->total() }}</strong> guru
                </div>
                <div>{{ $gurus->links() }}</div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT GURU                                             -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormGuru" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formGuru" action="{{ route('guru.store') }}" method="POST"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-workspace fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalGuru">Tambah Data Guru</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="row g-3">
                        <!-- NIP -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" name="nip" id="nip"
                                    class="form-control font-monospace @error('nip') is-invalid @enderror"
                                    value="{{ old('nip') }}" placeholder="NIP" maxlength="30">
                                <label for="nip">NIP (Opsional / Boleh Kosong)</label>
                            </div>
                        </div>

                        <!-- Status Guru -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <select name="status_guru" id="status_guru"
                                    class="form-select @error('status_guru') is-invalid @enderror" required>
                                    <option value="Honor">Honor</option>
                                    <option value="Kontrak">Kontrak</option>
                                    <option value="Tetap">Tetap</option>
                                </select>
                                <label for="status_guru">Status Guru <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <!-- Nama Lengkap -->
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" name="nama_lengkap" id="nama_lengkap"
                                    class="form-control @error('nama_lengkap') is-invalid @enderror"
                                    value="{{ old('nama_lengkap') }}" placeholder="Nama Lengkap & Gelar" maxlength="150"
                                    required>
                                <label for="nama_lengkap">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <!-- Tugas Tambahan (Multi-Select) -->
                        <div class="col-12">
                            <div class="bg-white border rounded-3 p-3">
                                <label for="tugas_tambahan_ids" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-briefcase-fill text-primary me-1"></i>Tugas Tambahan (Opsional &mdash; Bisa Lebih dari 1)
                                </label>
                                <select name="tugas_tambahan_ids[]" id="tugas_tambahan_ids" class="form-select" multiple>
                                    @foreach ($daftarTugasTambahan ?? [] as $tt)
                                        <option value="{{ $tt->id }}">{{ $tt->nama_tugas }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text small">
                                    Menentukan hak akses modul tambahan (misalnya Wakil Kepala Sekolah). Kelola daftar jabatan di menu <strong>Master Data &rarr; Tugas Tambahan</strong>.
                                </div>
                            </div>
                        </div>

                        <!-- Jenis Kelamin -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <select name="jenis_kelamin" id="jenis_kelamin"
                                    class="form-select @error('jenis_kelamin') is-invalid @enderror" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                                <label for="jenis_kelamin">Jenis Kelamin <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <!-- Tanggal Lahir -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                    class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                    value="{{ old('tanggal_lahir') }}" required>
                                <label for="tanggal_lahir">Tanggal Lahir <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <!-- No Telp / WA -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" name="no_telp" id="no_telp"
                                    class="form-control @error('no_telp') is-invalid @enderror"
                                    value="{{ old('no_telp') }}" placeholder="08123456789" maxlength="20"
                                    oninput="this.value = this.value.replace(/[^0-9+]/g, '')">
                                <label for="no_telp">No. Telepon / WhatsApp</label>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="email" name="email" id="email"
                                    class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}"
                                    placeholder="nama@sekolah.sch.id" maxlength="100">
                                <label for="email">Alamat Email</label>
                            </div>
                        </div>

                        <!-- Alamat -->
                        <div class="col-12">
                            <div class="form-floating">
                                <textarea name="alamat" id="alamat" class="form-control @error('alamat') is-invalid @enderror"
                                    placeholder="Alamat lengkap" style="height: 90px;">{{ old('alamat') }}</textarea>
                                <label for="alamat">Alamat Lengkap</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Simpan Data Guru
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL IMPORT EXCEL GURU                                                   -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalImportGuru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('guru.import') }}" method="POST" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <div class="modal-header bg-success text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Import Data Guru (Excel)</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="alert alert-info border-0 shadow-sm small rounded-3 mb-4">
                        <ul class="mb-0 ps-3">
                            <li><strong>Sistem Upsert:</strong> Jika NIP atau Email sudah terdaftar, data akan diperbarui
                                (ditumpuk). Jika belum, akan ditambahkan sebagai guru baru beserta akun loginnya.</li>
                            <li><strong>Tanggal Lahir:</strong> Gunakan format <code>YYYY-MM-DD</code> (contoh:
                                <code>1985-04-12</code>).
                            </li>
                            <li><strong>Status Guru:</strong> Isi dengan <code>Honor</code>, <code>Kontrak</code>, atau
                                <code>Tetap</code>.
                            </li>
                        </ul>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-4 text-center">
                            <div class="mb-3">
                                <i class="bi bi-cloud-arrow-up-fill text-success" style="font-size: 3rem;"></i>
                            </div>
                            <input type="file" name="file_excel" id="file_excel"
                                class="form-control mb-3 @error('file_excel') is-invalid @enderror"
                                accept=".xlsx, .xls, .csv" required>
                            <div class="text-muted small mb-3">Format didukung: <strong>.xlsx, .xls, .csv</strong> (Maks:
                                5MB)</div>

                            <a href="{{ route('guru.template') }}"
                                class="btn btn-outline-success btn-sm rounded-pill px-4">
                                <i class="bi bi-download me-1"></i> Download Template Excel
                            </a>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fw-semibold shadow-sm">
                        <i class="bi bi-upload me-1"></i> Proses Import
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL DETAIL BIODATA & RIWAYAT MENGAJAR GURU                              -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalDetailGuru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-info text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-vcard-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Detail Biodata & Riwayat Mengajar Guru</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-0 bg-light">
                    <!-- Header Profil Guru -->
                    <div class="p-4 bg-white border-bottom d-flex gap-3 align-items-center">
                        <div id="detailInisial"
                            class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                            style="width: 60px; height: 60px; font-size: 1.5rem; flex-shrink: 0;">
                            -
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-1" id="detailNamaLengkap">Memuat Data...</h5>
                            <div class="small text-muted mb-1" id="detailNip">NIP: -</div>
                            <div id="detailStatusBadge"></div>
                        </div>
                    </div>

                    <!-- Biodata Lengkap -->
                    <div class="p-4 pb-2">
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="bi bi-person-lines-fill text-primary me-2"></i>Biodata Lengkap
                        </h6>
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-body p-3">
                                <div class="row g-3 small">
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">Username Login</div>
                                        <div class="fw-semibold text-dark font-monospace" id="detailUsername">-</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">Tugas Tambahan</div>
                                        <div class="fw-semibold text-primary" id="detailTugasTambahan">-</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">Jenis Kelamin</div>
                                        <div class="fw-semibold text-dark" id="detailJk">-</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">Tanggal Lahir</div>
                                        <div class="fw-semibold text-dark" id="detailTglLahir">-</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">No. Telepon / WhatsApp</div>
                                        <div class="fw-semibold text-dark" id="detailNoTelp">-</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="text-muted">Alamat Email</div>
                                        <div class="fw-semibold text-dark" id="detailEmail">-</div>
                                    </div>
                                    <div class="col-12">
                                        <div class="text-muted">Alamat Lengkap</div>
                                        <div class="fw-semibold text-dark" id="detailAlamat">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Mengajar (Mapel, Kelas, Tahun Pelajaran) -->
                    <div class="p-4 pt-3">
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="bi bi-easel2-fill text-primary me-2"></i>Riwayat Mata Pelajaran & Kelas yang Diampu
                        </h6>
                        <div class="table-responsive bg-white rounded-3 shadow-sm border">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th class="py-3 ps-3">Tahun Pelajaran</th>
                                        <th class="py-3">Mata Pelajaran</th>
                                        <th class="py-3 pe-3">Kelas</th>
                                    </tr>
                                </thead>
                                <tbody id="tabelRiwayatGuruBody">
                                    <tr>
                                        <td colspan="3" class="py-4 text-center text-muted">Memuat riwayat mengajar...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        let tsTugasTambahan = null;
        const elTugasTambahan = document.getElementById('tugas_tambahan_ids');
        if (elTugasTambahan) {
            tsTugasTambahan = new TomSelect('#tugas_tambahan_ids', {
                plugins: ['remove_button'],
                create: false,
                placeholder: 'Cari & pilih tugas tambahan...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        const modalDetailEl = document.getElementById('modalDetailGuru');
        const modalDetail = new bootstrap.Modal(modalDetailEl);

        window.bukaModalDetail = function(id) {
            // Reset tampilan saat loading
            document.getElementById('detailInisial').innerText = '-';
            document.getElementById('detailNamaLengkap').innerText = 'Memuat Data...';
            document.getElementById('detailNip').innerText = 'NIP: -';
            document.getElementById('detailUsername').innerText = '-';
            document.getElementById('detailTugasTambahan').innerText = '-';
            document.getElementById('detailStatusBadge').innerHTML = '';
            document.getElementById('detailJk').innerText = '-';
            document.getElementById('detailTglLahir').innerText = '-';
            document.getElementById('detailNoTelp').innerText = '-';
            document.getElementById('detailEmail').innerText = '-';
            document.getElementById('detailAlamat').innerText = '-';
            document.getElementById('tabelRiwayatGuruBody').innerHTML = `
            <tr>
                <td colspan="3" class="py-4 text-center text-muted">
                    <div class="spinner-border spinner-border-sm text-info me-2"></div> Memuat riwayat mengajar...
                </td>
            </tr>`;

            modalDetail.show();

            fetch(`{{ url('guru') }}/${id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const g = data.guru;

                        document.getElementById('detailInisial').innerText = g.nama_lengkap.substring(0, 1)
                            .toUpperCase();
                        document.getElementById('detailNamaLengkap').innerText = g.nama_lengkap;
                        document.getElementById('detailNip').innerText = `NIP: ${g.nip ?? '(Kosong)'}`;
                        document.getElementById('detailUsername').innerText = g.username && g.username !== '-' ?
                            '@' + g.username :
                            '-';
                        document.getElementById('detailTugasTambahan').innerText = g.tugas_tambahan || '-';
                        document.getElementById('detailJk').innerText = g.jenis_kelamin;
                        document.getElementById('detailTglLahir').innerText = g.tanggal_lahir;
                        document.getElementById('detailNoTelp').innerText = g.no_telp;
                        document.getElementById('detailEmail').innerText = g.email;
                        document.getElementById('detailAlamat').innerText = g.alamat;

                        let badgeStatus = 'bg-secondary';
                        if (g.status_guru === 'Tetap') badgeStatus = 'bg-success';
                        else if (g.status_guru === 'Kontrak') badgeStatus = 'bg-info text-dark';
                        else if (g.status_guru === 'Honor') badgeStatus = 'bg-warning text-dark';

                        document.getElementById('detailStatusBadge').innerHTML =
                            `<span class="badge ${badgeStatus} px-2 py-1">Guru ${g.status_guru}</span>`;

                        let htmlRiwayat = '';
                        if (data.riwayat.length > 0) {
                            data.riwayat.forEach(item => {
                                const ta = item.pengaturan ?
                                    `TA ${item.pengaturan.tahun_ajaran} (${item.pengaturan.semester})` :
                                    '-';
                                const isAktif = item.pengaturan && item.pengaturan.is_active ?
                                    '<span class="badge bg-success-subtle text-success ms-1">Aktif</span>' :
                                    '';
                                const kodeMapel = item.mata_pelajaran ? item.mata_pelajaran.kode_mapel :
                                    '-';
                                const namaMapel = item.mata_pelajaran ? item.mata_pelajaran.nama_mapel :
                                    'Mapel Dihapus';
                                const tingkat = item.kelas ? item.kelas.angkatan : '-';
                                const namaKelas = item.kelas ? item.kelas.nama_kelas : 'Kelas Dihapus';

                                htmlRiwayat += `
                                <tr>
                                    <td class="py-2 ps-3 fw-semibold text-dark">
                                        ${ta} ${isAktif}
                                    </td>
                                    <td class="py-2">
                                        <span class="badge bg-primary-subtle text-primary font-monospace me-1">${kodeMapel}</span>
                                        <span class="fw-semibold text-dark">${namaMapel}</span>
                                    </td>
                                    <td class="py-2 pe-3">
                                        <span class="badge bg-light text-dark border me-1">${tingkat}</span>
                                        <span class="fw-bold text-primary">${namaKelas}</span>
                                    </td>
                                </tr>`;
                            });
                        } else {
                            htmlRiwayat = `
                            <tr>
                                <td colspan="3" class="py-4 text-center text-muted">
                                    <i class="bi bi-inbox me-1"></i> Guru ini belum memiliki riwayat penugasan mengajar.
                                </td>
                            </tr>`;
                        }

                        document.getElementById('tabelRiwayatGuruBody').innerHTML = htmlRiwayat;
                    }
                })
                .catch(() => {
                    document.getElementById('tabelRiwayatGuruBody').innerHTML = `
                    <tr>
                        <td colspan="3" class="py-4 text-center text-danger">Gagal mengambil data dari server.</td>
                    </tr>`;
                });
        };

        const modalGuruEl = document.getElementById('modalFormGuru');
        const modalGuru = new bootstrap.Modal(modalGuruEl);
        const formGuru = document.getElementById('formGuru');

        window.bukaModalTambah = function() {
            formGuru.reset();
            formGuru.action = "{{ route('guru.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalGuru').innerText = "Tambah Data Guru Baru";
            if (tsTugasTambahan) {
                tsTugasTambahan.clear(true);
            }
            modalGuru.show();
        };

        window.bukaModalEdit = function(data) {
            formGuru.reset();
            formGuru.action = "{{ url('guru') }}/" + data.id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalGuru').innerText = "Edit Guru: " + data.nama_lengkap;

            document.getElementById('nip').value = data.nip || '';
            document.getElementById('nama_lengkap').value = data.nama_lengkap;
            document.getElementById('jenis_kelamin').value = data.jenis_kelamin;
            document.getElementById('no_telp').value = data.no_telp || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('alamat').value = data.alamat || '';
            document.getElementById('status_guru').value = data.status_guru;

            if (data.tanggal_lahir) {
                document.getElementById('tanggal_lahir').value = data.tanggal_lahir.substring(0, 10);
            }

            if (tsTugasTambahan) {
                tsTugasTambahan.clear(true);
                const tugasIds = (data.tugas_tambahans || []).map(t => String(t.id));
                tsTugasTambahan.setValue(tugasIds, true);
            }

            modalGuru.show();
        };

        // Listener tombol Edit Guru
        document.addEventListener('click', function(e) {
            const btnEdit = e.target.closest('.btn-edit-guru');
            if (btnEdit) {
                const dataGuru = JSON.parse(btnEdit.dataset.guru || '{}');
                window.bukaModalEdit(dataGuru);
                return;
            }

            const btn = e.target.closest('.btn-reset-password');
            if (!btn) return;

            const formEl = document.getElementById(btn.dataset.form);
            const namaGuru = btn.dataset.nama;
            const username = btn.dataset.username;
            if (!formEl) return;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Reset Password Guru?',
                    html: `Password akun <strong>${namaGuru}</strong> (Username: <code>${username}</code>) akan diatur menjadi <strong>guru123</strong>.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#f59e0b',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Reset Password',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        formEl.submit();
                    }
                });
            } else if (confirm(`Reset password untuk ${namaGuru} (Username: ${username}) menjadi "guru123"?`)) {
                formEl.submit();
            }
        });

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal!',
                html: `<div class="text-start small"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
                confirmButtonColor: '#2563eb'
            });
        @endif
    </script>
@endpush