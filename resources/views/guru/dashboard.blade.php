@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
    <div class="container-fluid px-0">

        <!-- 1. BANNER SAMBUTAN GURU -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden"
            style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%);">
            <div class="card-body p-4 p-md-4 text-white">
                <div class="row align-items-center g-3">
                    <div class="col-12 col-lg-8">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge bg-white text-primary fw-semibold px-3 py-1">
                                <i class="bi bi-person-badge me-1"></i> Guru Mata Pelajaran
                            </span>
                            @if ($waliKelas)
                                <span class="badge bg-warning text-dark fw-bold px-3 py-1">
                                    <i class="bi bi-star-fill me-1"></i> Wali Kelas
                                    {{ $waliKelas->kelas->nama_kelas ?? '-' }}
                                </span>
                            @endif
                        </div>

                        <h4 class="fw-bold mb-1">
                            Selamat Datang, {{ $guru->nama_lengkap ?? $user->name }}!
                        </h4>
                        <p class="mb-0 text-white-50 small">
                            @if (!empty($guru->nip))
                                NIP: <strong class="text-white">{{ $guru->nip }}</strong> &bull;
                            @endif
                            Silakan pilih kelas di bawah ini untuk mengelola nilai capaian kompetensi peserta didik.
                        </p>
                    </div>

                    <div class="col-12 col-lg-4 text-lg-end">
                        @if ($pengaturanAktif)
                            <div
                                class="d-inline-block text-start text-lg-end bg-white bg-opacity-10 border border-white border-opacity-25 rounded-3 px-3 py-2">
                                <div class="small text-white-50">Tahun Pelajaran Aktif</div>
                                <div class="fw-bold">
                                    {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (!$pengaturanAktif)
            <div class="alert alert-warning border-0 shadow-sm rounded-3">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Saat ini belum ada <strong>Tahun Pelajaran Aktif</strong> yang ditetapkan oleh Admin.
            </div>
        @else
            <!-- 2. KARTU RINGKASAN STATISTIK -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card card-modern p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon bg-primary-subtle text-primary">
                                <i class="bi bi-journal-bookmark-fill"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-medium">Mapel Reguler</div>
                                <h4 class="fw-bold text-dark mb-0">{{ $daftarMengajarReguler->count() }} <span
                                        class="fs-6 fw-normal text-muted">Kelas</span></h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card card-modern p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon bg-info-subtle text-info">
                                <i class="bi bi-collection-fill"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-medium">Mapel Pilihan</div>
                                <h4 class="fw-bold text-dark mb-0">{{ $daftarMengajarPilihan->count() }} <span
                                        class="fs-6 fw-normal text-muted">Kelas</span></h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card card-modern p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon bg-success-subtle text-success">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-medium">Progres Penilaian</div>
                                <h4 class="fw-bold text-dark mb-0">
                                    {{ $totalKelasSelesai }} <span class="fs-6 fw-normal text-muted">/
                                        {{ $totalKelasDiampu }} Selesai</span>
                                </h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card card-modern p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div
                                class="stat-icon {{ $waliKelas ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary' }}">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-medium">Tugas Wali Kelas</div>
                                @if ($waliKelas)
                                    <h5 class="fw-bold text-dark mb-0">{{ $waliKelas->kelas->nama_kelas ?? '-' }}</h5>
                                    <small class="text-muted">{{ $jumlahSiswaPerwalian }} Peserta Didik</small>
                                @else
                                    <div class="fw-semibold text-muted mt-1">Bukan Wali Kelas</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. PANEL KHUSUS WALI KELAS (MUNCUL JIKA GURU ADALAH WALI KELAS) -->
            <!-- 3. PANEL KHUSUS WALI KELAS -->
            @if ($waliKelas)
                <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-warning border-4 bg-white">
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="stat-icon bg-warning-subtle text-warning">
                                    <i class="bi bi-person-badge-fill"></i>
                                </div>
                                <div>
                                    <span class="badge bg-warning-subtle text-dark border border-warning mb-1">
                                        Akses Khusus Wali Kelas
                                    </span>
                                    <h5 class="fw-bold text-dark mb-1">
                                        Kelas Perwalian: {{ $waliKelas->kelas->nama_kelas ?? '-' }}
                                        ({{ $jumlahSiswaPerwalian }} Murid)
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        Kelola rekap kehadiran, catatan wali kelas, ekstrakurikuler, prestasi, serta cetak
                                        rapor kelas perwalian Anda.
                                    </p>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ Route::has('guru.wali-kelas.kehadiran.index') ? route('guru.wali-kelas.kehadiran.index') : '#' }}"
                                    class="btn btn-outline-primary btn-sm fw-semibold px-3 py-2">
                                    <i class="bi bi-calendar-check me-1"></i> Kehadiran & Catatan
                                </a>
                                <a href="{{ Route::has('guru.wali-kelas.ekskul.index') ? route('guru.wali-kelas.ekskul.index') : '#' }}"
                                    class="btn btn-outline-success btn-sm fw-semibold px-3 py-2">
                                    <i class="bi bi-trophy me-1"></i> Ekstrakurikuler
                                </a>
                                <a href="{{ Route::has('guru.wali-kelas.prestasi.index') ? route('guru.wali-kelas.prestasi.index') : '#' }}"
                                    class="btn btn-outline-info btn-sm fw-semibold px-3 py-2 text-dark">
                                    <i class="bi bi-award me-1"></i> Prestasi
                                </a>
                                <a href="{{ route('guru.wali-kelas.leger.index') }}"
                                    class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-2">
                                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Leger Kelas
                                </a>
                                <a href="{{ Route::has('guru.wali-kelas.rapor') ? route('guru.wali-kelas.rapor') : '#' }}"
                                    class="btn btn-warning btn-sm fw-bold px-3 py-2 text-dark shadow-sm">
                                    <i class="bi bi-printer-fill me-1"></i> Cetak Rapor Kelas
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 4. DAFTAR KELAS & MATA PELAJARAN REGULER -->
            <div class="card card-modern mb-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-journal-text text-primary me-2"></i>Daftar Mengajar Mata Pelajaran Reguler
                        </h6>
                        <small class="text-muted">Klik tombol <strong>Input Nilai</strong> pada kelas yang ingin diisi
                            nilainya.</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary px-3 py-2">
                        {{ $daftarMengajarReguler->count() }} Rombel
                    </span>
                </div>

                <div class="card-body p-0">
                    @if ($daftarMengajarReguler->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                            <p class="mb-0 small">Belum ada plotting mata pelajaran reguler untuk Anda pada semester ini.
                            </p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-uppercase text-secondary">
                                    <tr>
                                        <th class="ps-4 py-3" style="width: 50px;">No</th>
                                        <th class="py-3">Kelas</th>
                                        <th class="py-3">Mata Pelajaran</th>
                                        <th class="py-3" style="width: 240px;">Progres Pengisian Nilai</th>
                                        <th class="text-end pe-4 py-3" style="width: 170px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftarMengajarReguler as $idx => $item)
                                        <tr>
                                            <td class="ps-4 text-muted small">{{ $idx + 1 }}</td>
                                            <td>
                                                <span class="fw-bold text-dark">{{ $item->nama_kelas }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $item->nama_mapel }}</div>
                                                <span class="badge bg-light text-secondary border"
                                                    style="font-size: 0.72rem;">
                                                    {{ $item->kelompok }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="text-muted">{{ $item->sudah_dinilai }} /
                                                        {{ $item->total_siswa }} Siswa</span>
                                                    <span
                                                        class="fw-bold {{ $item->persen == 100 ? 'text-success' : 'text-primary' }}">
                                                        {{ $item->persen }}%
                                                    </span>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar {{ $item->persen == 100 ? 'bg-success' : 'bg-primary' }}"
                                                        role="progressbar" style="width: {{ $item->persen }}%"></div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index', ['pembelajaran_id' => $item->id]) : '#input-nilai-' . $item->id }}"
                                                    class="btn btn-sm {{ $item->persen == 100 ? 'btn-outline-success' : 'btn-primary' }} fw-semibold px-3">
                                                    <i class="bi bi-pencil-square me-1"></i>
                                                    {{ $item->persen == 100 ? 'Lihat / Edit Nilai' : 'Input Nilai' }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            @php
                $pengaturanDash = $pengaturanAktif ?? \App\Models\Pengaturan::where('is_active', true)->first();
                $kokurikulerDiampu = collect();

                if ($pengaturanDash && Auth::check() && Auth::user()->guru_id) {
                    $kokurikulerDiampu = \App\Models\Kokurikuler::where('pengaturan_id', $pengaturanDash->pengaturan_id)
                        ->whereHas('gurus', fn($q) => $q->where('gurus.id', Auth::user()->guru_id))
                        ->orderBy('id', 'asc')
                        ->get();
                }
            @endphp

            @if ($kokurikulerDiampu->isNotEmpty())
                <div class="card card-modern border-0 shadow-sm border-start border-success border-4 mb-4">
                    <div class="card-body p-4">
                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                            <div>
                                <span
                                    class="badge bg-success-subtle text-success border border-success border-opacity-25 mb-1">
                                    <i class="bi bi-award-fill me-1"></i> Guru Pengampu Kokurikuler
                                </span>
                                <h5 class="fw-bold text-dark mb-1">Penilaian Kegiatan / Tema Kokurikuler</h5>
                                <p class="text-muted small mb-0">
                                    Anda terdaftar sebagai pengampu {{ $kokurikulerDiampu->count() }} kegiatan kokurikuler
                                    pada TA {{ $pengaturanDash->tahun_ajaran }} (Semester
                                    {{ $pengaturanDash->semester }}).
                                </p>
                            </div>
                            <a href="{{ route('kokurikuler.index') }}"
                                class="btn btn-success btn-sm fw-semibold px-3 py-2 shadow-sm">
                                <i class="bi bi-pencil-square me-1"></i> Input Nilai Kokurikuler
                            </a>
                        </div>

                        <div class="row g-2">
                            @foreach ($kokurikulerDiampu as $keg)
                                <div class="col-12 col-md-6">
                                    <div
                                        class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-bold text-primary small">{{ $keg->kode_kegiatan }}</div>
                                            <div class="fw-semibold text-dark">{{ $keg->nama_kegiatan }}</div>
                                            <div class="text-muted" style="font-size: 0.78rem;">
                                                Sasaran:
                                                <strong>{{ $keg->tingkat ? 'Tingkat ' . $keg->tingkat : 'Semua Tingkat' }}</strong>
                                            </div>
                                        </div>
                                        <a href="{{ route('kokurikuler.index', ['kokurikuler_id' => $keg->id]) }}"
                                            class="btn btn-outline-success btn-sm fw-semibold text-nowrap">
                                            Isi Nilai <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- 5. DAFTAR KELAS MATA PELAJARAN PILIHAN (MUNCUL JIKA GURU MENGAMPU MAPEL PILIHAN) -->
            @if ($daftarMengajarPilihan->isNotEmpty())
                <div class="card card-modern mb-4 overflow-hidden">
                    <div
                        class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-collection-fill text-info me-2"></i>Daftar Mengajar Mata Pelajaran Pilihan
                            </h6>
                            <small class="text-muted">Kelas lintas rombel untuk mata pelajaran pilihan yang Anda
                                ampu.</small>
                        </div>
                        <span class="badge bg-info-subtle text-info px-3 py-2">
                            {{ $daftarMengajarPilihan->count() }} Kelas Pilihan
                        </span>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-uppercase text-secondary">
                                    <tr>
                                        <th class="ps-4 py-3" style="width: 50px;">No</th>
                                        <th class="py-3">Kelas Pilihan</th>
                                        <th class="py-3">Mata Pelajaran Pilihan</th>
                                        <th class="py-3" style="width: 240px;">Progres Pengisian Nilai</th>
                                        <th class="text-end pe-4 py-3" style="width: 170px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftarMengajarPilihan as $idx => $kp)
                                        <tr>
                                            <td class="ps-4 text-muted small">{{ $idx + 1 }}</td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary me-1">Tingkat
                                                    {{ $kp->angkatan }}</span>
                                                <span class="fw-bold text-dark">{{ $kp->nama_kelas_pilihan }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $kp->nama_mapel_pilihan }}</div>
                                                <small class="text-muted">[{{ $kp->kode_mapel }}] Mata Pelajaran
                                                    Pilihan</small>
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="text-muted">{{ $kp->sudah_dinilai }} /
                                                        {{ $kp->total_siswa }} Siswa</span>
                                                    <span
                                                        class="fw-bold {{ $kp->persen == 100 ? 'text-success' : 'text-info' }}">
                                                        {{ $kp->persen }}%
                                                    </span>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar {{ $kp->persen == 100 ? 'bg-success' : 'bg-info' }}"
                                                        role="progressbar" style="width: {{ $kp->persen }}%"></div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="{{ Route::has('guru.nilai-pilihan.index') ? route('guru.nilai-pilihan.index', ['kelas_pilihan_id' => $kp->id]) : '#input-nilai-pilihan-' . $kp->id }}"
                                                    class="btn btn-sm {{ $kp->persen == 100 ? 'btn-outline-success' : 'btn-info text-white' }} fw-semibold px-3">
                                                    <i class="bi bi-pencil-square me-1"></i>
                                                    {{ $kp->persen == 100 ? 'Lihat / Edit Nilai' : 'Input Nilai' }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endif

    </div>
@endsection
