@extends('layouts.app')

@section('title', 'Data Prestasi Siswa')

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
                <i class="bi bi-award-fill text-primary me-2"></i>Data Prestasi Siswa
            </h4>
            <p class="text-muted small mb-0">
                Catat prestasi lomba individu maupun berkelompok untuk ditampilkan pada rapor siswa.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>

        @if ($pengaturanAktif)
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm"
                onclick="bukaModalTambahPrestasi()">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Prestasi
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
        <div class="card card-modern border-0 shadow-sm">
            <!-- Filter & Pencarian -->
            <div class="card-header bg-white border-bottom py-3 px-4">
                <form action="{{ route('prestasi.index') }}" method="GET" class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i
                                    class="bi bi-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0"
                                value="{{ $search }}" placeholder="Cari lomba, penyelenggara, atau nama siswa...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="kategori" class="form-select form-select-sm">
                            <option value="">Semua Kategori</option>
                            <option value="Individu" {{ $filterKategori === 'Individu' ? 'selected' : '' }}>Individu
                            </option>
                            <option value="Kelompok" {{ $filterKategori === 'Kelompok' ? 'selected' : '' }}>Kelompok
                            </option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="tingkat" class="form-select form-select-sm">
                            <option value="">Semua Tingkat</option>
                            @foreach (['Sekolah', 'Kecamatan', 'Kota/Kabupaten', 'Provinsi', 'Nasional', 'Internasional'] as $tkt)
                                <option value="{{ $tkt }}" {{ $filterTingkat === $tkt ? 'selected' : '' }}>
                                    {{ $tkt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Filter</button>
                        @if ($search || $filterKategori || $filterTingkat)
                            <a href="{{ route('prestasi.index') }}" class="btn btn-outline-secondary btn-sm"
                                title="Reset">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                    <div class="col-12 col-md-3">
                        <select name="pengaturan_id" class="form-select form-select-sm">
                            <option value="semua" {{ $filterPengaturanId === 'semua' ? 'selected' : '' }}>Semua TA /
                                Semester</option>
                            @foreach ($daftarPengaturan as $pg)
                                <option value="{{ $pg->pengaturan_id }}"
                                    {{ (string) $filterPengaturanId === (string) $pg->pengaturan_id ? 'selected' : '' }}>
                                    TA {{ $pg->tahun_ajaran }} - {{ $pg->semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Prestasi -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-4 py-3" style="width: 50px;">No</th>
                                <th class="py-3" style="width: 150px;">TA / Semester</th>
                                <th class="py-3">Jenis Lomba & Penyelenggara</th>
                                <th class="py-3 text-center" style="width: 110px;">Kategori</th>
                                <th class="py-3 text-center" style="width: 140px;">Hasil & Tingkat</th>
                                <th class="py-3">Peserta Didik</th>
                                <th class="text-center pe-4 py-3" style="width: 110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($prestasis as $idx => $p)
                                @php
                                    $editData = [
                                        'id' => $p->id,
                                        'pengaturan_id' => $p->pengaturan_id,
                                        'kategori' => $p->kategori,
                                        'jenis_lomba' => $p->jenis_lomba,
                                        'penyelenggara' => $p->penyelenggara,
                                        'hasil' => $p->hasil,
                                        'tingkat' => $p->tingkat,
                                        'keterangan' => $p->keterangan,
                                        'siswa_ids' => $p->siswas
                                            ->pluck('id')
                                            ->map(fn($id) => (string) $id)
                                            ->values()
                                            ->toArray(),
                                    ];
                                @endphp
                                <tr>
                                    <td class="ps-4 text-muted">{{ $prestasis->firstItem() + $idx }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $p->pengaturan->tahun_ajaran ?? '-' }}</div>
                                        <span
                                            class="badge bg-primary-subtle text-primary border border-primary border-opacity-25"
                                            style="font-size: 0.72rem;">
                                            Semester {{ $p->pengaturan->semester ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p->jenis_lomba }}</div>
                                        <div class="text-muted" style="font-size: 0.76rem;">
                                            <i class="bi bi-building me-1"></i>{{ $p->penyelenggara }}
                                        </div>
                                        @if ($p->keterangan)
                                            <div class="text-muted fst-italic mt-1" style="font-size: 0.74rem;">
                                                {{ $p->keterangan }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($p->kategori === 'Individu')
                                            <span
                                                class="badge bg-info-subtle text-info-emphasis border border-info border-opacity-25">
                                                <i class="bi bi-person-fill me-1"></i>Individu
                                            </span>
                                        @else
                                            <span
                                                class="badge bg-primary-subtle text-primary border border-primary border-opacity-25">
                                                <i class="bi bi-people-fill me-1"></i>Kelompok
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="badge bg-warning text-dark fw-bold mb-1">{{ $p->hasil }}</div>
                                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">Tingkat
                                            {{ $p->tingkat }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($p->siswas as $sw)
                                                <span class="badge bg-light text-dark border fw-normal">
                                                    {{ $sw->nama_lengkap }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-warning text-dark"
                                                onclick='bukaModalEditPrestasi(@json($editData))'
                                                title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form id="form-hapus-prestasi-{{ $p->id }}"
                                                action="{{ route('prestasi.destroy', $p->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    onclick="konfirmasiHapus('form-hapus-prestasi-{{ $p->id }}', '{{ addslashes($p->jenis_lomba) }}')"
                                                    title="Hapus">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-award fs-2 d-block mb-2 opacity-50"></i>
                                        Belum ada data prestasi pada Tahun Pelajaran aktif.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($prestasis->hasPages())
                <div class="card-footer bg-white border-top py-3 px-4">
                    {{ $prestasis->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL TAMBAH & EDIT PRESTASI -->
        <div class="modal fade" id="modalPrestasi" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form id="formPrestasi" action="{{ route('prestasi.store') }}" method="POST"
                    class="modal-content border-0 shadow-lg rounded-4">
                    @csrf
                    <input type="hidden" name="_method" id="methodPrestasi" value="POST">

                    <div class="modal-header bg-primary text-white py-3 px-4">
                        <h6 class="modal-title fw-bold mb-0" id="judulModalPrestasi">
                            <i class="bi bi-plus-circle-fill me-2"></i>Tambah Data Prestasi
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4 bg-light bg-opacity-50">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="inputPengaturanId" class="form-label small fw-bold">Tahun Pelajaran & Semester
                                    <span class="text-danger">*</span></label>
                                <select name="pengaturan_id" id="inputPengaturanId" class="form-select" required>
                                    @foreach ($daftarPengaturan as $pg)
                                        <option value="{{ $pg->pengaturan_id }}"
                                            {{ $pengaturanAktif->pengaturan_id == $pg->pengaturan_id ? 'selected' : '' }}>
                                            TA {{ $pg->tahun_ajaran }} &mdash; Semester {{ $pg->semester }}
                                            {{ $pg->is_active ? '(Aktif)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="inputKategori" class="form-label small fw-bold">Kategori Lomba <span
                                        class="text-danger">*</span></label>
                                <select name="kategori" id="inputKategori" class="form-select" required>
                                    <option value="Individu">Individu (1 Siswa)</option>
                                    <option value="Kelompok">Kelompok (Tim / Banyak Siswa)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-8">
                                <label for="inputJenisLomba" class="form-label small fw-bold">Jenis / Nama Lomba <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="jenis_lomba" id="inputJenisLomba" class="form-control"
                                    placeholder="mis. LKS Web Technologies, Lomba Barista, Futsal" maxlength="150"
                                    required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="inputPenyelenggara" class="form-label small fw-bold">Penyelenggara <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="penyelenggara" id="inputPenyelenggara" class="form-control"
                                    placeholder="mis. Dinas Pendidikan Provinsi Bali" maxlength="150" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="inputHasil" class="form-label small fw-bold">Hasil / Juara <span
                                        class="text-danger">*</span></label>
                                <select name="hasil" id="inputHasil" class="form-select" required>
                                    <option value="Juara 1">Juara 1</option>
                                    <option value="Juara 2">Juara 2</option>
                                    <option value="Juara 3">Juara 3</option>
                                    <option value="Harapan 1">Harapan 1</option>
                                    <option value="Harapan 2">Harapan 2</option>
                                    <option value="Harapan 3">Harapan 3</option>
                                    <option value="Finalis">Finalis</option>
                                    <option value="Juara favorit">Juara favorit </option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="inputTingkat" class="form-label small fw-bold">Tingkat <span
                                        class="text-danger">*</span></label>
                                <select name="tingkat" id="inputTingkat" class="form-select" required>
                                    <option value="Kota/Kabupaten">Kota/Kabupaten</option>
                                    <option value="Provinsi">Provinsi</option>
                                    <option value="Nasional">Nasional</option>
                                    <option value="Internasional">Internasional</option>
                                    <option value="Kecamatan">Kecamatan</option>
                                    <option value="Sekolah">Sekolah</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="selectSiswaPrestasi" class="form-label small fw-bold">
                                    Peserta Didik <span class="text-danger">*</span>
                                    <span id="hintKategoriSiswa" class="text-primary fw-normal ms-1">(Pilih 1
                                        siswa)</span>
                                </label>
                                <select name="siswa_ids[]" id="selectSiswaPrestasi" class="form-select" multiple
                                    required>
                                    @foreach ($daftarSiswa as $ak)
                                        <option value="{{ $ak->siswa->id }}">
                                            {{ $ak->siswa->nama_lengkap }} — {{ $ak->kelas->nama_kelas ?? '-' }}
                                            ({{ $ak->siswa->nis ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="inputKeterangan" class="form-label small fw-bold">Keterangan Tambahan
                                    (Opsional)</label>
                                <textarea name="keterangan" id="inputKeterangan" class="form-control" rows="2"
                                    placeholder="Catatan tambahan mengenai prestasi (opsional)..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-floppy-fill me-1"></i> Simpan Prestasi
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
        const modalPrestasiEl = document.getElementById('modalPrestasi');
        const modalPrestasi = modalPrestasiEl ? new bootstrap.Modal(modalPrestasiEl) : null;
        const formPrestasi = document.getElementById('formPrestasi');
        const elKategori = document.getElementById('inputKategori');
        const hintSiswa = document.getElementById('hintKategoriSiswa');
        let tsSiswaPrestasi = null;

        function initTomSelectSiswa(maxItems, selectedValues = []) {
            if (tsSiswaPrestasi) {
                tsSiswaPrestasi.destroy();
            }
            tsSiswaPrestasi = new TomSelect('#selectSiswaPrestasi', {
                plugins: ['remove_button'],
                maxItems: maxItems,
                placeholder: maxItems === 1 ? 'Cari & pilih 1 siswa...' :
                    'Cari & pilih beberapa siswa (anggota kelompok)...',
                render: {
                    no_results: function(data, escape) {
                        return '<div class="no-results p-2 text-muted small">Siswa "' + escape(data.input) +
                            '" tidak ditemukan.</div>';
                    }
                }
            });
            if (selectedValues.length > 0) {
                tsSiswaPrestasi.setValue(selectedValues, true);
            }
        }

        function sinkronKategori(selectedValues = []) {
            const isIndividu = elKategori.value === 'Individu';
            hintSiswa.innerText = isIndividu ? '(Pilih 1 siswa)' : '(Bisa pilih lebih dari 1 siswa)';
            const nilaiSaatIni = selectedValues.length > 0 ?
                (isIndividu ? [selectedValues[0]] : selectedValues) :
                (tsSiswaPrestasi ? (isIndividu ? tsSiswaPrestasi.items.slice(0, 1) : tsSiswaPrestasi.items) : []);

            initTomSelectSiswa(isIndividu ? 1 : null, nilaiSaatIni);
        }

        if (elKategori) {
            initTomSelectSiswa(1);
            elKategori.addEventListener('change', () => sinkronKategori());
        }

        window.bukaModalTambahPrestasi = function() {
            formPrestasi.reset();
            formPrestasi.action = "{{ route('prestasi.store') }}";
            document.getElementById('methodPrestasi').value = 'POST';
            document.getElementById('judulModalPrestasi').innerHTML =
                '<i class="bi bi-plus-circle-fill me-2"></i>Tambah Data Prestasi';
            // dodocument.getElementById('inputPengaturanId').value = "{{ $pengaturanAktif->pengaturan_id ?? '' }}";
            elKategori.value = 'Individu';
            initTomSelectSiswa(1, []);
            hintSiswa.innerText = '(Pilih 1 siswa)';
            modalPrestasi.show();
            document.getElementById('inputPengaturanId').value = "{{ $pengaturanAktif->pengaturan_id ?? '' }}";
        };

        window.bukaModalEditPrestasi = function(data) {
            formPrestasi.reset();
            formPrestasi.action = "{{ url('prestasi') }}/" + data.id;
            document.getElementById('methodPrestasi').value = 'PUT';
            document.getElementById('judulModalPrestasi').innerHTML =
                '<i class="bi bi-pencil-square me-2"></i>Edit Data Prestasi';

            elKategori.value = data.kategori;
            document.getElementById('inputJenisLomba').value = data.jenis_lomba;
            document.getElementById('inputPenyelenggara').value = data.penyelenggara;
            document.getElementById('inputHasil').value = data.hasil;
            document.getElementById('inputTingkat').value = data.tingkat;
            document.getElementById('inputKeterangan').value = data.keterangan ?? '';
            document.getElementById('inputPengaturanId').value = data.pengaturan_id ?? '';
            sinkronKategori(data.siswa_ids || []);
            modalPrestasi.show();
        };
    </script>
@endpush
