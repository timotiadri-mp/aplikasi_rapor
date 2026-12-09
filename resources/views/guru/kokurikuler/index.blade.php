@extends('layouts.app')

@section('title', 'Input Nilai Kokurikuler')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .swal2-container {
            z-index: 2060 !important;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-award-fill text-primary me-2"></i>Input Nilai Kokurikuler
            </h4>
            <p class="text-muted small mb-0">
                Isi deskripsi capaian kokurikuler peserta didik sesuai tema kegiatan binaan Anda.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Hubungi Administrator untuk mengaktifkan periode penilaian.
        </div>
    @elseif ($daftarKegiatan->isEmpty())
        <div class="card card-modern border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-award fs-1 d-block mb-2 opacity-50"></i>
                <h6 class="fw-bold text-dark mb-1">Belum Ada Penugasan Pembina Kokurikuler</h6>
                <p class="small mb-0">
                    Anda belum terdaftar sebagai pembina kegiatan kokurikuler pada Tahun Pelajaran
                    <strong>{{ $pengaturanAktif->tahun_ajaran }} ({{ $pengaturanAktif->semester }})</strong>.
                </p>
            </div>
        </div>
    @else
        <!-- Pemilih Kegiatan/Tema & Kelas -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('guru.kokurikuler.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label for="kokurikuler_id" class="form-label small fw-bold text-dark mb-1">
                            <span class="badge bg-primary rounded-pill me-1">1</span> Tema / Kegiatan Kokurikuler Binaan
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
                                    {{ $kls->nama_kelas }}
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

                <div id="infoKegiatanTerpilih" class="mt-2 pt-2 border-top small text-muted d-none">
                    <span class="me-3">
                        <i class="bi bi-layers-fill text-primary me-1"></i>Tingkat Sasaran:
                        <strong class="text-dark" id="textTingkatKegiatan">-</strong>
                    </span>
                    <span>
                        <i class="bi bi-people-fill text-success me-1"></i>Tim Pembina:
                        <strong class="text-dark" id="textGuruKegiatan">-</strong>
                    </span>
                </div>
            </div>
        </div>

        @if (!$selectedKegiatan || !$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-ui-checks-grid fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Tema / Kegiatan Kokurikuler</strong> dan <strong>Kelas</strong> di atas untuk
                    mulai mengisi deskripsi capaian peserta didik.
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
                                    <td class="text-muted fw-semibold align-top">Tim Pembina</td>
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
                    Belum ada siswa aktif yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada
                    Tahun
                    Pelajaran ini.
                </div>
            @else
                <!-- FORM INPUT DESKRIPSI KOKURIKULER SISWA -->
                <form action="{{ route('guru.kokurikuler.nilai.store') }}" method="POST" id="formKokurikuler">
                    @csrf
                    <input type="hidden" name="kokurikuler_id" value="{{ $selectedKegiatan->id }}">
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                    <div class="card card-modern border-0 shadow-sm mb-5">
                        <div
                            class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h6 class="fw-bold text-dark mb-0">
                                    <i class="bi bi-people-fill text-primary me-2"></i>Daftar Peserta Didik
                                    ({{ $daftarSiswa->count() }} Siswa)
                                </h6>
                                <input type="text" id="cariSiswaKokurikuler"
                                    class="form-control form-control-sm ms-lg-2" style="width: 220px;"
                                    placeholder="Cari nama / NIS siswa...">
                            </div>

                            <!-- Toolbar Export / Import / Tempel Excel -->
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-light border btn-sm px-3 fw-semibold text-dark"
                                    data-bs-toggle="modal" data-bs-target="#modalTempelExcel">
                                    <i class="bi bi-clipboard-data me-1"></i> Tempel dari Excel
                                </button>
                                <a href="{{ route('guru.kokurikuler.template', ['kokurikuler_id' => $selectedKegiatan->id, 'kelas_id' => $selectedKelas->kelas_id]) }}"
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
                                    <tbody id="tbodySiswaKokurikuler">
                                        @foreach ($daftarSiswa as $idx => $anggota)
                                            @php
                                                $siswa = $anggota->siswa;
                                                $desc = $nilaiExisting->get($siswa->id, '');
                                            @endphp
                                            <tr class="row-siswa-kokurikuler"
                                                data-search="{{ strtolower($siswa->nama_lengkap . ' ' . ($siswa->nis ?? '')) }}">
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
                        <form action="{{ route('guru.kokurikuler.import') }}" method="POST"
                            enctype="multipart/form-data" class="modal-content border-0 shadow-lg rounded-4">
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

        // Pencarian cepat siswa di tabel
        const inputCariSiswa = document.getElementById('cariSiswaKokurikuler');
        if (inputCariSiswa) {
            inputCariSiswa.addEventListener('input', function() {
                const term = this.value.trim().toLowerCase();
                document.querySelectorAll('.row-siswa-kokurikuler').forEach(row => {
                    const text = row.dataset.search || '';
                    row.classList.toggle('d-none', term !== '' && !text.includes(term));
                });
            });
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

        // Proses Tempel dari Excel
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
