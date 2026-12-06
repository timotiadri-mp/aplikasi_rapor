@extends('layouts.app')

@section('title', 'Manajemen Master Data Siswa')

@section('content')
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>Master Data Siswa
            </h4>
            <p class="text-muted small mb-0">Kelola data pokok peserta didik, NIS, NISN, tahun pelajaran masuk, dan status
                keaktifan.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-success btn-sm px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal"
                data-bs-target="#modalImportSiswa">
                <i class="bi bi-file-earmark-excel me-1"></i> Import Data
            </button>
        </div>
        <div>
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()"
                {{ $tahunPelajarans->isEmpty() ? 'disabled' : '' }}>
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Siswa Baru
            </button>
        </div>
    </div>

    @if ($tahunPelajarans->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
            <div class="small">
                <strong>Perhatian:</strong> Data Tahun Pelajaran masih kosong. Silakan tambahkan pada menu <a
                    href="{{ route('pengaturan.index') }}" class="fw-bold text-dark">Pengaturan Rapor</a> terlebih dahulu.
            </div>
        </div>
    @endif

    <!-- Ringkasan Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Induk Siswa</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['total'] }} Siswa</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Siswa Aktif</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['aktif'] }} Siswa</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('siswa.alumni') }}" class="text-decoration-none">
                <div class="card card-modern p-3 border-0 bg-info bg-opacity-10 shadow-sm h-100 transition-hover">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-info text-white shadow-sm">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div>
                            <div class="text-info-emphasis small fw-bold">Data Alumni / Lulus</div>
                            <h5 class="fw-bold mb-0 text-info-emphasis">{{ $statistik['lulus'] }} Siswa <i
                                    class="bi bi-arrow-right-short"></i></h5>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Mutasi / Keluar</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['lainnya'] }} Siswa</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Master Siswa -->
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <form action="{{ route('siswa.index') }}" method="GET"
                class="row g-2 align-items-center justify-content-between">
                <!-- Pertahankan status urutan saat user melakukan pencarian atau ganti limit -->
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
                        <option value="aktif" {{ $status == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="mutasi" {{ $status == 'mutasi' ? 'selected' : '' }}>Mutasi</option>
                        <option value="keluar" {{ $status == 'keluar' ? 'selected' : '' }}>Keluar</option>
                    </select>

                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="search" class="form-control" value="{{ $search }}"
                            placeholder="Cari NIS, NISN, Nama...">
                        <button class="btn btn-primary" type="submit" title="Cari"><i class="bi bi-search"></i></button>
                        @if ($search || $status)
                            <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary" title="Reset"><i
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

                            <!-- Header Sort: NIS -->
                            <th class="py-3">
                                @php $nextDirNis = ($sortBy == 'nis' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nis', 'sort_dir' => $nextDirNis]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1"
                                    title="Urutkan NIS">
                                    NIS & NISN
                                    @if ($sortBy == 'nis')
                                        <i
                                            class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- Header Sort: Nama Lengkap -->
                            <th class="py-3">
                                @php $nextDirNama = ($sortBy == 'nama_lengkap' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nama_lengkap', 'sort_dir' => $nextDirNama]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1"
                                    title="Urutkan Nama">
                                    Nama Lengkap Siswa
                                    @if ($sortBy == 'nama_lengkap')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- Jenis Kelamin (Teks Biasa) -->
                            <th class="py-3">L/P</th>

                            <!-- Header Sort: Tanggal Masuk -->
                            <th class="py-3">
                                @php $nextDirTgl = ($sortBy == 'tanggal_masuk' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'tanggal_masuk', 'sort_dir' => $nextDirTgl]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1"
                                    title="Urutkan Tanggal">
                                    Tanggal Masuk
                                    @if ($sortBy == 'tanggal_masuk')
                                        <i
                                            class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- Header Sort: TP Mulai Masuk -->
                            <th class="py-3">
                                @php $nextDirTp = ($sortBy == 'pengaturan_id' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'pengaturan_id', 'sort_dir' => $nextDirTp]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1"
                                    title="Urutkan Tahun Pelajaran">
                                    TP Mulai Masuk
                                    @if ($sortBy == 'pengaturan_id')
                                        <i
                                            class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- Header Sort: Status Siswa -->
                            <th class="text-center py-3">
                                @php $nextDirStatus = ($sortBy == 'status_siswa' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'status_siswa', 'sort_dir' => $nextDirStatus]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center justify-content-center gap-1"
                                    title="Urutkan Status">
                                    Status Siswa
                                    @if ($sortBy == 'status_siswa')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($siswas as $index => $item)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">{{ $siswas->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        @if ($item->nis)
                                            <span
                                                class="badge bg-primary-subtle text-primary border font-monospace px-2 py-1 align-self-start">
                                                NIS: {{ $item->nis }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border px-2 py-1 align-self-start"
                                                style="font-size: 0.7rem;">
                                                NIS: (Kosong)
                                            </span>
                                        @endif

                                        @if ($item->nisn)
                                            <span
                                                class="badge bg-light text-secondary border font-monospace px-2 py-1 align-self-start">
                                                NISN: {{ $item->nisn }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border px-2 py-1 align-self-start"
                                                style="font-size: 0.7rem;">
                                                NISN: (Kosong)
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        <span class="fw-bold text-dark">{{ $item->nama_lengkap }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if ($item->jenis_kelamin === 'L')
                                        <span class="badge bg-info-subtle text-info border px-2 py-1">L</span>
                                    @elseif($item->jenis_kelamin === 'P')
                                        <span class="badge bg-danger-subtle text-danger border px-2 py-1">P</span>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1">(Kosong)</span>
                                    @endif
                                </td>
                                <td>
                                    <i class="bi bi-calendar-event text-muted me-1"></i>
                                    {{ \Carbon\Carbon::parse($item->tanggal_masuk)->translatedFormat('d F Y') }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1">
                                        TA {{ $item->tahunMasuk->tahun_ajaran ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $badgeClass = match ($item->status_siswa) {
                                            'aktif' => 'bg-success-subtle text-success border-success',
                                            'lulus' => 'bg-info-subtle text-info-emphasis border-info',
                                            'mutasi' => 'bg-warning-subtle text-warning-emphasis border-warning',
                                            'keluar' => 'bg-danger-subtle text-danger border-danger',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span
                                        class="badge {{ $badgeClass }} border border-opacity-25 text-uppercase px-3 py-1 rounded-pill">
                                        {{ $item->status_siswa }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        {{-- tombol riwayat Kelas --}}
                                        <button type="button" class="btn btn-light border text-info"
                                            onclick="bukaModalRiwayat({{ $item->id }})"
                                            title="Lihat Riwayat & Detail">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                        {{-- tombol edit dan hapus siswa --}}
                                        <button type="button" class="btn btn-light border text-primary"
                                            onclick='bukaModalEdit(@json($item))' title="Edit Siswa">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-{{ $item->id }}"
                                            action="{{ route('siswa.destroy', $item->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->id }}', 'Siswa {{ addslashes($item->nama_lengkap) }}')"
                                                title="Hapus Siswa">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data siswa. Silakan klik tombol <strong>Tambah Siswa Baru</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($siswas->hasPages() || $siswas->total() > 0)
            <div
                class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $siswas->firstItem() ?? 0 }}</strong> -
                    <strong>{{ $siswas->lastItem() ?? 0 }}</strong> dari total <strong>{{ $siswas->total() }}</strong>
                    siswa
                </div>
                <div>
                    {{ $siswas->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT MASTER SISWA                                     -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormSiswa" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="formSiswa" action="{{ route('siswa.store') }}" method="POST"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-badge-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalSiswa">Tambah Data Master Siswa</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-3 p-md-4">
                            <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                <i class="bi bi-card-list me-2"></i>Identitas Pokok Peserta Didik
                            </h6>

                            <div class="row g-3">
                                <!-- NIS (Boleh Kosong / Nullable) -->
                                <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                        <input type="text" name="nis" id="nis"
                                            class="form-control font-monospace @error('nis') is-invalid @enderror"
                                            value="{{ old('nis') }}" placeholder="NIS Siswa" maxlength="20"
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                        <label for="nis">NIS (Nomor Induk Siswa Lokal)</label>
                                    </div>
                                    <div class="form-text small text-muted">Bersifat <strong>opsional</strong> (boleh
                                        dikosongkan jika belum terbit).</div>
                                </div>

                                <!-- NISN (Boleh Kosong / Nullable) -->
                                <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                        <input type="text" name="nisn" id="nisn"
                                            class="form-control font-monospace @error('nisn') is-invalid @enderror"
                                            value="{{ old('nisn') }}" placeholder="NISN 10 Digit" maxlength="10"
                                            pattern="\d{10}" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                        <label for="nisn">NISN (10 Digit Nasional)</label>
                                    </div>
                                    <div class="form-text small text-muted">Bersifat <strong>opsional</strong> (boleh
                                        dikosongkan jika belum terbit).</div>
                                </div>

                                <!-- Nama Lengkap -->
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" name="nama_lengkap" id="nama_lengkap"
                                            class="form-control @error('nama_lengkap') is-invalid @enderror"
                                            value="{{ old('nama_lengkap') }}" placeholder="Nama Lengkap Siswa"
                                            maxlength="150" required>
                                        <label for="nama_lengkap">Nama Lengkap Siswa <span
                                                class="text-danger">*</span></label>
                                    </div>
                                    <div class="form-text small">Sesuai dengan Akta Kelahiran / Ijazah jenjang sebelumnya.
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
                                        <label for="jenis_kelamin">Jenis Kelamin <span
                                                class="text-danger">*</span></label>
                                    </div>
                                </div>
                                <!-- Agama -->
                                <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                        <select name="agama" id="agama" class="form-select">
                                            <option value="">-- Pilih Agama --</option>
                                            <option value="Islam">Islam</option>
                                            <option value="Protestan">Kristen Protestan</option>
                                            <option value="Katolik">Kristen Katolik</option>
                                            <option value="Hindu">Hindu</option>
                                            <option value="Buddha">Buddha</option>
                                            <option value="Konghucu">Konghucu</option>
                                        </select>
                                        <label for="agama">Agama</label>
                                    </div>
                                </div>
                                <!-- Tanggal Masuk -->
                                <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                        <input type="date" name="tanggal_masuk" id="tanggal_masuk"
                                            class="form-control @error('tanggal_masuk') is-invalid @enderror"
                                            value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required>
                                        <label for="tanggal_masuk">Tanggal Masuk Sekolah <span
                                                class="text-danger">*</span></label>
                                    </div>
                                </div>

                                <!-- Tahun Pelajaran Mulai Masuk -->
                                <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                        <select name="pengaturan_id" id="pengaturan_id"
                                            class="form-select @error('pengaturan_id') is-invalid @enderror" required>
                                            <option value="">-- Pilih Tahun Pelajaran --</option>
                                            @foreach ($tahunPelajarans as $tp)
                                                <option value="{{ $tp->pengaturan_id }}"
                                                    {{ old('pengaturan_id') == $tp->pengaturan_id || $tp->is_active ? 'selected' : '' }}>
                                                    TA {{ $tp->tahun_ajaran }} {{ $tp->is_active ? '(Aktif)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="pengaturan_id">Tahun Pelajaran Masuk <span
                                                class="text-danger">*</span></label>
                                    </div>
                                </div>

                                <!-- Status Siswa -->
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-muted mb-2">Status Siswa <span
                                            class="text-danger">*</span></label>
                                    <div class="row g-2">
                                        <div class="col-6 col-sm-3">
                                            <input type="radio" class="btn-check" name="status_siswa" id="stAktif"
                                                value="aktif" checked>
                                            <label class="btn btn-outline-success w-100 btn-sm py-2 fw-semibold"
                                                for="stAktif">
                                                <i class="bi bi-check-circle me-1"></i> Aktif
                                            </label>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <input type="radio" class="btn-check" name="status_siswa" id="stLulus"
                                                value="lulus">
                                            <label class="btn btn-outline-info w-100 btn-sm py-2 fw-semibold"
                                                for="stLulus">
                                                <i class="bi bi-mortarboard me-1"></i> Lulus
                                            </label>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <input type="radio" class="btn-check" name="status_siswa" id="stMutasi"
                                                value="mutasi">
                                            <label class="btn btn-outline-warning w-100 btn-sm py-2 fw-semibold"
                                                for="stMutasi">
                                                <i class="bi bi-arrow-left-right me-1"></i> Mutasi
                                            </label>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <input type="radio" class="btn-check" name="status_siswa" id="stKeluar"
                                                value="keluar">
                                            <label class="btn btn-outline-danger w-100 btn-sm py-2 fw-semibold"
                                                for="stKeluar">
                                                <i class="bi bi-x-circle me-1"></i> Keluar
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Simpan Data Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ========================================================================= -->
    <!-- MODAL IMPORT EXCEL SISWA                                                  -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalImportSiswa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('siswa.import') }}" method="POST" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <div class="modal-header bg-success text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Import Data Siswa (Excel)</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="alert alert-info border-0 shadow-sm small rounded-3 mb-4">
                        <ul class="mb-0 ps-3">
                            <li><strong>Sistem Upsert:</strong> Jika NIS/NISN sudah ada, data diperbarui. Jika belum,
                                didaftarkan sebagai siswa baru.</li>
                            <li><strong>Kolom Agama:</strong> Isi atau pilih salah satu dari <code>Islam</code>,
                                <code>Protestan</code>, <code>Katolik</code>, <code>Hindu</code>, <code>Buddha</code>,
                                atau <code>Konghucu</code> (opsional).
                            </li>
                            <li><strong>Tanggal Masuk:</strong> Gunakan format teks <code>YYYY-MM-DD</code> (contoh:
                                2026-07-15) pada kolom tanggal masuk di Excel.</li>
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

                            <a href="{{ route('siswa.template') }}"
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
    <!-- MODAL RIWAYAT SISWA                                                       -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalRiwayatSiswa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-info text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Riwayat Penempatan Kelas Siswa</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-0 bg-light">
                    <!-- Header Profil Singkat -->
                    <div class="p-4 bg-white border-bottom d-flex gap-3 align-items-center">
                        <div id="riwayatInisial"
                            class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                            style="width: 60px; height: 60px; font-size: 1.5rem; flex-shrink: 0;">
                            -
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-1" id="riwayatNamaLengkap">Memuat Data...</h5>
                            <div class="small text-muted mb-1" id="riwayatNisNisn">NIS: - | NISN: -</div>
                            <div id="riwayatStatusBadge"></div>
                        </div>
                    </div>

                    <!-- Tabel Riwayat -->
                    <div class="p-4">
                        <h6 class="fw-bold text-dark mb-3"><i class="bi bi-list-check text-primary me-2"></i>Rekam Jejak
                            Kelas</h6>
                        <div class="table-responsive bg-white rounded-3 shadow-sm border">
                            <table class="table table-hover align-middle mb-0 text-center small">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th class="py-3 ps-3">Tahun Pelajaran</th>
                                        <th class="py-3 text-start">Nama Kelas</th>
                                        <th class="py-3 pe-3">Status Akhir</th>
                                    </tr>
                                </thead>
                                <tbody id="tabelRiwayatBody">
                                    <!-- Data di-render via AJAX -->
                                    <tr>
                                        <td colspan="4" class="py-4 text-muted">Sedang mengambil riwayat...</td>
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
    <script>
        const modalSiswaEl = document.getElementById('modalFormSiswa');
        const modalSiswa = new bootstrap.Modal(modalSiswaEl);
        const formSiswa = document.getElementById('formSiswa');
        const modalRiwayatEl = document.getElementById('modalRiwayatSiswa');
        const modalRiwayat = new bootstrap.Modal(modalRiwayatEl);

        window.bukaModalRiwayat = function(id) {
            // Tampilkan Modal & Indikator Loading
            document.getElementById('riwayatNamaLengkap').innerText = "Memuat Data...";
            document.getElementById('riwayatNisNisn').innerText = "Mohon tunggu...";
            document.getElementById('riwayatStatusBadge').innerHTML = "";
            document.getElementById('riwayatInisial').innerText = "-";
            document.getElementById('tabelRiwayatBody').innerHTML =
                '<tr><td colspan="4" class="py-5 text-center text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div> Memuat riwayat kelas...</td></tr>';

            modalRiwayat.show();

            // Ambil Data via Fetch API
            fetch(`{{ url('siswa') }}/${id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        let s = data.siswa;

                        // Render Profil Singkat
                        document.getElementById('riwayatNamaLengkap').innerText = s.nama_lengkap;
                        document.getElementById('riwayatNisNisn').innerText =
                            `NIS: ${s.nis ?? '-'} | NISN: ${s.nisn ?? '-'}`;
                        document.getElementById('riwayatInisial').innerText = s.nama_lengkap.substring(0, 1)
                            .toUpperCase();

                        // Render Badge Status
                        let bgStatus = 'bg-secondary';
                        if (s.status_siswa === 'aktif') bgStatus = 'bg-success';
                        else if (s.status_siswa === 'lulus') bgStatus = 'bg-info';
                        else if (s.status_siswa === 'mutasi') bgStatus = 'bg-warning text-dark';
                        else if (s.status_siswa === 'keluar') bgStatus = 'bg-danger';
                        document.getElementById('riwayatStatusBadge').innerHTML =
                            `<span class="badge ${bgStatus} text-uppercase px-2 py-1">Siswa ${s.status_siswa}</span>`;

                        // Render Tabel Riwayat Kelas
                        let htmlRiwayat = '';
                        if (data.riwayat.length > 0) {
                            data.riwayat.forEach(rw => {
                                let badgeAkhir = 'bg-secondary';
                                if (rw.status_akhir === 'proses') badgeAkhir = 'bg-warning text-dark';
                                else if (rw.status_akhir === 'naik') badgeAkhir = 'bg-success';
                                else if (rw.status_akhir === 'tinggal') badgeAkhir = 'bg-danger';
                                else if (rw.status_akhir === 'lulus') badgeAkhir = 'bg-info text-dark';

                                htmlRiwayat += `
                                <tr>
                                    <td class="py-2 ps-3 fw-bold">TA ${rw.pengaturan.tahun_ajaran}</td>
                                
                                    <td class="py-2 text-start fw-bold text-primary">
                                        ${rw.kelas ? rw.kelas.nama_kelas : '<span class="text-danger">Kelas Dihapus</span>'}
                                    </td>
                                    <td class="py-2 pe-3">
                                        <span class="badge ${badgeAkhir} text-uppercase">${rw.status_akhir}</span>
                                    </td>
                                </tr>
                            `;
                            });
                        } else {
                            htmlRiwayat =
                                '<tr><td colspan="4" class="py-4 text-center text-muted"><i class="bi bi-inbox me-2"></i>Siswa ini belum pernah dimasukkan ke kelas mana pun.</td></tr>';
                        }

                        document.getElementById('tabelRiwayatBody').innerHTML = htmlRiwayat;
                    }
                })
                .catch(err => {
                    document.getElementById('tabelRiwayatBody').innerHTML =
                        '<tr><td colspan="4" class="py-4 text-center text-danger">Gagal mengambil data dari server.</td></tr>';
                    console.error(err);
                });
        };


        window.bukaModalTambah = function() {
            formSiswa.reset();
            formSiswa.action = "{{ route('siswa.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalSiswa').innerText = "Tambah Data Master Siswa Baru";
            document.getElementById('stAktif').checked = true;
            modalSiswa.show();
        };

        window.bukaModalEdit = function(data) {
            formSiswa.reset();
            // Menggunakan ID sebagai parameter URL update
            formSiswa.action = "{{ url('siswa') }}/" + data.id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalSiswa').innerText = "Edit Data Siswa: " + data.nama_lengkap;

            document.getElementById('nis').value = data.nis || '';
            document.getElementById('nisn').value = data.nisn || '';
            document.getElementById('nama_lengkap').value = data.nama_lengkap;
            document.getElementById('jenis_kelamin').value = data.jenis_kelamin || '';
            document.getElementById('agama').value = data.agama || '';
            document.getElementById('pengaturan_id').value = data.pengaturan_id;

            if (data.tanggal_masuk) {
                document.getElementById('tanggal_masuk').value = data.tanggal_masuk.substring(0, 10);
            }

            if (data.status_siswa === 'aktif') document.getElementById('stAktif').checked = true;
            else if (data.status_siswa === 'lulus') document.getElementById('stLulus').checked = true;
            else if (data.status_siswa === 'mutasi') document.getElementById('stMutasi').checked = true;
            else if (data.status_siswa === 'keluar') document.getElementById('stKeluar').checked = true;

            modalSiswa.show();
        };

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
