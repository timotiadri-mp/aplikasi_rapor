@extends('layouts.app')

@section('title', 'Dashboard Akademik')

@section('content')
    @php
        $identitasSekolah = \App\Models\Sekolah::first();
        $pengaturanAktif =
            $pengaturanAktif ??
            (\App\Models\Pengaturan::where('is_active', true)->first() ?? \App\Models\Pengaturan::first());
        $daftarTingkat = collect($daftarKelas ?? [])
            ->pluck('angkatan')
            ->filter()
            ->unique()
            ->values();
    @endphp

    <!-- Banner Sambutan Dinamis dari Pengaturan Aktif -->
    <div class="card card-modern border-0 mb-4 overflow-hidden"
        style="background: linear-gradient(120deg, #1e3a8a, #2563eb); color: white;">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-white text-primary fw-semibold px-3 py-1 rounded-pill">
                        <i class="bi bi-calendar3 me-1"></i> TA {{ $pengaturanAktif->tahun_ajaran ?? '2026/2027' }}
                    </span>
                    <span class="badge bg-warning text-dark fw-semibold px-3 py-1 rounded-pill">
                        Semester {{ $pengaturanAktif->semester ?? 'Ganjil' }}
                    </span>
                    <span class="badge bg-info text-white fw-semibold px-3 py-1 rounded-pill">
                        {{ $pengaturanAktif->jenis_rapor ?? 'Kurikulum Merdeka' }}
                    </span>
                </div>
                <h4 class="fw-bold mb-1">Selamat Datang di Panel E-Rapor!</h4>
                <p class="mb-0 text-white-50 small">
                    Sistem penilaian akademik aktif untuk
                    <strong>Tahun Pelajaran {{ $pengaturanAktif->tahun_ajaran ?? '2026/2027' }} Semester
                        {{ $pengaturanAktif->semester ?? 'Ganjil' }}</strong>.
                </p>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <a href="{{ route('pengaturan.index') }}" class="btn btn-light text-primary fw-semibold shadow-sm">
                    <i class="bi bi-sliders me-1"></i> Kelola Periode
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Statistik Utama -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Konsentrasi Keahlian</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $totalJurusan ?? 0 }} <small
                                class="fs-6 fw-normal text-muted">Jurusan</small></h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Rombongan Belajar</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $totalKelas ?? 0 }} <small
                                class="fs-6 fw-normal text-muted">Kelas</small></h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Peserta Didik Aktif</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ number_format($totalAnggotaRombel ?? 0, 0, ',', '.') }}
                            <small class="fs-6 fw-normal text-muted">Siswa</small>
                        </h4>
                        {{-- <div class="text-muted" style="font-size: 0.72rem;">
                            {{ number_format($totalAnggotaRombel ?? 0, 0, ',', '.') }} masuk rombel TA aktif
                        </div> --}}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-medium">Akreditasi Sekolah</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $sekolah->akreditasi ?? 'A' }} <small
                                class="fs-6 fw-normal text-muted">(Unggul)</small></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Baris Informasi Jumlah Kelas & Total Siswa per Tingkat -->
    <div class="row g-3 mb-4">
        <!-- Tingkat X -->
        <div class="col-12 col-md-4">
            <div class="card card-modern p-3 h-100">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary fw-bold">
                            X
                        </div>
                        <div>
                            <div class="text-muted small">Tingkat Kelas X</div>
                            <h5 class="fw-bold mb-0 text-dark">
                                {{ $kelasPerTingkat['X'] ?? 0 }} <span class="fs-6 fw-normal text-muted">Kelas</span>
                            </h5>
                        </div>
                    </div>
                    <span
                        class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-people-fill me-1"></i>{{ number_format($siswaPerTingkat['X'] ?? 0, 0, ',', '.') }}
                        Siswa
                    </span>
                </div>
            </div>
        </div>

        <!-- Tingkat XI -->
        <div class="col-12 col-md-4">
            <div class="card card-modern p-3 h-100">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-success bg-opacity-10 text-success fw-bold">
                            XI
                        </div>
                        <div>
                            <div class="text-muted small">Tingkat Kelas XI</div>
                            <h5 class="fw-bold mb-0 text-dark">
                                {{ $kelasPerTingkat['XI'] ?? 0 }} <span class="fs-6 fw-normal text-muted">Kelas</span>
                            </h5>
                        </div>
                    </div>
                    <span
                        class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-people-fill me-1"></i>{{ number_format($siswaPerTingkat['XI'] ?? 0, 0, ',', '.') }}
                        Siswa
                    </span>
                </div>
            </div>
        </div>

        <!-- Tingkat XII -->
        <div class="col-12 col-md-4">
            <div class="card card-modern p-3 h-100">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning fw-bold">
                            XII
                        </div>
                        <div>
                            <div class="text-muted small">Tingkat Kelas XII</div>
                            <h5 class="fw-bold mb-0 text-dark">
                                {{ $kelasPerTingkat['XII'] ?? 0 }} <span class="fs-6 fw-normal text-muted">Kelas</span>
                            </h5>
                        </div>
                    </div>
                    <span
                        class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill fw-semibold">
                        <i
                            class="bi bi-people-fill me-1"></i>{{ number_format($siswaPerTingkat['XII'] ?? 0, 0, ',', '.') }}
                        Siswa
                    </span>
                </div>
            </div>
        </div>
    </div>


    <!-- Baris Grafik Statistik Peserta Didik (Per Jurusan & Per Kelas) -->
    <div class="row g-4 mb-4">
        <!-- Grafik 1: Jumlah Siswa per Jurusan -->
        <div class="col-12 col-xl-5">
            <div class="card card-modern h-100">
                <div
                    class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-pie-chart-fill text-primary me-2"></i>Sebaran Siswa per Jurusan
                        </h6>
                        <small class="text-muted" style="font-size: 0.74rem;">Total peserta didik aktif per konsentrasi
                            keahlian</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">{{ $totalJurusan ?? 0 }} Jurusan</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    @if (collect($chartJurusan ?? [])->sum('total_siswa') === 0)
                        <div class="text-center py-5 text-muted my-auto">
                            <i class="bi bi-bar-chart fs-1 d-block mb-2 opacity-50"></i>
                            <div class="small">Belum ada data anggota rombel pada Tahun Pelajaran aktif.</div>
                        </div>
                    @else
                        <div style="position: relative; height: 245px;">
                            <canvas id="chartSiswaJurusan"></canvas>
                        </div>

                        <div class="mt-3 pt-2 border-top">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tbody>
                                        @foreach ($chartJurusan as $idx => $cj)
                                            <tr>
                                                <td class="ps-0">
                                                    <span class="d-inline-block rounded-circle me-1 legend-dot-jurusan"
                                                        data-index="{{ $idx }}"
                                                        style="width: 10px; height: 10px; background-color: #2563eb;"></span>
                                                    <span class="fw-semibold text-dark">{{ $cj['label'] }}</span>
                                                    <span class="text-muted">({{ $cj['jumlah_kelas'] }} Rombel)</span>
                                                </td>
                                                <td class="text-end pe-0 fw-bold text-primary">
                                                    {{ $cj['total_siswa'] }} Siswa
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Grafik 2: Jumlah Siswa per Kelas -->
        <div class="col-12 col-xl-7">
            <div class="card card-modern h-100">
                <div
                    class="card-header bg-transparent border-bottom py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-bar-chart-fill text-success me-2"></i>Jumlah Siswa per Kelas
                        </h6>
                        <small class="text-muted" style="font-size: 0.74rem;">Perbandingan jumlah peserta didik Laki-laki
                            &
                            Perempuan per rombel</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <select id="filterChartJurusan" class="form-select form-select-sm" style="max-width: 190px;">
                            <option value="">Semua Jurusan</option>
                            @foreach ($semuaJurusan ?? [] as $j)
                                <option value="{{ $j->jurusan_id }}">{{ $j->konsentrasi_keahlian }}</option>
                            @endforeach
                        </select>
                        <select id="filterChartTingkat" class="form-select form-select-sm" style="max-width: 135px;">
                            <option value="">Semua Tingkat</option>
                            @foreach ($daftarTingkat as $tkt)
                                <option value="{{ $tkt }}">Tingkat {{ $tkt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-body d-flex flex-column justify-content-center">
                    @if (count($chartKelas ?? []) === 0)
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-door-closed fs-1 d-block mb-2 opacity-50"></i>
                            <div class="small">Belum ada data kelas yang terdaftar.</div>
                        </div>
                    @else
                        <div style="position: relative; height: 320px;">
                            <canvas id="chartSiswaKelas"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Baris Konten Profil Sekolah & Tabel Daftar Rombel Dinamis -->
    <div class="row g-4">
        <!-- Kiri: Profil Sekolah -->
        <div class="col-12 col-xl-4">
            <div class="card card-modern h-100">
                <div
                    class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-building-check text-primary me-2"></i>Profil Satuan Pendidikan
                    </h6>
                    <span class="badge bg-primary-subtle text-primary">NPSN: {{ $sekolah->npsn ?? '-' }}</span>
                </div>
                <div class="card-body">
                    <div class="p-3 rounded-3 bg-light mb-3 border">
                        <div class="fw-bold text-dark fs-6">{{ $sekolah->nama_sekolah ?? 'Belum diatur' }}</div>
                        <div class="text-muted small mt-1">
                            <i class="bi bi-geo-alt me-1 text-danger"></i>{{ $sekolah->alamat ?? '-' }}
                        </div>
                    </div>

                    <div class="small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Kepala Sekolah</span>
                            <span
                                class="fw-semibold text-dark text-end">{{ $sekolah->kepalaSekolah->nama ?? 'Belum diatur' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">NIP Kepala Sekolah</span>
                            <span class="fw-semibold text-dark">{{ $sekolah->kepalaSekolah->nip ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Wilayah</span>
                            <span class="fw-semibold text-dark">{{ $sekolah->kabupaten_kota ?? '-' }},
                                {{ $sekolah->provinsi ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Email Resmi</span>
                            <span class="fw-semibold text-primary">{{ $sekolah->email ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kanan: Tabel Daftar Rombel Dinamis -->
        <div class="col-12 col-xl-8">
            <div class="card card-modern h-100">
                <div
                    class="card-header bg-transparent border-bottom py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-table text-primary me-2"></i>Daftar Rombel Aktif
                            <span class="badge bg-primary-subtle text-primary ms-1" id="badgeTotalRombelTampil">
                                {{ count($daftarKelas ?? []) }} Rombel
                            </span>
                        </h6>
                        <small class="text-muted" style="font-size: 0.74rem;">
                            Data rombel, wali kelas, dan jumlah siswa pada TA {{ $pengaturanAktif->tahun_ajaran ?? '-' }}
                        </small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-primary fw-semibold" data-bs-toggle="modal"
                            data-bs-target="#modalTambahKelas">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Rombel
                        </button>
                        <a href="{{ route('anggota-kelas.index') }}" class="btn btn-sm btn-outline-primary">
                            Kelola Anggota <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <!-- Bar Filter Dinamis Tabel Rombel -->
                <div class="px-3 py-2.5 bg-light border-bottom">
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <select id="filterTabelJurusan" class="form-select form-select-sm">
                                <option value="">Semua Konsentrasi Keahlian</option>
                                @foreach ($semuaJurusan ?? [] as $j)
                                    <option value="{{ $j->jurusan_id }}">{{ $j->konsentrasi_keahlian }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <select id="filterTabelTingkat" class="form-select form-select-sm">
                                <option value="">Semua Tingkat</option>
                                @foreach ($daftarTingkat as $tkt)
                                    <option value="{{ $tkt }}">Tingkat {{ $tkt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="cariRombelInput" class="form-control"
                                    placeholder="Cari nama kelas atau wali kelas...">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 410px;">
                        <table class="table table-hover align-middle mb-0" id="tabelRombelDinamis">
                            <thead class="table-light small text-secondary sticky-top" style="z-index: 2;">
                                <tr>
                                    <th class="ps-4 py-2.5" style="width: 48px;">No</th>
                                    <th class="py-2.5" style="min-width: 130px;">Nama Kelas</th>
                                    <th class="py-2.5" style="min-width: 190px;">Konsentrasi Keahlian</th>
                                    <th class="py-2.5" style="min-width: 175px;">Wali Kelas</th>
                                    <th class="py-2.5 text-center" style="min-width: 120px;">Jumlah Siswa</th>
                                    <th class="py-2.5 text-center pe-3" style="width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($daftarKelas ?? [] as $idx => $k)
                                    <tr class="baris-rombel" data-jurusan="{{ $k->jurusan_id }}"
                                        data-tingkat="{{ $k->angkatan }}" data-siswa="{{ $k->jumlah_siswa }}"
                                        data-search="{{ strtolower(($k->nama_kelas ?? '') . ' ' . ($k->jurusan->konsentrasi_keahlian ?? '') . ' ' . ($k->wali_kelas_nama ?? '')) }}">
                                        <td class="ps-4 fw-semibold text-muted nomor-urut">{{ $idx + 1 }}</td>
                                        <td>
                                            <span class="badge bg-primary px-2.5 py-1">{{ $k->nama_kelas }}</span>
                                            @if ($k->angkatan)
                                                <span class="badge bg-light text-secondary border ms-1">Tk.
                                                    {{ $k->angkatan }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">
                                                {{ $k->jurusan->konsentrasi_keahlian ?? '-' }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ $k->jurusan->program_keahlian ?? '-' }}</div>
                                        </td>
                                        <td>
                                            @if ($k->wali_kelas_nama)
                                                <div class="fw-medium text-dark">
                                                    <i
                                                        class="bi bi-person-badge text-primary me-1"></i>{{ $k->wali_kelas_nama }}
                                                </div>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis">Belum
                                                    Diatur</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span
                                                class="badge {{ $k->jumlah_siswa > 0 ? 'bg-success-subtle text-success border border-success border-opacity-25' : 'bg-secondary-subtle text-secondary' }} px-2.5 py-1 fw-bold">
                                                {{ $k->jumlah_siswa }} Siswa
                                            </span>
                                            @if ($k->jumlah_siswa > 0)
                                                <div class="text-muted mt-0.5" style="font-size: 0.69rem;">
                                                    L: {{ $k->jumlah_laki }} &bull; P: {{ $k->jumlah_perempuan }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center pe-3">
                                            <a href="{{ route('anggota-kelas.manage', $k->kelas_id) }}"
                                                class="btn btn-sm btn-outline-primary py-1 px-2"
                                                title="Kelola Anggota Rombel {{ $k->nama_kelas }}">
                                                <i class="bi bi-people"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="rowRombelEmpty">
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada data rombel.</td>
                                    </tr>
                                @endforelse
                                <tr id="rowFilterKosong" class="d-none">
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Tidak ada rombel yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div
                    class="card-footer bg-light border-top py-2 px-4 d-flex justify-content-between align-items-center small text-muted">
                    <span id="infoRingkasanRombel">
                        Menampilkan <strong>{{ count($daftarKelas ?? []) }}</strong> rombel dengan total
                        <strong>{{ number_format($totalSiswaAktif ?? 0, 0, ',', '.') }}</strong> peserta didik aktif.
                    </span>
                    <a href="{{ route('kelas.index') }}" class="text-decoration-none fw-semibold">
                        Master Data Kelas <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Kelas Singkat -->
    <div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('kelas.store') }}" method="POST" class="modal-content border-0 shadow">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Tambah Kelas Cepat</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kelas / Rombel</label>
                        <input type="text" name="nama_kelas" class="form-control text-uppercase"
                            placeholder="Contoh: X PPLG 2" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tingkat / Angkatan</label>
                        <select name="angkatan" class="form-select" required>
                            <option value="X">Tingkat X</option>
                            <option value="XI">Tingkat XI</option>
                            <option value="XII">Tingkat XII</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih Jurusan</label>
                        <select name="jurusan_id" class="form-select" required>
                            <option value="">-- Pilih Jurusan --</option>
                            @foreach ($semuaJurusan ?? \App\Models\Jurusan::orderBy('konsentrasi_keahlian')->get() as $j)
                                <option value="{{ $j->jurusan_id }}">{{ $j->konsentrasi_keahlian }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i
                            class="bi bi-check2-circle me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        const DATA_CHART_JURUSAN = @json($chartJurusan ?? []);
        const DATA_CHART_KELAS = @json($chartKelas ?? []);

        const PALETTE_JURUSAN = [
            '#2563eb', '#10b981', '#f59e0b', '#8b5cf6',
            '#ec4899', '#06b6d4', '#f97316', '#14b8a6'
        ];

        // Sesuaikan warna dot legenda tabel jurusan
        document.querySelectorAll('.legend-dot-jurusan').forEach(dot => {
            const idx = parseInt(dot.dataset.index, 10) || 0;
            dot.style.backgroundColor = PALETTE_JURUSAN[idx % PALETTE_JURUSAN.length];
        });

        // 1. Inisialisasi Grafik Jumlah Siswa per Jurusan (Doughnut)
        const ctxJurusan = document.getElementById('chartSiswaJurusan');
        if (ctxJurusan && DATA_CHART_JURUSAN.length > 0) {
            new Chart(ctxJurusan, {
                type: 'doughnut',
                data: {
                    labels: DATA_CHART_JURUSAN.map(item => item.label),
                    datasets: [{
                        data: DATA_CHART_JURUSAN.map(item => item.total_siswa),
                        backgroundColor: DATA_CHART_JURUSAN.map((_, idx) => PALETTE_JURUSAN[idx %
                            PALETTE_JURUSAN.length]),
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const item = DATA_CHART_JURUSAN[context.dataIndex];
                                    const total = DATA_CHART_JURUSAN.reduce((sum, x) => sum + x.total_siswa, 0);
                                    const pct = total > 0 ? ((item.total_siswa / total) * 100).toFixed(1) : 0;
                                    return ` ${item.total_siswa} Siswa (${pct}%) • L: ${item.laki}, P: ${item.perempuan}`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Inisialisasi Grafik Jumlah Siswa per Kelas (Stacked Bar Laki-laki & Perempuan)
        const ctxKelas = document.getElementById('chartSiswaKelas');
        let chartKelasInstance = null;

        function renderChartKelas() {
            if (!ctxKelas || DATA_CHART_KELAS.length === 0) return;

            const jurusanFilter = document.getElementById('filterChartJurusan')?.value || '';
            const tingkatFilter = document.getElementById('filterChartTingkat')?.value || '';

            const filtered = DATA_CHART_KELAS.filter(item => {
                const matchJurusan = !jurusanFilter || String(item.jurusan_id) === String(jurusanFilter);
                const matchTingkat = !tingkatFilter || String(item.angkatan) === String(tingkatFilter);
                return matchJurusan && matchTingkat;
            });

            if (chartKelasInstance) {
                chartKelasInstance.destroy();
            }

            chartKelasInstance = new Chart(ctxKelas, {
                type: 'bar',
                data: {
                    labels: filtered.map(item => item.nama_kelas),
                    datasets: [{
                            label: 'Laki-laki',
                            data: filtered.map(item => item.laki),
                            backgroundColor: '#2563eb',
                            borderRadius: 4,
                            maxBarThickness: 32
                        },
                        {
                            label: 'Perempuan',
                            data: filtered.map(item => item.perempuan),
                            backgroundColor: '#ec4899',
                            borderRadius: 4,
                            maxBarThickness: 32
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: {
                                    size: 11,
                                    weight: '600'
                                }
                            }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: '#f1f5f9'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                boxWidth: 12,
                                usePointStyle: true,
                                font: {
                                    size: 11,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                afterBody: function(contexts) {
                                    if (!contexts.length) return '';
                                    const item = filtered[contexts[0].dataIndex];
                                    return [
                                        `Total Siswa: ${item.total_siswa} Siswa`,
                                        `Jurusan: ${item.nama_jurusan}`
                                    ];
                                }
                            }
                        }
                    }
                }
            });
        }

        renderChartKelas();
        document.getElementById('filterChartJurusan')?.addEventListener('change', renderChartKelas);
        document.getElementById('filterChartTingkat')?.addEventListener('change', renderChartKelas);

        // 3. Filter & Pencarian Dinamis pada Tabel Daftar Rombel
        const elFilterJurusan = document.getElementById('filterTabelJurusan');
        const elFilterTingkat = document.getElementById('filterTabelTingkat');
        const elCariRombel = document.getElementById('cariRombelInput');

        function filterTabelRombel() {
            const jurusanVal = elFilterJurusan?.value || '';
            const tingkatVal = elFilterTingkat?.value || '';
            const keyword = (elCariRombel?.value || '').toLowerCase().trim();

            const rows = document.querySelectorAll('#tabelRombelDinamis tbody .baris-rombel');
            let nomor = 1;
            let totalSiswaTampil = 0;

            rows.forEach(row => {
                const matchJurusan = !jurusanVal || String(row.dataset.jurusan) === String(jurusanVal);
                const matchTingkat = !tingkatVal || String(row.dataset.tingkat) === String(tingkatVal);
                const matchKeyword = !keyword || (row.dataset.search || '').includes(keyword);

                if (matchJurusan && matchTingkat && matchKeyword) {
                    row.style.display = '';
                    const cellNo = row.querySelector('.nomor-urut');
                    if (cellNo) cellNo.textContent = nomor++;
                    totalSiswaTampil += parseInt(row.dataset.siswa, 10) || 0;
                } else {
                    row.style.display = 'none';
                }
            });

            const jumlahTampil = nomor - 1;
            const rowKosong = document.getElementById('rowFilterKosong');
            if (rowKosong && rows.length > 0) {
                rowKosong.classList.toggle('d-none', jumlahTampil > 0);
            }

            const badgeTotal = document.getElementById('badgeTotalRombelTampil');
            if (badgeTotal) badgeTotal.textContent = `${jumlahTampil} Rombel`;

            const infoRingkasan = document.getElementById('infoRingkasanRombel');
            if (infoRingkasan) {
                infoRingkasan.innerHTML =
                    `Menampilkan <strong>${jumlahTampil}</strong> rombel dengan total <strong>${totalSiswaTampil.toLocaleString('id-ID')}</strong> peserta didik aktif.`;
            }
        }

        elFilterJurusan?.addEventListener('change', filterTabelRombel);
        elFilterTingkat?.addEventListener('change', filterTabelRombel);
        elCariRombel?.addEventListener('input', filterTabelRombel);
    </script>
@endpush
