@extends('layouts.app')

@section('title', 'Input Nilai Siswa')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .table-nilai th,
        .table-nilai td {
            vertical-align: middle;
            font-size: 0.82rem;
        }

        .sticky-col {
            position: sticky;
            left: 0;
            z-index: 2;
            background-color: #fff;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
        }

        thead .sticky-col {
            z-index: 3;
            background-color: #f8f9fa;
        }

        .input-nilai {
            width: 72px;
            text-align: center;
            font-weight: 600;
            padding: 0.25rem 0.4rem;
        }

        .input-nilai:disabled {
            background-color: #f1f5f9;
            color: #334155;
            cursor: not-allowed;
        }

        .deskripsi-cell {
            min-width: 240px;
            max-width: 290px;
            white-space: normal;
            line-height: 1.35;
            font-size: 0.78rem;
        }
    </style>

    @php
        $isGuru = Auth::check() && Auth::user()->isGuru();
        $isLocked = $isValidated ?? false;
        $hasSavedNilai = $nilaiExisting->whereNotNull('nilai_akhir')->isNotEmpty();
    @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-journal-check text-primary me-2"></i>Input Nilai Siswa
            </h4>
            <p class="text-muted small mb-0">
                Input nilai sumatif per TP dan nilai SAS (Teori/Project) untuk menghitung nilai akhir dan deskripsi rapor
                otomatis.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Pemilih Dinamis: 1. Kelas -> 2. Mata Pelajaran -> 3. Guru -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ $isGuru ? route('guru.nilai.index') : route('nilai-siswa.index') }}" method="GET"
                    id="formFilterNilai" class="row g-2 align-items-end">
                    <input type="hidden" name="pembelajaran_id" id="hiddenPembelajaranId"
                        value="{{ $pembelajaran->id ?? '' }}">

                    <!-- 1. Pilih Kelas -->
                    <div class="col-12 col-md-3">
                        <label for="filterKelas" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">1</span> Pilih Kelas
                        </label>
                        <select id="filterKelas" class="form-select border-primary" required>
                            <option value="">-- Pilih Kelas --</option>
                        </select>
                    </div>

                    <!-- 2. Pilih Mata Pelajaran -->
                    <div class="col-12 col-md-4">
                        <label for="filterMapel" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">2</span> Pilih Mata Pelajaran
                        </label>
                        <select id="filterMapel" class="form-select border-primary" disabled required>
                            <option value="">-- Pilih Kelas Terlebih Dahulu --</option>
                        </select>
                    </div>

                    <!-- 3. Pilih Guru -->
                    <div class="col-12 col-md-3">
                        <label for="filterGuru" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">3</span> Pilih Guru Pengampu
                        </label>
                        <select id="filterGuru" class="form-select border-primary" disabled required>
                            <option value="">-- Pilih Mapel Terlebih Dahulu --</option>
                        </select>
                    </div>

                    <!-- Tombol Buka -->
                    <div class="col-12 col-md-2">
                        <button type="submit" id="btnBukaNilai" class="btn btn-primary w-100 fw-semibold"
                            {{ $pembelajaran ? '' : 'disabled' }}>
                            <i class="bi bi-table me-1"></i> Buka Nilai
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (!$pembelajaran)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-journal-text fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Kelas, Mata Pelajaran & Guru</strong> di atas untuk mulai menginput nilai siswa.
                </div>
            </div>
        @else
            <!-- Banner Status Validasi Nilai -->
            @if ($isValidated)
                <div
                    class="alert alert-success border-0 shadow-sm rounded-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
                    <div>
                        <div class="fw-bold">
                            <i class="bi bi-patch-check-fill me-1"></i>
                            Status Nilai: TERVALIDASI (Nilai Akhir Terkirim ke Wali Kelas)
                        </div>
                        <div class="small mt-1">
                            @if ($isGuru)
                                Nilai ini telah divalidasi
                                @if ($validatedInfo && $validatedInfo->validated_at)
                                    pada <strong>{{ $validatedInfo->validated_at->translatedFormat('d F Y H:i') }}</strong>
                                @endif
                                dan sudah dikunci. Jika terdapat kekeliruan nilai, silakan hubungi
                                <strong>Administrator</strong> untuk pembatalan validasi.
                            @else
                                Nilai ini sudah divalidasi oleh guru pengajar
                                @if ($validatedInfo && $validatedInfo->validated_at)
                                    pada <strong>{{ $validatedInfo->validated_at->translatedFormat('d F Y H:i') }}</strong>
                                @endif
                                . Klik tombol <strong>Pembatalan Validasi</strong> apabila nilai perlu dibuka kembali untuk
                                diperbaiki.
                            @endif
                        </div>
                    </div>

                    @if (!$isGuru)
                        <button type="button"
                            class="btn btn-danger btn-sm fw-semibold flex-shrink-0 shadow-sm btn-batal-validasi">
                            <i class="bi bi-x-circle-fill me-1"></i> Pembatalan Validasi
                        </button>
                    @endif
                </div>
            @elseif ($hasSavedNilai)
                <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-hourglass-split fs-5"></i>
                    <div class="small">
                        <strong>Status Nilai: Nilai Sementara (Belum Divalidasi).</strong>
                        Nilai yang tersimpan saat ini masih bersifat sementara dan <strong>belum terkirim ke Wali
                            Kelas</strong>.
                        Klik tombol <strong>Validasi Nilai</strong> apabila seluruh nilai sudah benar.
                    </div>
                </div>
            @endif
            {{-- tim pengajar --}}
            @if (isset($timPengajar) && $timPengajar->count() > 1)
                @php
                    $jumlahTimValid = $timPengajar->where('is_validated', true)->count();
                    $totalTim = $timPengajar->count();
                @endphp
                <div class="card card-modern border-0 shadow-sm border-start border-primary border-4 mb-4">
                    <div class="card-body p-3">
                        <div
                            class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                            <div class="fw-bold small text-primary">
                                <i class="bi bi-people-fill me-1"></i>
                                Tim Pengajar Mata Pelajaran ({{ $jumlahTimValid }} dari {{ $totalTim }} Guru Sudah
                                Validasi)
                            </div>
                            @if ($jumlahTimValid === $totalTim)
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle-fill me-1"></i>Seluruh Nilai Guru Sudah Digabung & Terkirim
                                    ke Wali Kelas
                                </span>
                            @else
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-hourglass-split me-1"></i>Menunggu Validasi Seluruh Tim Pengajar
                                </span>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($timPengajar as $tpGuru)
                                <span
                                    class="badge {{ $tpGuru->is_validated ? 'bg-success-subtle text-success border-success' : 'bg-light text-dark border-secondary' }} border border-opacity-25 px-2 py-1">
                                    <i
                                        class="bi {{ $tpGuru->is_validated ? 'bi-check-circle-fill text-success' : 'bi-clock text-warning' }} me-1"></i>
                                    {{ $tpGuru->guru_nama }}
                                    ({{ $tpGuru->is_validated ? 'Sudah Validasi' : 'Belum Validasi' }})
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
            <!-- ========================================================================= -->
            <!-- HEADER INFORMASI: IDENTITAS, RASIO PERSENTASE & INTERVAL KKTP             -->
            <!-- ========================================================================= -->
            <div class="row g-3 mb-4">
                <!-- Panel Kiri: Identitas Pembelajaran -->
                <div class="col-12 col-lg-4">
                    <div class="card card-modern border-0 shadow-sm h-100 border-top border-primary border-4">
                        <div class="card-body p-3">
                            <table class="table table-sm table-borderless mb-0 small">
                                <tr>
                                    <td class="text-muted fw-semibold" style="width: 135px;">Guru Pengajar</td>
                                    <td class="fw-bold text-dark">: {{ $pembelajaran->guru->nama_lengkap ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Mata Pelajaran</td>
                                    <td class="fw-bold text-primary">:
                                        {{ $pembelajaran->mataPelajaran->nama_mapel ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Kelas</td>
                                    <td class="fw-bold text-dark">: {{ $pembelajaran->kelas->nama_kelas ?? '-' }} (Tingkat
                                        {{ $pembelajaran->kelas->angkatan ?? '-' }})</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Semester / TA</td>
                                    <td class="fw-semibold text-dark">: {{ $pengaturanAktif->semester }} &bull;
                                        {{ $pengaturanAktif->tahun_ajaran }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Status Nilai</td>
                                    <td>:
                                        @if ($isValidated)
                                            <span class="badge bg-success">
                                                <i class="bi bi-lock-fill me-1"></i>Tervalidasi (Nilai Akhir)
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-pencil me-1"></i>Nilai Sementara
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Panel Tengah: Rasio Persentase -->
                <div class="col-12 col-md-5 col-lg-3">
                    <div class="card card-modern border-0 shadow-sm h-100 border-top border-success border-4">
                        <div
                            class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold small text-success">RASIO PERSENTASE</span>
                            @if (!$isLocked)
                                <a href="{{ route('konfigurasi-nilai.index', ['guru_id' => $pembelajaran->guru_id, 'mata_pelajaran_id' => $pembelajaran->mata_pelajaran_id]) }}"
                                    class="text-decoration-none small text-muted" title="Atur Interval KKTP">
                                    <i class="bi bi-sliders"></i> KKTP
                                </a>
                            @endif
                        </div>
                        <form action="{{ route('nilai-siswa.update-bobot', $konfigurasi->id) }}" method="POST"
                            class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaran->id }}">

                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <label for="inputBobotSumatif" class="small fw-semibold text-dark mb-0">Rata-rata
                                    Sumatif</label>
                                <div class="input-group input-group-sm" style="width: 95px;">
                                    <input type="number" name="bobot_sumatif" id="inputBobotSumatif"
                                        class="form-control text-center fw-bold" min="0" max="100"
                                        value="{{ $konfigurasi->bobot_sumatif }}"
                                        {{ $isLocked ? 'disabled' : 'required' }}>
                                    <span class="input-group-text bg-light fw-bold">%</span>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <label for="inputBobotSas" class="small fw-semibold text-dark mb-0">SAS
                                    (Teori/Project)</label>
                                <div class="input-group input-group-sm" style="width: 95px;">
                                    <input type="number" name="bobot_sas" id="inputBobotSas"
                                        class="form-control text-center fw-bold" min="0" max="100"
                                        value="{{ $konfigurasi->bobot_sas }}" {{ $isLocked ? 'disabled' : 'required' }}>
                                    <span class="input-group-text bg-light fw-bold">%</span>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-1">
                                <span id="infoTotalRasio" class="small fw-bold text-success">Total: 100%</span>
                                @if (!$isLocked)
                                    <button type="submit" id="btnSimpanRasio"
                                        class="btn btn-success btn-sm px-3 fw-semibold">
                                        <i class="bi bi-check-lg me-1"></i>Simpan
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Panel Kanan: Interval Nilai KKTP -->
                <div class="col-12 col-md-7 col-lg-5">
                    <div class="card card-modern border-0 shadow-sm h-100 border-top border-warning border-4">
                        <div class="card-header bg-white border-bottom py-2 px-3">
                            <span class="fw-bold small text-warning-emphasis">INTERVAL NILAI KKTP</span>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0" style="font-size: 0.78rem;">
                                <tbody>
                                    @foreach ($konfigurasi->intervals as $int)
                                        <tr>
                                            <td class="text-center fw-bold bg-warning bg-opacity-25" style="width: 38px;">
                                                {{ $int->predikat }}</td>
                                            <td class="text-center fw-semibold font-monospace text-nowrap"
                                                style="width: 85px;">{{ $int->nilai_min }} - {{ $int->nilai_max }}</td>
                                            <td class="text-dark">{{ $int->deskripsi }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Peringatan jika TP atau Siswa masih kosong -->
            @if ($daftarTp->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    Belum ada <strong>Tujuan Pembelajaran (TP)</strong> untuk mata pelajaran ini di Tingkat
                    {{ $pembelajaran->kelas->angkatan }}.
                    Silakan isi terlebih dahulu di menu
                    <a href="{{ route('tujuan-pembelajaran.index', ['pilihan' => $pembelajaran->guru_id . '_' . $pembelajaran->mata_pelajaran_id . '_' . $pembelajaran->kelas->angkatan]) }}"
                        class="fw-bold">
                        Tujuan Pembelajaran
                    </a>.
                </div>
            @elseif($daftarSiswa->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada siswa yang terdaftar di kelas <strong>{{ $pembelajaran->kelas->nama_kelas }}</strong> pada
                    Tahun Pelajaran aktif.
                    Silakan atur di menu <a href="{{ url('/anggota-kelas') }}" class="fw-bold">Anggota Kelas</a>.
                </div>
            @else
                <!-- ========================================================================= -->
                <!-- FORM TABEL INPUT NILAI SISWA                                              -->
                <!-- ========================================================================= -->
                <form action="{{ route('nilai-siswa.store') }}" method="POST" id="formNilaiSiswa">
                    @csrf
                    <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaran->id }}">

                    <div class="card card-modern border-0 shadow-sm mb-5">
                        <div
                            class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-table text-primary me-2"></i>Daftar Nilai Siswa
                                ({{ $daftarSiswa->count() }} Murid &bull; {{ $daftarTp->count() }} TP)
                                @if (!empty($pembelajaran->mataPelajaran->agama))
                                    <span class="badge bg-info text-dark ms-2">
                                        <i class="bi bi-funnel-fill me-1"></i>Khusus Agama
                                        {{ $pembelajaran->mataPelajaran->agama }}
                                    </span>
                                @endif
                            </h6>

                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('nilai-siswa.export', ['pembelajaran_id' => $pembelajaran->id]) }}"
                                    class="btn btn-outline-success btn-sm fw-semibold">
                                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
                                </a>

                                @if (!$isLocked)
                                    <button type="button" class="btn btn-outline-primary btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalImportNilai">
                                        <i class="bi bi-upload me-1"></i> Import Nilai & TP
                                    </button>
                                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold shadow-sm">
                                        <i class="bi bi-floppy-fill me-1"></i> Simpan Sementara
                                    </button>
                                    <button type="button"
                                        class="btn btn-success btn-sm px-3 fw-semibold shadow-sm btn-validasi-nilai">
                                        <i class="bi bi-patch-check-fill me-1"></i> Validasi Nilai
                                    </button>
                                @elseif (!$isGuru)
                                    <button type="button"
                                        class="btn btn-danger btn-sm px-3 fw-semibold shadow-sm btn-batal-validasi">
                                        <i class="bi bi-x-circle-fill me-1"></i> Pembatalan Validasi
                                    </button>
                                @else
                                    <span class="badge bg-secondary py-2 px-3">
                                        <i class="bi bi-lock-fill me-1"></i>Terkunci (Sudah Divalidasi)
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-nilai mb-0">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th rowspan="2" class="sticky-col px-3 text-start"
                                                style="min-width: 210px;">Murid</th>
                                            @foreach ($daftarTp as $tp)
                                                <th class="bg-primary bg-opacity-10 text-primary">{{ $tp->kode_tp }}</th>
                                            @endforeach
                                            <th class="bg-info bg-opacity-10">Nilai Rata</th>
                                            <th class="bg-warning bg-opacity-10">Nilai Akhir Sumatif</th>
                                            <th rowspan="2" class="bg-success bg-opacity-10 text-success px-3">Nilai
                                                Akhir</th>
                                            <th rowspan="2" class="px-3">Deskripsi Rapor Nilai Tertinggi</th>
                                            <th rowspan="2" class="px-3">Deskripsi Rapor Nilai Terendah</th>
                                        </tr>
                                        <tr>
                                            @foreach ($daftarTp as $tp)
                                                <th class="fw-normal text-muted"
                                                    style="min-width: 115px; max-width: 150px; white-space: normal; font-size: 0.74rem;"
                                                    title="{{ $tp->deskripsi_tp }}">
                                                    {{ $tp->lingkup_materi ?: Str::limit($tp->deskripsi_tp, 35) }}
                                                </th>
                                            @endforeach
                                            <th class="bg-info bg-opacity-10 fw-normal text-muted">Sumatif</th>
                                            <th class="bg-warning bg-opacity-10 fw-normal text-muted">Teori/Project</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarSiswa as $idx => $anggota)
                                            @php
                                                $siswa = $anggota->siswa;
                                                $existing = $nilaiExisting->get($siswa->id);
                                                $tpValues = $existing
                                                    ? $existing->detailTps->pluck('nilai', 'tujuan_pembelajaran_id')
                                                    : collect();
                                            @endphp
                                            <tr class="baris-siswa" data-siswa-id="{{ $siswa->id }}">
                                                <td class="sticky-col px-3">
                                                    <div class="fw-bold text-dark">{{ $idx + 1 }}.
                                                        {{ $siswa->nama_lengkap }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">NIS:
                                                        {{ $siswa->nis ?? '-' }}</div>
                                                </td>

                                                <!-- Input Nilai per TP -->
                                                @foreach ($daftarTp as $tp)
                                                    @php
                                                        $valTp = $tpValues->get($tp->id);
                                                        $valTpDisplay = $valTp !== null ? (float) $valTp : '';
                                                    @endphp
                                                    <td class="text-center">
                                                        <input type="number" step="0.01" min="0"
                                                            max="100"
                                                            name="nilai[{{ $siswa->id }}][tp][{{ $tp->id }}]"
                                                            class="form-control form-control-sm mx-auto input-nilai input-tp"
                                                            data-tp-id="{{ $tp->id }}" value="{{ $valTpDisplay }}"
                                                            placeholder="0-100"
                                                            {{ $isLocked ? 'disabled readonly' : '' }}>
                                                    </td>
                                                @endforeach

                                                <!-- Nilai Rata Sumatif (Otomatis) -->
                                                <td class="text-center fw-bold bg-info bg-opacity-10 cell-rata-sumatif">
                                                    {{ $existing && $existing->rata_sumatif !== null ? (float) $existing->rata_sumatif : '-' }}
                                                </td>

                                                <!-- Input Nilai SAS (Teori/Project) -->
                                                <td class="text-center bg-warning bg-opacity-10">
                                                    <input type="number" step="0.01" min="0" max="100"
                                                        name="nilai[{{ $siswa->id }}][sas]"
                                                        class="form-control form-control-sm mx-auto input-nilai input-sas"
                                                        value="{{ $existing && $existing->nilai_sas !== null ? (float) $existing->nilai_sas : '' }}"
                                                        placeholder="0-100" {{ $isLocked ? 'disabled readonly' : '' }}>
                                                </td>

                                                <!-- Nilai Akhir / Rapor (Otomatis) -->
                                                <td
                                                    class="text-center fw-bold fs-6 bg-success bg-opacity-10 text-success cell-nilai-akhir">
                                                    @if ($existing && $existing->nilai_akhir !== null)
                                                        {{ (float) $existing->nilai_akhir }}
                                                        @if ($existing->predikat)
                                                            <span class="badge bg-success ms-1"
                                                                style="font-size: 0.7rem;">{{ $existing->predikat }}</span>
                                                        @endif
                                                    @else
                                                        -
                                                    @endif
                                                </td>

                                                <!-- Deskripsi Nilai Tertinggi (Otomatis) -->
                                                <td class="deskripsi-cell text-dark cell-desc-max">
                                                    {{ $existing->deskripsi_tertinggi ?? '-' }}
                                                </td>

                                                <!-- Deskripsi Nilai Terendah (Otomatis) -->
                                                <td class="deskripsi-cell text-muted cell-desc-min">
                                                    {{ $existing->deskripsi_terendah ?? '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Bottom Bar Simpan & Validasi -->
                    <div class="card border-0 shadow-lg rounded-3 sticky-bottom mb-3"
                        style="background-color: #0f172a; bottom: 15px; z-index: 1020;">
                        <div
                            class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                            <div class="text-white small fw-semibold" id="statusNilaiText">
                                @if ($isLocked && !$isGuru)
                                    <i class="bi bi-lock-fill text-warning me-1"></i> Nilai sudah divalidasi & dikunci.
                                    Klik Pembatalan Validasi untuk membuka kembali.
                                @elseif ($isLocked)
                                    <i class="bi bi-lock-fill text-success me-1"></i> Nilai sudah divalidasi dan dikunci
                                    (Nilai Akhir)
                                @else
                                    <i class="bi bi-info-circle text-info me-1"></i> Status: Nilai Sementara (Belum
                                    Divalidasi)
                                @endif
                            </div>

                            @if (!$isLocked)
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                        <i class="bi bi-floppy-fill me-1"></i> Simpan Nilai Sementara
                                    </button>
                                    <button type="button"
                                        class="btn btn-success px-4 fw-bold shadow-sm btn-validasi-nilai">
                                        <i class="bi bi-patch-check-fill me-1"></i> Validasi Nilai
                                    </button>
                                </div>
                            @elseif (!$isGuru)
                                <button type="button" class="btn btn-danger px-4 fw-bold shadow-sm btn-batal-validasi">
                                    <i class="bi bi-x-circle-fill me-1"></i> Pembatalan Validasi
                                </button>
                            @endif
                        </div>
                    </div>
                </form>

                @if ($isValidated && !$isGuru)
                    <form id="formBatalValidasi" action="{{ route('nilai-siswa.batal-validasi') }}" method="POST"
                        class="d-none">
                        @csrf
                        <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaran->id }}">
                    </form>
                @endif
            @endif
        @endif
    @endif

    @if (isset($pembelajaran) && !$isLocked)
        {{-- Modal Import Nilai & Tujuan Pembelajaran --}}
        <div class="modal fade" id="modalImportNilai" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('nilai-siswa.import') }}" method="POST" enctype="multipart/form-data"
                    class="modal-content border-0 shadow">
                    @csrf
                    <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaran->id }}">
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-file-earmark-arrow-up me-2"></i>Import Nilai & Tujuan Pembelajaran
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small py-2 mb-3">
                            Gunakan file hasil <strong>Export Excel</strong>. Jangan mengubah nama sheet
                            <code>Lingkup_Materi_TP</code> dan <code>Input_Nilai</code>.
                        </div>
                        <label class="form-label small fw-bold">Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Proses Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @if ($pengaturanAktif)
        @php
            $dataFilterNilai = $daftarPembelajaran
                ->map(function ($pb) {
                    return [
                        'id' => $pb->id,
                        'kelas_id' => $pb->kelas_id,
                        'angkatan' => $pb->kelas->angkatan ?? '',
                        'nama_kelas' => $pb->kelas->nama_kelas ?? '-',
                        'mapel_id' => $pb->mata_pelajaran_id,
                        'kode_mapel' => $pb->mataPelajaran->kode_mapel ?? '-',
                        'nama_mapel' => $pb->mataPelajaran->nama_mapel ?? '-',
                        'guru_id' => $pb->guru_id,
                        'nama_guru' => $pb->guru->nama_lengkap ?? '-',
                    ];
                })
                ->values();
        @endphp
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
        <script>
            const DATA_PEMBELAJARAN = @json($dataFilterNilai);
            const ACTIVE_PB_ID = {{ $pembelajaran->id ?? 'null' }};

            const elKelas = document.getElementById('filterKelas');
            const elMapel = document.getElementById('filterMapel');
            const elGuru = document.getElementById('filterGuru');
            const elHiddenId = document.getElementById('hiddenPembelajaranId');
            const btnBuka = document.getElementById('btnBukaNilai');

            if (elKelas) {
                const tsConfig = (placeholder) => ({
                    create: false,
                    allowEmptyOption: false,
                    placeholder: placeholder,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    },
                    render: {
                        no_results: function(data, escape) {
                            return '<div class="no-results p-2 text-muted small">Data "' + escape(data.input) +
                                '" tidak ditemukan.</div>';
                        }
                    }
                });

                const tsKelas = new TomSelect('#filterKelas', tsConfig('Cari & pilih kelas...'));
                const tsMapel = new TomSelect('#filterMapel', tsConfig('Cari & pilih mata pelajaran...'));
                const tsGuru = new TomSelect('#filterGuru', tsConfig('Cari & pilih guru pengampu...'));

                tsMapel.disable();
                tsGuru.disable();

                const kelasMap = new Map();
                DATA_PEMBELAJARAN.forEach(item => {
                    if (!kelasMap.has(item.kelas_id)) {
                        kelasMap.set(item.kelas_id, {
                            value: String(item.kelas_id),
                            text: `${item.nama_kelas}`
                        });
                    }
                });
                tsKelas.clearOptions();
                kelasMap.forEach(k => tsKelas.addOption(k));
                tsKelas.refreshOptions(false);

                function populateMapel(kelasId, selectedMapelId = null) {
                    tsMapel.clear(true);
                    tsMapel.clearOptions();
                    tsGuru.clear(true);
                    tsGuru.clearOptions();
                    tsGuru.disable();
                    elHiddenId.value = '';
                    btnBuka.disabled = true;

                    if (!kelasId) {
                        tsMapel.disable();
                        return;
                    }

                    const mapelMap = new Map();
                    DATA_PEMBELAJARAN
                        .filter(item => String(item.kelas_id) === String(kelasId))
                        .forEach(item => {
                            if (!mapelMap.has(item.mapel_id)) {
                                mapelMap.set(item.mapel_id, {
                                    value: String(item.mapel_id),
                                    text: `${item.nama_mapel}`
                                });
                            }
                        });

                    mapelMap.forEach(m => tsMapel.addOption(m));
                    tsMapel.enable();

                    if (selectedMapelId) {
                        tsMapel.setValue(String(selectedMapelId), true);
                    }
                }

                function populateGuru(kelasId, mapelId, selectedPbId = null) {
                    tsGuru.clear(true);
                    tsGuru.clearOptions();
                    elHiddenId.value = '';
                    btnBuka.disabled = true;

                    if (!kelasId || !mapelId) {
                        tsGuru.disable();
                        return;
                    }

                    const guruList = DATA_PEMBELAJARAN.filter(
                        item => String(item.kelas_id) === String(kelasId) && String(item.mapel_id) === String(mapelId)
                    );

                    guruList.forEach(g => {
                        tsGuru.addOption({
                            value: String(g.id),
                            text: g.nama_guru
                        });
                    });

                    tsGuru.enable();

                    if (guruList.length === 1 && !selectedPbId) {
                        tsGuru.setValue(String(guruList[0].id), true);
                        elHiddenId.value = guruList[0].id;
                        btnBuka.disabled = false;
                    } else if (selectedPbId) {
                        tsGuru.setValue(String(selectedPbId), true);
                        elHiddenId.value = selectedPbId;
                        btnBuka.disabled = false;
                    }
                }

                tsKelas.on('change', function(val) {
                    populateMapel(val);
                });

                tsMapel.on('change', function(val) {
                    populateGuru(tsKelas.getValue(), val);
                });

                tsGuru.on('change', function(val) {
                    elHiddenId.value = val;
                    btnBuka.disabled = !val;
                });

                if (ACTIVE_PB_ID) {
                    const activeItem = DATA_PEMBELAJARAN.find(item => item.id === ACTIVE_PB_ID);
                    if (activeItem) {
                        tsKelas.setValue(String(activeItem.kelas_id), true);
                        populateMapel(activeItem.kelas_id, activeItem.mapel_id);
                        populateGuru(activeItem.kelas_id, activeItem.mapel_id, activeItem.id);
                    }
                }
            }
        </script>
    @endif

    @if ($pembelajaran && $konfigurasi && $daftarTp->isNotEmpty())
        <script>
            let BOBOT_SUMATIF = {{ (int) $konfigurasi->bobot_sumatif }};
            let BOBOT_SAS = {{ (int) $konfigurasi->bobot_sas }};
            const INTERVALS = @json($konfigurasi->intervals);
            const TP_MAP = @json($daftarTp->pluck('deskripsi_tp', 'id'));
            const statusText = document.getElementById('statusNilaiText');

            const elBobotSumatif = document.getElementById('inputBobotSumatif');
            const elBobotSas = document.getElementById('inputBobotSas');
            const infoTotalRasio = document.getElementById('infoTotalRasio');
            const btnSimpanRasio = document.getElementById('btnSimpanRasio');

            function updateRasioLive() {
                const vSumatif = parseInt(elBobotSumatif.value) || 0;
                const vSas = parseInt(elBobotSas.value) || 0;
                const total = vSumatif + vSas;

                if (total === 100) {
                    infoTotalRasio.className = 'small fw-bold text-success';
                    infoTotalRasio.innerText = 'Total: 100%';
                    if (btnSimpanRasio) btnSimpanRasio.disabled = false;

                    BOBOT_SUMATIF = vSumatif;
                    BOBOT_SAS = vSas;

                    document.querySelectorAll('.baris-siswa').forEach(row => hitungBaris(row));
                } else {
                    infoTotalRasio.className = 'small fw-bold text-danger';
                    infoTotalRasio.innerText = `Total: ${total}% (Harus 100%)`;
                    if (btnSimpanRasio) btnSimpanRasio.disabled = true;
                }
            }

            if (elBobotSumatif && elBobotSas) {
                elBobotSumatif.addEventListener('input', updateRasioLive);
                elBobotSas.addEventListener('input', updateRasioLive);
            }

            function cariInterval(nilai) {
                const bulat = Math.round(nilai);
                return INTERVALS.find(i => bulat >= i.nilai_min && bulat <= i.nilai_max) || null;
            }

            function formatAngka(num) {
                return Number.isInteger(num) ? num : parseFloat(num.toFixed(2));
            }

            function hitungBaris(row) {
                const tpInputs = row.querySelectorAll('.input-tp');
                const sasInput = row.querySelector('.input-sas');

                let tpScores = [];
                tpInputs.forEach(input => {
                    if (input.value !== '') {
                        let val = parseFloat(input.value);
                        if (!isNaN(val)) {
                            val = Math.max(0, Math.min(100, val));
                            tpScores.push({
                                tpId: input.dataset.tpId,
                                nilai: val
                            });
                        }
                    }
                });

                const sasVal = sasInput.value !== '' && !isNaN(parseFloat(sasInput.value)) ?
                    Math.max(0, Math.min(100, parseFloat(sasInput.value))) :
                    null;

                const cellRata = row.querySelector('.cell-rata-sumatif');
                let rataSumatif = null;
                if (tpScores.length > 0) {
                    const total = tpScores.reduce((acc, item) => acc + item.nilai, 0);
                    rataSumatif = total / tpScores.length;
                    cellRata.innerText = formatAngka(rataSumatif);
                } else {
                    cellRata.innerText = '-';
                }

                const cellAkhir = row.querySelector('.cell-nilai-akhir');
                if (rataSumatif !== null || sasVal !== null) {
                    const akhir = ((rataSumatif ?? 0) * (BOBOT_SUMATIF / 100)) + ((sasVal ?? 0) * (BOBOT_SAS / 100));
                    const intAkhir = cariInterval(akhir);
                    const badgePred = intAkhir ?
                        `<span class="badge bg-success ms-1" style="font-size: 0.7rem;">${intAkhir.predikat}</span>` : '';
                    cellAkhir.innerHTML = `${formatAngka(akhir)}${badgePred}`;
                } else {
                    cellAkhir.innerText = '-';
                }

                const cellDescMax = row.querySelector('.cell-desc-max');
                const cellDescMin = row.querySelector('.cell-desc-min');

                if (tpScores.length > 0) {
                    const maxVal = Math.max(...tpScores.map(t => t.nilai));
                    const minVal = Math.min(...tpScores.map(t => t.nilai));

                    const teksMax = tpScores
                        .filter(t => t.nilai === maxVal)
                        .map(t => TP_MAP[t.tpId])
                        .filter(Boolean)
                        .join(', ');

                    const teksMin = tpScores
                        .filter(t => t.nilai === minVal)
                        .map(t => TP_MAP[t.tpId])
                        .filter(Boolean)
                        .join(', ');

                    const intMax = cariInterval(maxVal);
                    const intMin = cariInterval(minVal);

                    cellDescMax.innerText = teksMax ? `${intMax ? intMax.deskripsi + ' ' : ''}${teksMax}` : '-';
                    cellDescMin.innerText = teksMin ? `${intMin ? intMin.deskripsi + ' ' : ''}${teksMin}` : '-';
                } else {
                    cellDescMax.innerText = '-';
                    cellDescMin.innerText = '-';
                }
            }

            document.querySelectorAll('.baris-siswa').forEach(row => {
                row.addEventListener('input', function(e) {
                    if (e.target.classList.contains('input-nilai')) {
                        hitungBaris(row);
                        if (statusText) {
                            statusText.innerHTML =
                                `<i class="bi bi-exclamation-circle text-warning me-1"></i> Ada perubahan nilai sementara yang belum disimpan`;
                        }
                    }
                });
            });

            // Konfirmasi sebelum Validasi Nilai Akhir
            const formNilai = document.getElementById('formNilaiSiswa');
            document.querySelectorAll('.btn-validasi-nilai').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!formNilai) return;

                    const kirimValidasi = () => {
                        formNilai.action = "{{ route('nilai-siswa.validasi') }}";
                        formNilai.submit();
                    };

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Yakin Ingin Memvalidasi Nilai?',
                            html: `
                                <div class="text-start small">
                                    <p class="mb-2">Apakah Anda sudah yakin seluruh nilai siswa pada mata pelajaran ini benar?</p>
                                    <div class="alert alert-warning py-2 px-3 mb-0">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                        <strong>Perhatian:</strong> Setelah divalidasi, nilai akan langsung terkirim ke <strong>Wali Kelas</strong> sebagai <strong>Nilai Akhir</strong> dan <strong>tidak dapat diubah kembali oleh Guru</strong>.
                                    </div>
                                </div>
                            `,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#198754',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: '<i class="bi bi-patch-check-fill me-1"></i> Ya, Validasi Sekarang',
                            cancelButtonText: 'Periksa Kembali'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                kirimValidasi();
                            }
                        });
                    } else if (confirm(
                            'Apakah Anda sudah yakin nilai ini benar? Setelah divalidasi, nilai akan terkirim ke Wali Kelas sebagai Nilai Akhir dan tidak dapat diubah kembali oleh Guru.'
                        )) {
                        kirimValidasi();
                    }
                });
            });

            // Konfirmasi Pembatalan Validasi (Khusus Admin)
            const formBatalValidasi = document.getElementById('formBatalValidasi');
            document.querySelectorAll('.btn-batal-validasi').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!formBatalValidasi) return;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Batalkan Validasi Nilai?',
                            html: `
                                <div class="text-start small">
                                    Status nilai pada mata pelajaran ini akan dikembalikan menjadi <strong>Nilai Sementara</strong> sehingga dapat diubah kembali oleh Guru pengajar maupun Admin.
                                </div>
                            `,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: '<i class="bi bi-x-circle-fill me-1"></i> Ya, Batalkan Validasi',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                formBatalValidasi.submit();
                            }
                        });
                    } else if (confirm(
                            'Batalkan validasi nilai ini agar statusnya kembali menjadi Nilai Sementara?')) {
                        formBatalValidasi.submit();
                    }
                });
            });
        </script>
    @endif
@endpush
