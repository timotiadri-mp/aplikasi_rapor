@extends('layouts.app')

@section('title', 'Kelas & Peserta Mata Pelajaran Pilihan')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .ts-dropdown {
            z-index: 1065 !important;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-collection-fill text-primary me-2"></i>Kelas Mata Pelajaran Pilihan
            </h4>
            <p class="text-muted small mb-0">
                Buat kelas mapel pilihan, tentukan guru pengampu, lalu masukkan siswa dari kelas asalnya.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>
        @if ($pengaturanAktif)
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm"
                onclick="bukaModalTambahKelas()">
                <i class="bi bi-plus-circle-fill me-1"></i> Buat Kelas Mapel Pilihan
            </button>
        @endif
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>.
        </div>
    @else
        @if ($mapelPilihans->isEmpty())
            <div class="alert alert-info border-0 shadow-sm rounded-3">
                <i class="bi bi-info-circle-fill me-2"></i>
                Belum ada Mata Pelajaran dengan kelompok <strong>Pilihan</strong>. Silakan tambahkan terlebih dahulu di menu
                <a href="{{ url('/mata-pelajaran') }}" class="fw-bold">Mata Pelajaran</a>.
            </div>
        @endif

        <div class="row g-4">
            <!-- KIRI: DAFTAR KELAS MAPEL PILIHAN -->
            <div class="col-12 col-lg-5">
                <div class="card card-modern border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-ul text-primary me-2"></i>Daftar Kelas Pilihan
                        </h6>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($daftarKelasPilihan as $kp)
                            @php $isActive = ($selectedKelas->id ?? null) == $kp->id; @endphp
                            <div
                                class="list-group-item p-3 {{ $isActive ? 'bg-primary bg-opacity-10 border-start border-primary border-4' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="badge bg-primary-subtle text-primary me-1">Tingkat {{ $kp->angkatan }}</span>
                                        <span class="fw-bold text-dark">{{ $kp->nama_kelas_pilihan }}</span>
                                        <div class="small text-primary fw-semibold mt-1">
                                            {{ $kp->nama_mapel_pilihan ?: ($kp->mataPelajaran->nama_mapel ?? '-') }}
                                            @if ($kp->nama_mapel_pilihan && $kp->mataPelajaran)
                                                <span class="text-muted fw-normal">({{ $kp->mataPelajaran->kode_mapel }})</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 0.78rem;">
                                            <i class="bi bi-person-fill me-1"></i>{{ $kp->guru->nama_lengkap ?? '-' }}
                                            &bull; <strong>{{ $kp->anggotas_count }} Siswa</strong>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('kelas-pilihan.index', ['kelas_pilihan_id' => $kp->id]) }}"
                                            class="btn btn-sm {{ $isActive ? 'btn-primary' : 'btn-outline-primary' }}"
                                            title="Kelola Peserta">
                                            <i class="bi bi-people-fill"></i>
                                        </a>
                                        <a href="{{ route('nilai-pilihan.index', ['kelas_pilihan_id' => $kp->id]) }}"
                                            class="btn btn-sm btn-outline-success" title="Input Nilai">
                                            <i class="bi bi-journal-check"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark"
                                            onclick='bukaModalEditKelas(@json($kp))'
                                            title="Edit Kelas Pilihan">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-kp-{{ $kp->id }}"
                                            action="{{ route('kelas-pilihan.destroy', $kp->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                onclick="konfirmasiHapus('form-hapus-kp-{{ $kp->id }}', 'Kelas {{ addslashes($kp->nama_kelas_pilihan) }}')">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted small">
                                Belum ada kelas mapel pilihan. Klik <strong>Buat Kelas Mapel Pilihan</strong> di atas.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- KANAN: KELOLA PESERTA (PILIH SISWA DARI KELAS ASAL) -->
            <div class="col-12 col-lg-7">
                @if (!$selectedKelas)
                    <div class="card card-modern border-0 shadow-sm h-100">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2 opacity-50"></i>
                            Klik tombol <i class="bi bi-people-fill text-primary"></i> pada salah satu <strong>Kelas
                                Pilihan</strong> di samping untuk memasukkan siswa dari kelas asalnya.
                        </div>
                    </div>
                @else
                    <!-- Panel Tambah Siswa dari Kelas Asal -->
                    <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-dark mb-0">
                                Tambah Siswa ke: <span class="text-primary">{{ $selectedKelas->nama_kelas_pilihan }}</span>
                                <span class="badge bg-light text-dark border ms-1">
                                    {{ $selectedKelas->nama_mapel_pilihan ?: ($selectedKelas->mataPelajaran->nama_mapel ?? '-') }}
                                </span>
                            </h6>
                        </div>
                        <div class="card-body p-3">
                            <form action="{{ route('kelas-pilihan.index') }}" method="GET"
                                class="row g-2 align-items-end mb-3">
                                <input type="hidden" name="kelas_pilihan_id" value="{{ $selectedKelas->id }}">
                                <div class="col-12 col-md-8">
                                    <label class="form-label small fw-bold mb-1">Pilih Kelas Asal (Tingkat
                                        {{ $selectedKelas->angkatan }})</label>
                                    <select name="kelas_asal_id" class="form-select form-select-sm border-primary"
                                        onchange="this.form.submit()">
                                        <option value="">-- Pilih Kelas Asal Siswa --</option>
                                        @foreach ($kelasAsalList as $ka)
                                            <option value="{{ $ka->kelas_id }}"
                                                {{ $filterKelasAsalId == $ka->kelas_id ? 'selected' : '' }}>
                                                {{ $ka->nama_kelas }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">Tampilkan Siswa</button>
                                </div>
                            </form>

                            @if ($filterKelasAsalId)
                                @if ($siswaTersedia->isEmpty())
                                    <div class="alert alert-light border small text-center mb-0">
                                        Semua siswa di kelas asal ini sudah terdaftar di
                                        {{ $selectedKelas->nama_kelas_pilihan }} (atau belum ada siswa).
                                    </div>
                                @else
                                    <form action="{{ route('kelas-pilihan.anggota.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="kelas_pilihan_id" value="{{ $selectedKelas->id }}">
                                        <input type="hidden" name="kelas_asal_id" value="{{ $filterKelasAsalId }}">

                                        <div class="border rounded-3 p-2 mb-3 bg-light bg-opacity-50"
                                            style="max-height: 220px; overflow-y: auto;">
                                            <div class="form-check border-bottom pb-2 mb-2">
                                                <input class="form-check-input" type="checkbox" id="chkSemuaSiswa">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    for="chkSemuaSiswa">Pilih Semua ({{ $siswaTersedia->count() }}
                                                    Siswa)</label>
                                            </div>
                                            @foreach ($siswaTersedia as $ak)
                                                <div class="form-check py-1">
                                                    <input class="form-check-input chk-siswa-pilihan" type="checkbox"
                                                        name="siswa_ids[]" value="{{ $ak->siswa->id }}"
                                                        id="sw_{{ $ak->siswa->id }}">
                                                    <label class="form-check-label small" for="sw_{{ $ak->siswa->id }}">
                                                        <strong>{{ $ak->siswa->nama_lengkap }}</strong> <span
                                                            class="text-muted">({{ $ak->siswa->nis ?? '-' }})</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="text-end">
                                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                                                <i class="bi bi-person-plus-fill me-1"></i> Masukkan Siswa Terpilih
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- Daftar Siswa yang Sudah Masuk -->
                    <div class="card card-modern border-0 shadow-sm">
                        <div
                            class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0">Peserta Terdaftar ({{ $anggotaTerdaftar->count() }} Siswa)
                            </h6>
                            <a href="{{ route('nilai-pilihan.index', ['kelas_pilihan_id' => $selectedKelas->id]) }}"
                                class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-journal-check me-1"></i> Lanjut Input Nilai
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3 py-2" style="width: 45px;">No</th>
                                            <th class="py-2">Nama Siswa</th>
                                            <th class="py-2">Kelas Asal</th>
                                            <th class="text-center pe-3 py-2" style="width: 60px;">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($anggotaTerdaftar as $idx => $ag)
                                            <tr>
                                                <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                                                <td class="fw-semibold text-dark">{{ $ag->siswa->nama_lengkap ?? '-' }}</td>
                                                <td>
                                                    <span class="badge bg-secondary-subtle text-dark">
                                                        {{ $ag->kelasAsal->nama_kelas ?? '-' }}
                                                    </span>
                                                </td>
                                                <td class="text-center pe-3">
                                                    <form id="form-hapus-ag-{{ $ag->id }}"
                                                        action="{{ route('kelas-pilihan.anggota.destroy', $ag->id) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf @method('DELETE')
                                                        <button type="button"
                                                            class="btn btn-sm btn-light border text-danger py-0 px-2"
                                                            onclick="konfirmasiHapus('form-hapus-ag-{{ $ag->id }}', '{{ addslashes($ag->siswa->nama_lengkap ?? '') }}')">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted">
                                                    Belum ada siswa yang dimasukkan ke kelas pilihan ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- MODAL TAMBAH & EDIT KELAS MAPEL PILIHAN -->
        <div class="modal fade" id="modalTambahKelasPilihan" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="formKelasPilihan" action="{{ route('kelas-pilihan.store') }}" method="POST"
                    class="modal-content border-0 shadow-lg rounded-4">
                    @csrf
                    <input type="hidden" name="_method" id="methodKelasPilihan" value="POST">

                    <div class="modal-header bg-primary text-white py-3 px-4" id="headerModalKelasPilihan">
                        <h6 class="modal-title fw-bold mb-0" id="judulModalKelasPilihan">
                            <i class="bi bi-plus-circle-fill me-2"></i>Buat Kelas Mapel Pilihan
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4 bg-light bg-opacity-50">
                        <!-- 1. Mata Pelajaran Pilihan -->
                        <div class="mb-3">
                            <label for="inputMapelPilihan" class="form-label fw-bold small">
                                1. Mata Pelajaran Pilihan <span class="text-danger">*</span>
                            </label>
                            <select name="mata_pelajaran_id" id="inputMapelPilihan" class="form-select" required>
                                @foreach ($mapelPilihans as $mp)
                                    <option value="{{ $mp->id }}">[{{ $mp->kode_mapel }}] {{ $mp->nama_mapel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 2. Nama Mata Pelajaran Pilihan -->
                        <div class="mb-3">
                            <label for="inputNamaMapelPilihan" class="form-label fw-bold small">
                                2. Nama Mata Pelajaran Pilihan <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nama_mapel_pilihan" id="inputNamaMapelPilihan" class="form-control"
                                placeholder="mis. Barista / Bahasa Jepang / English for Hotel" required>
                            <div class="form-text small">
                                Nama spesifik ini akan ditampilkan pada rapor dan leger siswa.
                            </div>
                        </div>

                        <!-- 3. Tingkat & 4. Nama Kelas Pilihan -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="inputAngkatanPilihan" class="form-label fw-bold small">
                                    3. Tingkat <span class="text-danger">*</span>
                                </label>
                                <select name="angkatan" id="inputAngkatanPilihan" class="form-select" required>
                                    <option value="X">X</option>
                                    <option value="XI" selected>XI</option>
                                    <option value="XII">XII</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label for="inputNamaKelasPilihan" class="form-label fw-bold small">
                                    4. Nama Kelas Pilihan <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="nama_kelas_pilihan" id="inputNamaKelasPilihan"
                                    class="form-control" placeholder="mis. XI Barista 1" required>
                            </div>
                        </div>

                        <!-- 5. Guru Pengampu -->
                        <div class="mb-2">
                            <label for="selectGuruPilihan" class="form-label fw-bold small">
                                5. Guru Pengampu <span class="text-danger">*</span>
                            </label>
                            @php
                                $listGuruPilihan = $gurus ?? ($daftarGuru ?? \App\Models\Guru::orderBy('nama_lengkap')->get());
                            @endphp
                            <select name="guru_id" id="selectGuruPilihan" class="form-select" required>
                                <option value="">Ketik nama atau NIP guru...</option>
                                @foreach ($listGuruPilihan as $guru)
                                    <option value="{{ $guru->id }}">
                                        {{ $guru->nama_lengkap ?? $guru->nama_guru }}
                                        @if (!empty($guru->nip)) ({{ $guru->nip }}) @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnSubmitKelasPilihan">
                            Simpan Kelas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        let tsGuruPilihan = null;
        const modalKelasEl = document.getElementById('modalTambahKelasPilihan');
        const modalKelas = modalKelasEl ? new bootstrap.Modal(modalKelasEl) : null;
        const formKelas = document.getElementById('formKelasPilihan');

        if (document.getElementById('selectGuruPilihan')) {
            tsGuruPilihan = new TomSelect('#selectGuruPilihan', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Ketik nama atau NIP guru...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                render: {
                    no_results: function(data, escape) {
                        return '<div class="no-results p-2 text-muted small">Guru "' + escape(data.input) +
                            '" tidak ditemukan.</div>';
                    }
                }
            });
        }

        // Buka Modal Mode Tambah
        window.bukaModalTambahKelas = function() {
            if (!formKelas || !modalKelas) return;
            formKelas.reset();
            formKelas.action = "{{ route('kelas-pilihan.store') }}";
            document.getElementById('methodKelasPilihan').value = 'POST';
            document.getElementById('judulModalKelasPilihan').innerHTML =
                '<i class="bi bi-plus-circle-fill me-2"></i>Buat Kelas Mapel Pilihan';
            document.getElementById('btnSubmitKelasPilihan').textContent = 'Simpan Kelas';
            document.getElementById('inputAngkatanPilihan').value = 'XI';
            if (tsGuruPilihan) tsGuruPilihan.clear(true);
            modalKelas.show();
        };

        // Buka Modal Mode Edit
        window.bukaModalEditKelas = function(data) {
            if (!formKelas || !modalKelas) return;
            formKelas.reset();
            formKelas.action = "{{ url('kelas-pilihan') }}/" + data.id;
            document.getElementById('methodKelasPilihan').value = 'PUT';
            document.getElementById('judulModalKelasPilihan').innerHTML =
                '<i class="bi bi-pencil-square me-2"></i>Edit Kelas Mapel Pilihan';
            document.getElementById('btnSubmitKelasPilihan').textContent = 'Simpan Perubahan';

            document.getElementById('inputMapelPilihan').value = data.mata_pelajaran_id ?? '';
            document.getElementById('inputNamaMapelPilihan').value = data.nama_mapel_pilihan ?? '';
            document.getElementById('inputAngkatanPilihan').value = data.angkatan ?? 'XI';
            document.getElementById('inputNamaKelasPilihan').value = data.nama_kelas_pilihan ?? '';

            if (tsGuruPilihan) {
                tsGuruPilihan.setValue(String(data.guru_id ?? ''), true);
            } else {
                document.getElementById('selectGuruPilihan').value = data.guru_id ?? '';
            }

            modalKelas.show();
        };

        // Centang semua siswa di panel tambah peserta
        const chkSemua = document.getElementById('chkSemuaSiswa');
        if (chkSemua) {
            chkSemua.addEventListener('change', function() {
                document.querySelectorAll('.chk-siswa-pilihan').forEach(cb => cb.checked = this.checked);
            });
        }
    </script>
@endpush