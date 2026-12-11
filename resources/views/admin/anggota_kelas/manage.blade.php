@extends('layouts.app')

@section('title', 'Kelola Anggota Kelas: ' . ($kelas->nama_kelas ?? ''))

@section('content')
    @php
        $daftarAnggota = $anggotaTerdaftar ?? ($anggotaKelas ?? ($anggota ?? collect()));
        $totalSiswa = $daftarAnggota->count();
        $totalLaki = $daftarAnggota->filter(fn($item) => ($item->siswa->jenis_kelamin ?? '') === 'L')->count();
        $totalPerempuan = $daftarAnggota->filter(fn($item) => ($item->siswa->jenis_kelamin ?? '') === 'P')->count();
    @endphp

    <div class="container-fluid py-3">
        <!-- Header Banner Biru -->
        <div class="card card-modern p-4 mb-4 border-0 bg-primary text-white">
            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <a href="{{ route('anggota-kelas.index') }}"
                            class="btn btn-sm btn-light text-primary fw-semibold px-3">
                            <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Kelas
                        </a>
                        <span class="badge bg-white text-primary fw-semibold px-3 py-2">
                            <i class="bi bi-calendar-check me-1"></i>TA {{ $pengaturanAktif->tahun_ajaran ?? '-' }}
                            ({{ $pengaturanAktif->semester ?? '-' }})
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1">Anggota Kelas {{ $kelas->nama_kelas }}</h4>
                    <p class="mb-0 opacity-75 small">
                        {{ $kelas->jurusan->konsentrasi_keahlian ?? 'Kompetensi Keahlian' }} — Kelola anggota rombel dan
                        biodata peserta didik.
                    </p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <!-- Statistik Mini -->
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Total Siswa</div>
                        <div class="fw-bold fs-5">{{ $totalSiswa }}</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Laki-laki</div>
                        <div class="fw-bold fs-5">{{ $totalLaki }}</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Perempuan</div>
                        <div class="fw-bold fs-5">{{ $totalPerempuan }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifikasi Sukses / Error -->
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

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Terjadi kesalahan
                    validasi:</div>
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Card Tabel Daftar Siswa -->
        <div class="card card-modern border-0">

            <!-- Bar Pencarian, Filter Instan & Tombol Tambah Siswa -->
            <div class="card-header bg-white py-3 border-bottom row g-2 align-items-left">
                <div class="col-12 col-md-auto ms-md-auto d-flex flex-wrap gap-2">
                    <a href="{{ route('anggota-kelas.export', $kelas->kelas_id) }}"
                        class="btn btn-outline-success fw-semibold px-3 shadow-sm">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i>Export Excel
                    </a>
                    <button type="button" class="btn btn-success fw-semibold px-3 shadow-sm" data-bs-toggle="modal"
                        data-bs-target="#modalTambahSiswa">
                        <i class="bi bi-person-plus-fill me-1"></i>Tambah Siswa ke Kelas
                    </button>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-search text-muted"></i>
                            </span>
                            <input type="text" id="searchAnggota" class="form-control border-start-0"
                                placeholder="Cari nama siswa, NIS, atau NISN...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="filterJenisKelamin" class="form-select">
                            <option value="">Semua Jenis Kelamin</option>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-auto">
                        <select name="agama" id="filterAgama" class="form-select">
                            <option value="">Semua Agama</option>
                            @foreach (['Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $agm)
                                <option value="{{ $agm }}" {{ request('agama') === $agm ? 'selected' : '' }}>
                                    {{ $agm }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-auto d-flex gap-2">
                        <button type="button" id="btnFilterAnggota" class="btn btn-primary px-3">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <button type="button" id="btnResetAnggota" class="btn btn-outline-secondary d-none">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" width="55">No</th>
                            <th width="160">NIS / NISN</th>
                            <th>Nama Lengkap</th>
                            <th class="text-center" width="80">L/P</th>
                            <th width="130">Agama</th>
                            <th class="text-center" width="140">Status Akhir</th>
                            <th class="text-center pe-4" width="170">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyAnggotaKelas">
                        @forelse($daftarAnggota as $index => $ak)
                            @php
                                $siswa = $ak->siswa;
                                $statusAkhir = strtoupper(
                                    trim((string) ($ak->status_akhir ?? ($ak->status ?? 'PROSES'))),
                                );
                                $statusBadge = match ($statusAkhir) {
                                    'NAIK', 'LULUS' => 'bg-success-subtle text-success border-success-subtle',
                                    'TINGGAL',
                                    'TIDAK LULUS',
                                    'KELUAR'
                                        => 'bg-danger-subtle text-danger border-danger-subtle',
                                    default => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                };
                            @endphp
                            @if ($siswa)
                                <tr class="anggota-row" data-jk="{{ $siswa->jenis_kelamin }}"
                                    data-agama="{{ strtolower(trim((string) ($siswa->agama ?? ''))) }}"
                                    data-search="{{ strtolower(($siswa->nama_lengkap ?? '') . ' ' . ($siswa->nis ?? '') . ' ' . ($siswa->nisn ?? '')) }}">
                                    <td class="ps-4 text-muted row-number">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $siswa->nis ?? '-' }}</div>
                                        <div class="small text-muted">NISN: {{ $siswa->nisn ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $siswa->nama_lengkap }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if ($siswa->jenis_kelamin === 'L')
                                            <span
                                                class="badge bg-primary-subtle text-primary border border-primary-subtle">L</span>
                                        @else
                                            <span
                                                class="badge bg-danger-subtle text-danger border border-danger-subtle">P</span>
                                        @endif
                                    </td>
                                    <td>{{ $siswa->agama ?? '-' }}</td>
                                    <td class="text-center">
                                        <span
                                            class="badge border {{ $statusBadge }} px-2.5 py-1 fw-semibold text-uppercase">
                                            {{ $statusAkhir }}
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <!-- Tombol Edit Data Siswa -->
                                            <button type="button"
                                                class="btn btn-sm btn-warning text-dark fw-semibold btn-edit-siswa"
                                                title="Edit Biodata Siswa" data-bs-toggle="modal"
                                                data-bs-target="#modalEditSiswa"
                                                data-url="{{ route('anggota-kelas.siswa.update', $siswa->id) }}"
                                                data-nis="{{ $siswa->nis }}" data-nisn="{{ $siswa->nisn }}"
                                                data-nama="{{ $siswa->nama_lengkap }}"
                                                data-jk="{{ $siswa->jenis_kelamin }}" data-agama="{{ $siswa->agama }}"
                                                data-tempat="{{ $siswa->tempat_lahir ?? '' }}"
                                                data-tanggal="{{ !empty($siswa->tanggal_lahir) ? \Carbon\Carbon\parse($siswa->tanggal_lahir)->format('Y-m-d') : '' }}"
                                                data-alamat="{{ $siswa->alamat ?? '' }}"
                                                data-hp="{{ $siswa->no_hp ?? '' }}"
                                                data-ayah="{{ $siswa->nama_ayah ?? '' }}"
                                                data-ibu="{{ $siswa->nama_ibu ?? '' }}">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </button>

                                            <!-- Tombol Keluarkan dari Rombel -->
                                            <form id="form-hapus-{{ $ak->id }}"
                                                action="{{ route('anggota-kelas.destroy', $ak->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    title="Keluarkan dari Kelas"
                                                    onclick="hapusAnggotaKelas('form-hapus-{{ $ak->id }}', '{{ addslashes($siswa->nama_lengkap) }}')">
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                    Belum ada siswa yang terdaftar di kelas ini.<br>
                                    Klik tombol <strong>Tambah Siswa ke Kelas</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center small text-muted">
                <span id="infoJumlahAnggota">Menampilkan <strong>{{ $totalSiswa }}</strong> siswa di kelas
                    <strong>{{ $kelas->nama_kelas }}</strong></span>
                <span>Klik ikon <i class="bi bi-person-x text-danger"></i> untuk mengeluarkan siswa dari rombel</span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL PENCARIAN & CENTANG SISWA MASSAL                                    -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('anggota-kelas.store', $kelas->kelas_id) }}" method="POST"
                class="modal-content border-0 shadow-lg">
                @csrf
                <div class="modal-header bg-success text-white py-3 px-4">
                    <h6 class="modal-title fw-bold"><i class="bi bi-person-check-fill me-2"></i>Pilih Siswa untuk Kelas
                        {{ $kelas->nama_kelas }}</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-light">
                    <!-- Kotak Pencarian Live -->
                    <div class="p-3 bg-white border-bottom position-sticky top-0 z-1">
                        <input type="text" id="searchInput" class="form-control form-control-lg bg-light"
                            placeholder="Ketik Nama, NIS, atau NISN untuk mencari...">
                        <div class="small text-muted mt-2 d-flex justify-content-between">
                            <span>Tersedia: <strong
                                    id="countTersedia">{{ ($siswaTersedia ?? collect())->count() }}</strong>
                                Siswa (Belum masuk kelas manapun)</span>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="checkAll">
                                <label class="form-check-label" style="cursor:pointer;" for="checkAll">Pilih Semua
                                    Tampil</label>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Checkbox Siswa -->
                    <div class="list-group list-group-flush" id="siswaList">
                        @forelse($siswaTersedia ?? collect() as $siswa)
                            <label class="list-group-item list-group-item-action d-flex align-items-center py-3 siswa-item"
                                style="cursor: pointer;">
                                <input class="form-check-input fs-5 me-3 siswa-checkbox" type="checkbox"
                                    name="siswa_ids[]" value="{{ $siswa->id }}">
                                <div class="flex-grow-1 search-text">
                                    <div class="fw-bold text-dark mb-1">{{ $siswa->nama_lengkap }}
                                        ({{ $siswa->jenis_kelamin }})
                                    </div>
                                    <div class="small text-muted">NIS: {{ $siswa->nis ?? '-' }} | NISN:
                                        {{ $siswa->nisn ?? '-' }}</div>
                                </div>
                            </label>
                        @empty
                            <div class="p-5 text-center text-muted">
                                Semua siswa aktif sudah masuk ke kelas pada Tahun Ajaran ini.
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="modal-footer bg-white py-3">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm">Simpan Pilihan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT BIODATA SISWA                                                  -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalEditSiswa" tabindex="-1" aria-labelledby="modalEditSiswaLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form id="formEditSiswa" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold" id="modalEditSiswaLabel">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Biodata Siswa
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NIS <span class="text-danger">*</span></label>
                                <input type="text" name="nis" id="edit_nis" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NISN</label>
                                <input type="text" name="nisn" id="edit_nisn" class="form-control">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Nama Lengkap <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Jenis Kelamin <span
                                        class="text-danger">*</span></label>
                                <select name="jenis_kelamin" id="edit_jk" class="form-select" required>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Agama</label>
                                <select name="agama" id="edit_agama" class="form-select">
                                    <option value="">-- Pilih Agama --</option>
                                    <option value="Islam">Islam</option>
                                    <option value="Protestan">Protestan</option>
                                    <option value="Katolik">Katolik</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Buddha">Buddha</option>
                                    <option value="Konghucu">Konghucu</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="edit_tempat" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="edit_tanggal" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                                <input type="text" name="no_hp" id="edit_hp" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nama Ayah</label>
                                <input type="text" name="nama_ayah" id="edit_ayah" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nama Ibu</label>
                                <input type="text" name="nama_ibu" id="edit_ibu" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Alamat Lengkap</label>
                                <textarea name="alamat" id="edit_alamat" rows="2" class="form-control"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function hapusAnggotaKelas(formId, namaSiswa) {
            if (typeof konfirmasiHapus === 'function') {
                konfirmasiHapus(formId, 'Keluarkan ' + namaSiswa + ' dari kelas?');
            } else if (confirm('Keluarkan ' + namaSiswa + ' dari kelas?')) {
                document.getElementById(formId).submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Isi data modal Edit Biodata Siswa
            const formEdit = document.getElementById('formEditSiswa');
            document.querySelectorAll('.btn-edit-siswa').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    formEdit.action = this.dataset.url;
                    document.getElementById('edit_nis').value = this.dataset.nis || '';
                    document.getElementById('edit_nisn').value = this.dataset.nisn || '';
                    document.getElementById('edit_nama').value = this.dataset.nama || '';
                    document.getElementById('edit_jk').value = this.dataset.jk || 'L';
                    document.getElementById('edit_agama').value = this.dataset.agama || '';
                    document.getElementById('edit_tempat').value = this.dataset.tempat || '';
                    document.getElementById('edit_tanggal').value = this.dataset.tanggal || '';
                    document.getElementById('edit_hp').value = this.dataset.hp || '';
                    document.getElementById('edit_ayah').value = this.dataset.ayah || '';
                    document.getElementById('edit_ibu').value = this.dataset.ibu || '';
                    document.getElementById('edit_alamat').value = this.dataset.alamat || '';
                });
            });

            // 2. Pencarian, Filter Jenis Kelamin & Filter Agama Instan di Tabel Utama
            const searchAnggota = document.getElementById('searchAnggota');
            const filterJk = document.getElementById('filterJenisKelamin');
            const filterAgama = document.getElementById('filterAgama');
            const btnFilter = document.getElementById('btnFilterAnggota');
            const btnReset = document.getElementById('btnResetAnggota');
            const rows = document.querySelectorAll('.anggota-row');
            const infoJumlah = document.getElementById('infoJumlahAnggota');
            const namaKelas = @json($kelas->nama_kelas ?? '');

            function filterTable() {
                const keyword = searchAnggota.value.trim().toLowerCase();
                const jkVal = filterJk.value;
                const agamaVal = filterAgama ? filterAgama.value.trim().toLowerCase() : '';
                let visible = 0;

                rows.forEach(function(row) {
                    const rowAgama = (row.dataset.agama || '').trim().toLowerCase();
                    const matchSearch = keyword === '' || row.dataset.search.includes(keyword);
                    const matchJk = jkVal === '' || row.dataset.jk === jkVal;
                    const matchAgama = agamaVal === ''
                        || rowAgama === agamaVal
                        || (agamaVal === 'protestan' && rowAgama === 'kristen');
                    const show = matchSearch && matchJk && matchAgama;

                    row.classList.toggle('d-none', !show);
                    if (show) {
                        visible++;
                        const numCell = row.querySelector('.row-number');
                        if (numCell) numCell.textContent = visible;
                    }
                });

                btnReset.classList.toggle('d-none', keyword === '' && jkVal === '' && agamaVal === '');
                if (infoJumlah) {
                    infoJumlah.innerHTML =
                        `Menampilkan <strong>${visible}</strong> siswa di kelas <strong>${namaKelas}</strong>`;
                }
            }

            if (searchAnggota) searchAnggota.addEventListener('input', filterTable);
            if (filterJk) filterJk.addEventListener('change', filterTable);
            if (filterAgama) filterAgama.addEventListener('change', filterTable);
            if (btnFilter) btnFilter.addEventListener('click', filterTable);
            if (btnReset) {
                btnReset.addEventListener('click', function() {
                    searchAnggota.value = '';
                    filterJk.value = '';
                    if (filterAgama) filterAgama.value = '';
                    filterTable();
                });
            }

            // 3. Live Search & Pilih Semua di Modal Tambah Siswa
            const searchInputModal = document.getElementById('searchInput');
            const itemsModal = document.querySelectorAll('.siswa-item');
            const checkAllModal = document.getElementById('checkAll');

            if (searchInputModal) {
                searchInputModal.addEventListener('input', function(e) {
                    const term = e.target.value.toLowerCase();
                    let tampilCount = 0;

                    itemsModal.forEach(item => {
                        const text = item.querySelector('.search-text').textContent.toLowerCase();
                        if (text.includes(term)) {
                            item.classList.remove('d-none');
                            item.classList.add('d-flex');
                            tampilCount++;
                        } else {
                            item.classList.remove('d-flex');
                            item.classList.add('d-none');
                        }
                    });

                    const labelTersedia = document.getElementById('countTersedia');
                    if (labelTersedia) labelTersedia.innerText = tampilCount;
                });
            }

            if (checkAllModal) {
                checkAllModal.addEventListener('change', function(e) {
                    const isChecked = e.target.checked;
                    itemsModal.forEach(item => {
                        if (!item.classList.contains('d-none')) {
                            item.querySelector('.siswa-checkbox').checked = isChecked;
                        }
                    });
                });
            }
        });
    </script>
@endpush