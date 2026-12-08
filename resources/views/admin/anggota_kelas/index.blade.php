@extends('layouts.app')

@section('title', 'Pilih Kelas - Anggota Rombel')

@section('content')
    @php
        $itemsKelas = $kelas ?? ($daftarKelas ?? collect());

        // Ambil pemetaan Wali Kelas aktif agar langsung tampil di kartu & tabel
        $waliKelasMap =
            isset($pengaturanAktif) && $pengaturanAktif
                ? \App\Models\WaliKelas::with('guru')
                    ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->get()
                    ->keyBy('kelas_id')
                : collect();

        $rombelNormalized = $itemsKelas->map(function ($k) use ($waliKelasMap) {
            // Prioritaskan anggota_count sesuai query AnggotaKelasController
            $jml = $k->anggota_count ?? ($k->jumlah_siswa ?? ($k->anggota_kelas_count ?? 0));

            $tingkat = strtoupper(trim((string) ($k->angkatan ?? '')));
            if ($tingkat === '' && !empty($k->nama_kelas)) {
                if (preg_match('/^(XII|XI|X)\b/i', trim($k->nama_kelas), $m)) {
                    $tingkat = strtoupper($m[1]);
                }
            }

            $konsentrasi = $k->jurusan->konsentrasi_keahlian ?? '-';
            $program = $k->jurusan->program_keahlian ?? '';
            $waliNama = $k->wali_kelas_nama ?? ($waliKelasMap->get($k->kelas_id)?->guru?->nama_lengkap ?? null);

            return (object) [
                'kelas_id' => $k->kelas_id,
                'nama_kelas' => $k->nama_kelas,
                'tingkat' => $tingkat,
                'jurusan_id' => (string) ($k->jurusan_id ?? ''),
                'konsentrasi' => $konsentrasi,
                'program' => $program,
                'wali_nama' => $waliNama,
                'jumlah_siswa' => (int) $jml,
            ];
        });

        $daftarJurusanFilter = $rombelNormalized
            ->filter(fn($item) => $item->jurusan_id !== '' && $item->konsentrasi !== '-')
            ->pluck('konsentrasi', 'jurusan_id')
            ->unique()
            ->sort();

        $totalRombel = $rombelNormalized->count();
        $totalTerplotting = $rombelNormalized->sum('jumlah_siswa');
        $totalKosong = $rombelNormalized->where('jumlah_siswa', 0)->count();
    @endphp

    <div class="container-fluid py-3">
        <!-- Header Ringkas & Statistik Mini -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                        <i class="bi bi-calendar-check me-1"></i>
                        TA {{ $pengaturanAktif->tahun_ajaran ?? '-' }} ({{ $pengaturanAktif->semester ?? '-' }})
                    </span>
                    <span class="badge bg-light text-secondary border px-3 py-1">
                        {{ $totalRombel }} Rombel • {{ number_format($totalTerplotting, 0, ',', '.') }} Siswa Terplot
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-person-lines-fill text-primary me-2"></i>Plotting Anggota Rombel
                </h4>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if (\Illuminate\Support\Facades\Route::has('anggota-kelas.kenaikan'))
                    <a href="{{ route('anggota-kelas.kenaikan') }}"
                        class="btn btn-outline-primary btn-sm fw-semibold px-3 py-2">
                        <i class="bi bi-arrow-up-right-circle me-1"></i>Kenaikan Kelas
                    </a>
                @endif

                <!-- Switcher Tampilan Grid vs Tabel -->
                <div class="btn-group shadow-sm" role="group" aria-label="Mode Tampilan">
                    <button type="button" class="btn btn-sm btn-primary px-3 py-2" id="btnViewGrid"
                        title="Tampilan Kartu Ringkas">
                        <i class="bi bi-grid-fill me-1"></i>Grid
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary bg-white px-3 py-2" id="btnViewTable"
                        title="Tampilan Tabel Cepat">
                        <i class="bi bi-list-ul me-1"></i>Tabel
                    </button>
                </div>
            </div>
        </div>

        <!-- Bar Kontrol & Filter Dinamis -->
        <div class="card card-modern border-0 p-3 mb-4">
            <div class="row g-2 align-items-center">
                <!-- Pill Filter Tingkat -->
                <div class="col-12 col-xl-auto">
                    <div class="nav nav-pills gap-1 bg-light p-1 rounded-3" id="filterTingkatGroup">
                        <button type="button" class="nav-link active py-1 px-3 small fw-semibold" data-tingkat="ALL">
                            Semua <span class="opacity-75">({{ $totalRombel }})</span>
                        </button>
                        <button type="button" class="nav-link py-1 px-3 small fw-semibold" data-tingkat="X">
                            X <span class="opacity-75">({{ $rombelNormalized->where('tingkat', 'X')->count() }})</span>
                        </button>
                        <button type="button" class="nav-link py-1 px-3 small fw-semibold" data-tingkat="XI">
                            XI <span class="opacity-75">({{ $rombelNormalized->where('tingkat', 'XI')->count() }})</span>
                        </button>
                        <button type="button" class="nav-link py-1 px-3 small fw-semibold" data-tingkat="XII">
                            XII <span class="opacity-75">({{ $rombelNormalized->where('tingkat', 'XII')->count() }})</span>
                        </button>
                    </div>
                </div>

                <!-- Filter Jurusan -->
                <div class="col-12 col-md-4 col-xl-3">
                    <select id="filterJurusan" class="form-select form-select-sm">
                        <option value="">Semua Konsentrasi Keahlian</option>
                        @foreach ($daftarJurusanFilter as $jId => $jNama)
                            <option value="{{ $jId }}">{{ $jNama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status Isi -->
                <div class="col-6 col-md-3 col-xl-2">
                    <select id="filterStatus" class="form-select form-select-sm">
                        <option value="ALL">Semua Status</option>
                        <option value="FILLED">Terisi ({{ $totalRombel - $totalKosong }})</option>
                        <option value="EMPTY">Kosong / 0 ({{ $totalKosong }})</option>
                    </select>
                </div>

                <!-- Pencarian Instan -->
                <div class="col-6 col-md-5 col-xl">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" id="searchRombel" class="form-control border-start-0"
                            placeholder="Cari kelas atau wali kelas...">
                        <button type="button" id="btnResetFilter" class="btn btn-outline-secondary d-none"
                            title="Reset Filter">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Hasil Filter -->
        <div class="d-flex justify-content-between align-items-center mb-2 px-1 small text-muted">
            <span id="infoJumlahTampil">Menampilkan <strong>{{ $totalRombel }}</strong> dari
                <strong>{{ $totalRombel }}</strong> kelas</span>
            <span class="d-none d-sm-inline">Klik kartu kelas untuk mengelola anggota rombel</span>
        </div>

        <!-- MODE 1: TAMPILAN GRID KARTU RINGKAS -->
        <div class="row g-3" id="containerViewGrid">
            @foreach ($rombelNormalized as $item)
                @php
                    $isKosong = $item->jumlah_siswa === 0;
                    $tingkatColor = match ($item->tingkat) {
                        'X' => 'primary',
                        'XI' => 'success',
                        'XII' => 'warning',
                        default => 'secondary',
                    };
                @endphp
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 rombel-item" data-tingkat="{{ $item->tingkat }}"
                    data-jurusan="{{ $item->jurusan_id }}" data-status="{{ $isKosong ? 'EMPTY' : 'FILLED' }}"
                    data-search="{{ strtolower($item->nama_kelas . ' ' . $item->konsentrasi . ' ' . ($item->wali_nama ?? '')) }}">
                    <a href="{{ route('anggota-kelas.manage', $item->kelas_id) }}"
                        class="card card-modern border-0 h-100 text-decoration-none rombel-card-link">
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="fw-bold fs-6 text-dark">{{ $item->nama_kelas }}</span>
                                    <span
                                        class="badge rounded-pill {{ $isKosong ? 'bg-secondary-subtle text-secondary' : 'bg-success-subtle text-success' }} px-2 py-1">
                                        <i class="bi bi-people-fill me-1"></i>{{ $item->jumlah_siswa }} Siswa
                                    </span>
                                </div>

                                <div class="small text-muted text-truncate mb-2" title="{{ $item->konsentrasi }}">
                                    <span
                                        class="badge bg-{{ $tingkatColor }}-subtle text-{{ $tingkatColor === 'warning' ? 'warning-emphasis' : $tingkatColor }} me-1">
                                        {{ $item->tingkat ?: '-' }}
                                    </span>
                                    {{ $item->konsentrasi }}
                                </div>
                            </div>

                            <div class="pt-2 mt-1 border-top d-flex justify-content-between align-items-center small">
                                <span class="text-muted text-truncate" style="max-width: 72%;">
                                    @if ($item->wali_nama)
                                        <i class="bi bi-person-check me-1 text-primary"></i>{{ $item->wali_nama }}
                                    @else
                                        <i class="bi bi-person-dash me-1"></i>Belum ada wali
                                    @endif
                                </span>
                                <span class="text-primary fw-semibold d-inline-flex align-items-center">
                                    Kelola <i class="bi bi-chevron-right ms-1"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <!-- MODE 2: TAMPILAN TABEL CEPAT -->
        <div class="card card-modern border-0 d-none" id="containerViewTable">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" width="55">No</th>
                            <th width="90">Tingkat</th>
                            <th>Nama Kelas</th>
                            <th>Konsentrasi Keahlian</th>
                            <th>Wali Kelas</th>
                            <th class="text-center" width="130">Anggota</th>
                            <th class="text-end pe-4" width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rombelNormalized as $idx => $item)
                            @php
                                $isKosong = $item->jumlah_siswa === 0;
                            @endphp
                            <tr class="rombel-row" data-tingkat="{{ $item->tingkat }}"
                                data-jurusan="{{ $item->jurusan_id }}"
                                data-status="{{ $isKosong ? 'EMPTY' : 'FILLED' }}"
                                data-search="{{ strtolower($item->nama_kelas . ' ' . $item->konsentrasi . ' ' . ($item->wali_nama ?? '')) }}">
                                <td class="ps-4 text-muted row-number">{{ $idx + 1 }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $item->tingkat ?: '-' }}</span>
                                </td>
                                <td class="fw-bold text-dark">{{ $item->nama_kelas }}</td>
                                <td class="text-muted small">{{ $item->konsentrasi }}</td>
                                <td class="small">
                                    @if ($item->wali_nama)
                                        <span class="text-dark">{{ $item->wali_nama }}</span>
                                    @else
                                        <span class="text-muted fst-italic">Belum ditetapkan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span
                                        class="badge rounded-pill {{ $isKosong ? 'bg-secondary-subtle text-secondary' : 'bg-success-subtle text-success' }} px-3 py-1">
                                        {{ $item->jumlah_siswa }} Siswa
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('anggota-kelas.manage', $item->kelas_id) }}"
                                        class="btn btn-sm btn-primary px-3">
                                        Kelola <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pesan Kosong Saat Filter Tidak Cocok -->
        <div class="card card-modern border-0 p-5 text-center d-none" id="emptyFilterState">
            <div class="text-muted mb-2"><i class="bi bi-search fs-2"></i></div>
            <h6 class="fw-bold text-dark mb-1">Kelas tidak ditemukan</h6>
            <p class="text-muted small mb-3">Tidak ada rombongan belajar yang sesuai dengan kata kunci atau filter yang
                dipilih.</p>
            <div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnResetEmpty">Reset Semua
                    Filter</button>
            </div>
        </div>
    </div>

    <style>
        .rombel-card-link {
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            border: 1px solid rgba(0, 0, 0, 0.05) !important;
        }

        .rombel-card-link:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08) !important;
            border-color: rgba(37, 99, 235, 0.35) !important;
        }

        #filterTingkatGroup .nav-link {
            color: #64748b;
            border-radius: 0.5rem;
        }

        #filterTingkatGroup .nav-link.active {
            background-color: #2563eb;
            color: #ffffff;
        }
    </style>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const totalRombel = {{ $totalRombel }};
            let selectedTingkat = 'ALL';

            const tingkatButtons = document.querySelectorAll('#filterTingkatGroup .nav-link');
            const filterJurusan = document.getElementById('filterJurusan');
            const filterStatus = document.getElementById('filterStatus');
            const searchInput = document.getElementById('searchRombel');
            const btnReset = document.getElementById('btnResetFilter');
            const btnResetEmpty = document.getElementById('btnResetEmpty');
            const infoJumlah = document.getElementById('infoJumlahTampil');
            const emptyState = document.getElementById('emptyFilterState');

            const gridItems = document.querySelectorAll('.rombel-item');
            const tableRows = document.querySelectorAll('.rombel-row');

            const btnViewGrid = document.getElementById('btnViewGrid');
            const btnViewTable = document.getElementById('btnViewTable');
            const containerGrid = document.getElementById('containerViewGrid');
            const containerTable = document.getElementById('containerViewTable');

            function setViewMode(mode) {
                if (mode === 'table') {
                    containerGrid.classList.add('d-none');
                    containerTable.classList.remove('d-none');
                    btnViewTable.className = 'btn btn-sm btn-primary px-3 py-2';
                    btnViewGrid.className = 'btn btn-sm btn-outline-secondary bg-white px-3 py-2';
                } else {
                    containerTable.classList.add('d-none');
                    containerGrid.classList.remove('d-none');
                    btnViewGrid.className = 'btn btn-sm btn-primary px-3 py-2';
                    btnViewTable.className = 'btn btn-sm btn-outline-secondary bg-white px-3 py-2';
                }
                localStorage.setItem('rombel_view_mode', mode);
            }

            const savedMode = localStorage.getItem('rombel_view_mode');
            if (savedMode === 'table') {
                setViewMode('table');
            }

            btnViewGrid.addEventListener('click', () => setViewMode('grid'));
            btnViewTable.addEventListener('click', () => setViewMode('table'));

            function applyFilters() {
                const jurusanVal = filterJurusan.value;
                const statusVal = filterStatus.value;
                const keyword = searchInput.value.trim().toLowerCase();

                const hasActiveFilter = selectedTingkat !== 'ALL' || jurusanVal !== '' || statusVal !== 'ALL' ||
                    keyword !== '';
                btnReset.classList.toggle('d-none', !hasActiveFilter);

                let visibleCount = 0;

                gridItems.forEach((el) => {
                    const matchTingkat = selectedTingkat === 'ALL' || el.dataset.tingkat ===
                    selectedTingkat;
                    const matchJurusan = jurusanVal === '' || el.dataset.jurusan === jurusanVal;
                    const matchStatus = statusVal === 'ALL' || el.dataset.status === statusVal;
                    const matchSearch = keyword === '' || el.dataset.search.includes(keyword);

                    const isMatch = matchTingkat && matchJurusan && matchStatus && matchSearch;
                    el.classList.toggle('d-none', !isMatch);
                    if (isMatch) visibleCount++;
                });

                let rowIdx = 1;
                tableRows.forEach((row) => {
                    const matchTingkat = selectedTingkat === 'ALL' || row.dataset.tingkat ===
                        selectedTingkat;
                    const matchJurusan = jurusanVal === '' || row.dataset.jurusan === jurusanVal;
                    const matchStatus = statusVal === 'ALL' || row.dataset.status === statusVal;
                    const matchSearch = keyword === '' || row.dataset.search.includes(keyword);

                    const isMatch = matchTingkat && matchJurusan && matchStatus && matchSearch;
                    row.classList.toggle('d-none', !isMatch);
                    if (isMatch) {
                        const numCell = row.querySelector('.row-number');
                        if (numCell) numCell.textContent = rowIdx++;
                    }
                });

                infoJumlah.innerHTML =
                    `Menampilkan <strong>${visibleCount}</strong> dari <strong>${totalRombel}</strong> kelas`;
                emptyState.classList.toggle('d-none', visibleCount > 0);
            }

            tingkatButtons.forEach((btn) => {
                btn.addEventListener('click', function() {
                    tingkatButtons.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    selectedTingkat = this.dataset.tingkat;
                    applyFilters();
                });
            });

            filterJurusan.addEventListener('change', applyFilters);
            filterStatus.addEventListener('change', applyFilters);
            searchInput.addEventListener('input', applyFilters);

            function resetAll() {
                selectedTingkat = 'ALL';
                tingkatButtons.forEach(b => b.classList.toggle('active', b.dataset.tingkat === 'ALL'));
                filterJurusan.value = '';
                filterStatus.value = 'ALL';
                searchInput.value = '';
                applyFilters();
            }

            btnReset.addEventListener('click', resetAll);
            btnResetEmpty.addEventListener('click', resetAll);
        });
    </script>
@endpush
