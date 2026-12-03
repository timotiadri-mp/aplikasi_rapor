@extends('layouts.app')

@section('title', 'Nilai Kokurikuler')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .modal .ts-dropdown {
            z-index: 1065 !important;
        }

        .swal2-container {
            z-index: 2060 !important;
        }

        .ts-wrapper.form-select-sm .ts-control {
            min-height: 31px;
            padding: 0.25rem 0.5rem;
            font-size: 0.85rem;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-award-fill text-primary me-2"></i>Nilai Kokurikuler
            </h4>
            <p class="text-muted small mb-0">
                Kelola nama kegiatan/tema kokurikuler dan deskripsi capaian peserta didik per kelas.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>

        @if ($pengaturanAktif && !Auth::user()->isGuru())
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal"
                data-bs-target="#modalKelolaKegiatan">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah / Kelola Tema Kegiatan
            </button>
        @endif
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Pemilih Kegiatan/Tema & Kelas -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('kokurikuler.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label for="kokurikuler_id" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">1</span> Pilih Nama Kegiatan / Tema
                        </label>
                        <select name="kokurikuler_id" id="kokurikuler_id" class="form-select border-primary" required>
                            <option value="">-- Pilih Kegiatan / Tema Kokurikuler --</option>
                            @foreach ($daftarKegiatan as $keg)
                                @php
                                    $namaGurus = $keg->gurus->pluck('nama_lengkap')->implode(', ');
                                @endphp
                                <option value="{{ $keg->id }}" data-tingkat="{{ $keg->tingkat ?? '' }}"
                                    data-guru="{{ $namaGurus ?: '-' }}"
                                    {{ ($selectedKegiatan->id ?? request('kokurikuler_id')) == $keg->id ? 'selected' : '' }}>
                                    {{ $keg->nama_kegiatan }}
                                    @if ($keg->tingkat)
                                        &mdash; Tingkat {{ $keg->tingkat }}
                                    @endif
                                    {{-- @if ($namaGurus)
                                        ({{ $namaGurus }})
                                    @endif --}}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="kelas_id" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">2</span> Pilih Kelas
                        </label>
                        <select name="kelas_id" id="kelas_id" class="form-select border-primary" required>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($daftarKelas as $kls)
                                <option value="{{ $kls->kelas_id }}"
                                    {{ ($selectedKelas->kelas_id ?? request('kelas_id')) == $kls->kelas_id ? 'selected' : '' }}>
                                    [{{ $kls->angkatan }}] {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-table me-1"></i> Tampilkan Siswa
                        </button>
                    </div>
                </form>

                <!-- Info Dinamis Tingkat & Guru Pengampu Kegiatan Terpilih -->
                <div id="infoKegiatanTerpilih" class="mt-2 pt-2 border-top small text-muted d-none">
                    <span class="me-3">
                        <i class="bi bi-layers-fill text-primary me-1"></i>Tingkat Sasaran:
                        <strong class="text-dark" id="textTingkatKegiatan">-</strong>
                    </span>
                    <span>
                        <i class="bi bi-people-fill text-success me-1"></i>Guru Pengampu:
                        <strong class="text-dark" id="textGuruKegiatan">-</strong>
                    </span>
                </div>
            </div>
        </div>

        @if (!$selectedKegiatan || !$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-award fs-1 d-block mb-2 opacity-50"></i>
                    @if ($daftarKegiatan->isEmpty())
                        Belum ada <strong>Nama Kegiatan / Tema Kokurikuler</strong> pada Tahun Pelajaran aktif.<br>
                        @if (!Auth::user()->isGuru())
                            Klik tombol <strong>Tambah / Kelola Tema Kegiatan</strong> di pojok kanan atas untuk
                            menambahkan.
                        @endif
                    @else
                        Silakan pilih <strong>Nama Kegiatan / Tema</strong> dan <strong>Kelas</strong> sesuai tingkatnya di
                        atas untuk mengisi deskripsi kokurikuler siswa.
                    @endif
                </div>
            </div>
        @else
            <!-- Header Informasi Rekap Kokurikuler -->
            <div class="card card-modern border-0 shadow-sm border-top border-success border-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-2 small">
                        <div class="col-12 col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted fw-semibold" style="width: 155px;">Label / Kode</td>
                                    <td class="fw-bold text-dark">: {{ $selectedKegiatan->kode_kegiatan }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Nama Kegiatan / Tema</td>
                                    <td class="fw-bold text-primary">: {{ $selectedKegiatan->nama_kegiatan }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold align-top">Guru Pengampu</td>
                                    <td class="fw-bold text-dark">
                                        : {{ $selectedKegiatan->gurus->pluck('nama_lengkap')->implode(', ') ?: '-' }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted fw-semibold" style="width: 135px;">Kelas</td>
                                    <td class="fw-bold text-dark">: {{ $selectedKelas->nama_kelas }} (Tingkat
                                        {{ $selectedKelas->angkatan }})</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold">Semester / TA</td>
                                    <td class="fw-semibold text-dark">: {{ $pengaturanAktif->semester }} &bull;
                                        {{ $pengaturanAktif->tahun_ajaran }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if ($daftarSiswa->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada siswa yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada Tahun
                    Pelajaran aktif.
                </div>
            @else
                <!-- FORM INPUT DESKRIPSI KOKURIKULER SISWA -->
                <form action="{{ route('kokurikuler.nilai.store') }}" method="POST" id="formKokurikuler">
                    @csrf
                    <input type="hidden" name="kokurikuler_id" value="{{ $selectedKegiatan->id }}">
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                    <div class="card card-modern border-0 shadow-sm mb-5">
                        <div
                            class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-people-fill text-primary me-2"></i>Daftar Peserta Didik
                                ({{ $daftarSiswa->count() }} Siswa)
                            </h6>

                            <!-- Toolbar Export / Import / Tempel Excel -->
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-light border btn-sm px-3 fw-semibold text-dark"
                                    data-bs-toggle="modal" data-bs-target="#modalTempelExcel">
                                    <i class="bi bi-clipboard-data me-1"></i> Tempel dari Excel
                                </button>
                                <a href="{{ route('kokurikuler.template', ['kokurikuler_id' => $selectedKegiatan->id, 'kelas_id' => $selectedKelas->kelas_id]) }}"
                                    class="btn btn-light border btn-sm px-3 fw-semibold text-dark">
                                    <i class="bi bi-download me-1"></i> Export / Template Excel
                                </a>
                                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold shadow-sm"
                                    data-bs-toggle="modal" data-bs-target="#modalUploadExcel">
                                    <i class="bi bi-upload me-1"></i> Unggah Excel
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light text-secondary text-uppercase">
                                        <tr>
                                            <th class="text-center py-3" style="width: 60px;">No.</th>
                                            <th class="py-3" style="width: 260px;">Nama Peserta Didik</th>
                                            <th class="py-3 pe-4 bg-success bg-opacity-10 text-success-emphasis">Deskripsi
                                                Capaian Kokurikuler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarSiswa as $idx => $anggota)
                                            @php
                                                $siswa = $anggota->siswa;
                                                $desc = $nilaiExisting->get($siswa->id, '');
                                            @endphp
                                            <tr>
                                                <td class="text-center fw-semibold text-muted">{{ $idx + 1 }}</td>
                                                <td>
                                                    <div class="fw-bold text-dark">{{ $siswa->nama_lengkap }}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">NIS:
                                                        {{ $siswa->nis ?? '-' }}</div>
                                                </td>
                                                <td class="pe-4">
                                                    <textarea name="deskripsi[{{ $siswa->id }}]" class="form-control form-control-sm input-deskripsi-kokurikuler"
                                                        rows="2" placeholder="Tuliskan deskripsi capaian kokurikuler peserta didik...">{{ $desc }}</textarea>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Bottom Bar Simpan -->
                    <div class="card border-0 shadow-lg rounded-3 sticky-bottom mb-3"
                        style="background-color: #0f172a; bottom: 15px; z-index: 1020;">
                        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="text-white small fw-semibold" id="statusSimpanKokurikuler">
                                <i class="bi bi-check-circle text-success me-1"></i> Siap menyimpan deskripsi kokurikuler
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="bi bi-floppy-fill me-1"></i> Simpan Deskripsi
                            </button>
                        </div>
                    </div>
                </form>

                <!-- MODAL TEMPEL DARI EXCEL -->
                <div class="modal fade" id="modalTempelExcel" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg rounded-4">
                            <div class="modal-header bg-primary text-white py-3 px-4">
                                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-clipboard-data me-2"></i>Tempel
                                    Deskripsi dari Excel</h6>
                                <button type="button" class="btn-close btn-close-white"
                                    data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <p class="small text-muted mb-2">
                                    Salin (Copy) kolom <strong>Deskripsi</strong> dari Excel sesuai urutan siswa di tabel (1
                                    baris = 1 siswa), lalu tempel (Paste) di bawah ini:
                                </p>
                                <textarea id="inputPasteKokurikuler" class="form-control font-monospace small" rows="8"
                                    placeholder="Menunjukkan penguasaan yang sangat baik dalam...&#10;Menunjukkan penguasaan yang baik dalam..."></textarea>
                            </div>
                            <div class="modal-footer bg-light py-3 px-4">
                                <button type="button" class="btn btn-light border px-4"
                                    data-bs-dismiss="modal">Batal</button>
                                <button type="button" id="btnProsesPasteKokurikuler"
                                    class="btn btn-primary px-4 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i> Masukkan ke Tabel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODAL UNGGAH EXCEL -->
                <div class="modal fade" id="modalUploadExcel" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('kokurikuler.import') }}" method="POST" enctype="multipart/form-data"
                            class="modal-content border-0 shadow-lg rounded-4">
                            @csrf
                            <input type="hidden" name="kokurikuler_id" value="{{ $selectedKegiatan->id }}">
                            <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                            <div class="modal-header bg-success text-white py-3 px-4">
                                <h6 class="modal-title fw-bold mb-0"><i
                                        class="bi bi-file-earmark-excel-fill me-2"></i>Unggah Excel Kokurikuler</h6>
                                <button type="button" class="btn-close btn-close-white"
                                    data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4 text-center">
                                <i class="bi bi-cloud-arrow-up-fill text-success d-block mb-3"
                                    style="font-size: 3rem;"></i>
                                <input type="file" name="file_excel" class="form-control mb-2"
                                    accept=".xlsx,.xls,.csv" required>
                                <div class="small text-muted">Gunakan file dari tombol <strong>Export / Template
                                        Excel</strong> agar NIS & Nama Peserta Didik cocok otomatis.</div>
                            </div>
                            <div class="modal-footer bg-light py-3 px-4">
                                <button type="button" class="btn btn-light border px-4"
                                    data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success px-4 fw-semibold">
                                    <i class="bi bi-upload me-1"></i> Unggah & Impor
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endif

        <!-- MODAL TAMBAH & KELOLA NAMA KEGIATAN / TEMA KOKURIKULER -->
        @if (!Auth::user()->isGuru())
            <div class="modal fade" id="modalKelolaKegiatan" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header bg-primary text-white py-3 px-4">
                            <h6 class="modal-title fw-bold mb-0"><i class="bi bi-award-fill me-2"></i>Kelola Kegiatan /
                                Tema Kokurikuler</h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 bg-light bg-opacity-50">
                            <!-- Form Tambah Tema Baru -->
                            <form id="formTambahKegiatan" action="{{ route('kokurikuler.kegiatan.store') }}"
                                method="POST" class="card border-0 shadow-sm mb-4">
                                @csrf
                                <div class="card-body p-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small fw-bold text-dark mb-1">Label / Kode</label>
                                            <input type="text" name="kode_kegiatan"
                                                class="form-control form-control-sm" placeholder="mis. KOKURIKULER 1">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-bold text-dark mb-1">Nama Kegiatan / Tema
                                                <span class="text-danger">*</span></label>
                                            <input type="text" name="nama_kegiatan"
                                                class="form-control form-control-sm"
                                                placeholder="mis. Gerakan Sekolah Sehat" required>
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small fw-bold text-dark mb-1">Tingkat <span
                                                    class="text-danger">*</span></label>
                                            <select name="tingkat" class="form-select form-select-sm" required>
                                                <option value="">-- Tingkat --</option>
                                                <option value="X">Tingkat X</option>
                                                <option value="XI">Tingkat XI</option>
                                                <option value="XII">Tingkat XII</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-bold text-dark mb-1">
                                                Guru Pengampu (Bisa > 1) <span class="text-danger">*</span>
                                            </label>
                                            <select name="guru_ids[]" id="modal_guru_ids"
                                                class="form-select form-select-sm" multiple required>
                                                @foreach ($daftarGuru as $g)
                                                    <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-1">
                                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                                <i class="bi bi-plus-lg"></i> Tambah
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Form Edit Tema (Muncul saat tombol Edit diklik) -->
                            <form id="formEditKegiatan" action="" method="POST"
                                class="card border-warning border-2 shadow-sm mb-4 d-none">
                                @csrf
                                @method('PUT')
                                <div
                                    class="card-header bg-warning bg-opacity-25 py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-dark"><i class="bi bi-pencil-square me-1"></i>Edit
                                        Kegiatan / Tema Kokurikuler</span>
                                    <button type="button" class="btn-close btn-sm" id="btnBatalEditKegiatan"></button>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small fw-bold text-dark mb-1">Label / Kode <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="kode_kegiatan" id="edit_kode_kegiatan"
                                                class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-bold text-dark mb-1">Nama Kegiatan / Tema
                                                <span class="text-danger">*</span></label>
                                            <input type="text" name="nama_kegiatan" id="edit_nama_kegiatan"
                                                class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small fw-bold text-dark mb-1">Tingkat <span
                                                    class="text-danger">*</span></label>
                                            <select name="tingkat" id="edit_tingkat" class="form-select form-select-sm"
                                                required>
                                                <option value="">-- Tingkat --</option>
                                                <option value="X">Tingkat X</option>
                                                <option value="XI">Tingkat XI</option>
                                                <option value="XII">Tingkat XII</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small fw-bold text-dark mb-1">
                                                Guru Pengampu (Bisa > 1) <span class="text-danger">*</span>
                                            </label>
                                            <select name="guru_ids[]" id="edit_guru_ids"
                                                class="form-select form-select-sm" multiple required>
                                                @foreach ($daftarGuru as $g)
                                                    <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <button type="submit"
                                                class="btn btn-warning btn-sm w-100 fw-semibold text-dark">
                                                <i class="bi bi-check-lg me-1"></i> Simpan
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Daftar Tema Terdaftar pada TA Aktif -->
                            <h6 class="fw-bold small text-secondary text-uppercase mb-2">Daftar Kegiatan TA
                                {{ $pengaturanAktif->tahun_ajaran }} ({{ $pengaturanAktif->semester }})</h6>
                            <div class="table-responsive bg-white rounded-3 border shadow-sm">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3 py-2">Label</th>
                                            <th class="py-2">Nama Kegiatan / Tema</th>
                                            <th class="text-center py-2">Tingkat</th>
                                            <th class="py-2">Guru Pengampu</th>
                                            <th class="text-center pe-3 py-2" style="width: 110px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($daftarKegiatan as $keg)
                                            @php
                                                $guruIdList = $keg->gurus
                                                    ->pluck('id')
                                                    ->map(fn($id) => (string) $id)
                                                    ->values();
                                            @endphp
                                            <tr>
                                                <td class="ps-3 fw-bold text-primary">{{ $keg->kode_kegiatan }}</td>
                                                <td class="fw-semibold text-dark">{{ $keg->nama_kegiatan }}</td>
                                                <td class="text-center">
                                                    @if ($keg->tingkat)
                                                        <span
                                                            class="badge bg-info-subtle text-info-emphasis border border-info border-opacity-25">
                                                            Tingkat {{ $keg->tingkat }}
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis">Belum
                                                            diatur</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($keg->gurus->isNotEmpty())
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @foreach ($keg->gurus as $g)
                                                                <span
                                                                    class="badge bg-success-subtle text-success-emphasis border border-success border-opacity-25 fw-normal">
                                                                    {{ $g->nama_lengkap }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center pe-3">
                                                    <button type="button"
                                                        class="btn btn-sm btn-light border text-primary py-0 px-2 btn-edit-kegiatan"
                                                        data-url="{{ route('kokurikuler.kegiatan.update', $keg->id) }}"
                                                        data-kode="{{ $keg->kode_kegiatan }}"
                                                        data-nama="{{ $keg->nama_kegiatan }}"
                                                        data-tingkat="{{ $keg->tingkat ?? '' }}"
                                                        data-gurus="{{ json_encode($guruIdList) }}"
                                                        title="Edit Kegiatan">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <form id="form-hapus-keg-{{ $keg->id }}"
                                                        action="{{ route('kokurikuler.kegiatan.destroy', $keg->id) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            class="btn btn-sm btn-light border text-danger py-0 px-2 btn-hapus-kegiatan"
                                                            data-form="form-hapus-keg-{{ $keg->id }}"
                                                            data-nama="{{ $keg->nama_kegiatan }}" title="Hapus Kegiatan">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">Belum ada kegiatan
                                                    kokurikuler.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    @php
        $jsonKelas = $daftarKelas
            ->map(function ($k) {
                return [
                    'value' => (string) $k->kelas_id,
                    'text' => '[' . $k->angkatan . '] ' . $k->nama_kelas,
                    'angkatan' => (string) $k->angkatan,
                ];
            })
            ->values();

        $jsonKegiatan = $daftarKegiatan->mapWithKeys(function ($k) {
            return [
                (string) $k->id => [
                    'tingkat' => (string) ($k->tingkat ?? ''),
                    'guru_nama' => $k->gurus->pluck('nama_lengkap')->implode(', ') ?: '-',
                ],
            ];
        });
    @endphp
    <script>
        const SEMUA_KELAS = @json($jsonKelas);
        const KEGIATAN_META = @json($jsonKegiatan);

        let tomSelectKelas = null;
        let tomSelectTambahGuru = null;
        let tomSelectEditGuru = null;

        const elKegiatan = document.getElementById('kokurikuler_id');
        const elKelas = document.getElementById('kelas_id');
        const infoBox = document.getElementById('infoKegiatanTerpilih');
        const textTingkat = document.getElementById('textTingkatKegiatan');
        const textGuru = document.getElementById('textGuruKegiatan');

        if (elKelas) {
            tomSelectKelas = new TomSelect('#kelas_id', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Cari & pilih kelas...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                render: {
                    no_results: function(data, escape) {
                        return '<div class="no-results p-2 text-muted small">Kelas "' + escape(data.input) +
                            '" tidak ditemukan.</div>';
                    }
                }
            });
        }

        if (document.getElementById('modal_guru_ids')) {
            tomSelectTambahGuru = new TomSelect('#modal_guru_ids', {
                plugins: ['remove_button'],
                create: false,
                placeholder: 'Cari & pilih satu atau beberapa guru...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        if (document.getElementById('edit_guru_ids')) {
            tomSelectEditGuru = new TomSelect('#edit_guru_ids', {
                plugins: ['remove_button'],
                create: false,
                placeholder: 'Cari & pilih satu atau beberapa guru...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        function filterKelasByKegiatan(preserveSelection = false) {
            if (!elKegiatan || !tomSelectKelas) return;

            const kegId = elKegiatan.value;
            const meta = KEGIATAN_META[kegId] || null;
            const currentVal = preserveSelection ? tomSelectKelas.getValue() : '';

            if (meta && infoBox) {
                infoBox.classList.remove('d-none');
                textTingkat.innerText = meta.tingkat ? `Tingkat ${meta.tingkat}` : 'Semua Tingkat';
                textGuru.innerText = meta.guru_nama || '-';
            } else if (infoBox) {
                infoBox.classList.add('d-none');
            }

            let filtered = SEMUA_KELAS;
            if (meta && meta.tingkat) {
                filtered = SEMUA_KELAS.filter(k => k.angkatan.toUpperCase() === meta.tingkat.toUpperCase());
            }

            tomSelectKelas.clear(true);
            tomSelectKelas.clearOptions();
            filtered.forEach(opt => tomSelectKelas.addOption(opt));
            tomSelectKelas.refreshOptions(false);

            if (currentVal && filtered.some(opt => opt.value === currentVal)) {
                tomSelectKelas.setValue(currentVal, true);
            }
        }

        if (elKegiatan) {
            elKegiatan.addEventListener('change', () => filterKelasByKegiatan(false));
            filterKelasByKegiatan(true);
        }

        // Handler Edit Tema Kegiatan di dalam Modal
        const formEdit = document.getElementById('formEditKegiatan');
        const btnBatalEdit = document.getElementById('btnBatalEditKegiatan');

        document.querySelectorAll('.btn-edit-kegiatan').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!formEdit) return;
                formEdit.action = this.dataset.url;
                document.getElementById('edit_kode_kegiatan').value = this.dataset.kode;
                document.getElementById('edit_nama_kegiatan').value = this.dataset.nama;
                document.getElementById('edit_tingkat').value = this.dataset.tingkat;

                const guruIds = JSON.parse(this.dataset.gurus || '[]');
                if (tomSelectEditGuru) {
                    tomSelectEditGuru.clear(true);
                    tomSelectEditGuru.setValue(guruIds, true);
                }

                formEdit.classList.remove('d-none');
                formEdit.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            });
        });

        // Handler Hapus Tema Kegiatan di dalam Modal
        document.querySelectorAll('.btn-hapus-kegiatan').forEach(btn => {
            btn.addEventListener('click', function() {
                const formId = this.dataset.form;
                const namaKeg = this.dataset.nama || 'kegiatan ini';
                const formEl = document.getElementById(formId);
                if (!formEl) return;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Hapus Kegiatan?',
                        text: `Kegiatan "${namaKeg}" beserta data nilainya akan dihapus permanen.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            formEl.submit();
                        }
                    });
                } else if (confirm(`Apakah Anda yakin ingin menghapus kegiatan "${namaKeg}"?`)) {
                    formEl.submit();
                }
            });
        });
        if (btnBatalEdit && formEdit) {
            btnBatalEdit.addEventListener('click', () => formEdit.classList.add('d-none'));
        }

        const statusKokurikuler = document.getElementById('statusSimpanKokurikuler');
        const textareas = document.querySelectorAll('.input-deskripsi-kokurikuler');

        textareas.forEach(ta => {
            ta.addEventListener('input', () => {
                if (statusKokurikuler) {
                    statusKokurikuler.innerHTML =
                        `<i class="bi bi-exclamation-circle text-warning me-1"></i> Ada perubahan deskripsi yang belum disimpan`;
                }
            });
        });

        // Proses Tempel dari Excel (1 baris = 1 siswa berurutan)
        const btnProsesPaste = document.getElementById('btnProsesPasteKokurikuler');
        if (btnProsesPaste) {
            btnProsesPaste.addEventListener('click', function() {
                const raw = document.getElementById('inputPasteKokurikuler').value.trim();
                if (!raw) return;

                const lines = raw.split(/\r?\n/);
                textareas.forEach((ta, idx) => {
                    if (lines[idx] !== undefined) {
                        ta.value = lines[idx].trim();
                    }
                });

                if (statusKokurikuler) {
                    statusKokurikuler.innerHTML =
                        `<i class="bi bi-exclamation-circle text-warning me-1"></i> Data ditempel dari Excel — klik Simpan Deskripsi`;
                }

                document.getElementById('inputPasteKokurikuler').value = '';
                bootstrap.Modal.getInstance(document.getElementById('modalTempelExcel')).hide();
            });
        }
    </script>
@endpush
