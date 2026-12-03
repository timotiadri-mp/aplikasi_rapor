@extends('layouts.app')

@section('title', 'Manajemen Data Kelas')

@section('content')
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-door-open-fill text-primary me-2"></i>Data Rombongan Belajar (Kelas)
            </h4>
            <p class="text-muted small mb-0">Kelola daftar kelas dan pemetaan Konsentrasi Keahlian (Jurusan) untuk penilaian
                rapor siswa.</p>
        </div>
        <div class="d-flex gap-2">
            @if ($jurusans->isEmpty())
                <a href="{{ route('jurusan.index') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold shadow-sm">
                    <i class="bi bi-diagram-3 me-1"></i> + Isi Data Jurusan Dulu
                </a>
            @endif
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()"
                {{ $jurusans->isEmpty() ? 'disabled' : '' }}>
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Kelas Baru
            </button>
        </div>
    </div>

    <!-- Peringatan jika tabel Jurusan masih kosong -->
    @if ($jurusans->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
            <div class="small">
                <strong>Perhatian:</strong> Data Jurusan masih kosong. Karena setiap Kelas wajib terhubung dengan Jurusan,
                silakan tambahkan data pada menu <a href="{{ route('jurusan.index') }}" class="fw-bold text-dark">Data
                    Jurusan</a> terlebih dahulu.
            </div>
        </div>
    @endif

    <!-- Ringkasan Statistik Kelas -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Rombongan Belajar</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $kelas->total() }} Kelas</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Jurusan Terpakai</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $jurusans->count() }} Jurusan</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-check2-all"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Status Kurikulum</div>
                        <h6 class="fw-bold mb-0 text-dark">Aktif (TA 2026/2027)</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Ringkasan & Chart Kelas per Tingkat -->
    <div class="row g-3 mb-4">
        <!-- Kolom Kiri: Kartu Statistik Ringkas -->
        <div class="col-12 col-lg-5">
            <div class="row g-3 h-100">
                
                <div class="col-6">
                    <div class="card card-modern border-0 shadow-sm p-3 h-100 border-start border-primary border-4">
                        <div class="text-primary small fw-semibold">Tingkat X</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ $statistikAngkatan['X'] }} <span
                                class="fs-6 fw-normal text-muted">Kelas</span></h4>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card card-modern border-0 shadow-sm p-3 h-100 border-start border-warning border-4">
                        <div class="text-warning-emphasis small fw-semibold">Tingkat XI</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ $statistikAngkatan['XI'] }} <span
                                class="fs-6 fw-normal text-muted">Kelas</span></h4>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card card-modern border-0 shadow-sm p-3 h-100 border-start border-success border-4">
                        <div class="text-success small fw-semibold">Tingkat XII</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ $statistikAngkatan['XII'] }} <span
                                class="fs-6 fw-normal text-muted">Kelas</span></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Grafik Batang (Chart.js) -->
        <div class="col-12 col-lg-7">
            <div class="card card-modern border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0 small">
                        <i class="bi bi-bar-chart-fill text-primary me-1"></i> Distribusi Kelas per Tingkat (X, XI, XII)
                    </h6>
                </div>
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="w-100" style="height: 180px;">
                        <canvas id="chartKelasTingkat"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Tabel Daftar Kelas -->
    <div class="card card-modern border-0 shadow-sm">
        <!-- KONTROL ATAS TABEL: DROPDOWN LIMIT & INFO DATA -->
        <div class="card-header bg-white border-bottom py-3">
            <form action="{{ route('kelas.index') }}" method="GET"
                class="row g-2 align-items-center justify-content-between">
                <!-- Limit Tampil Data -->
                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <label for="perPage" class="small text-muted mb-0">Tampilkan:</label>
                    <select name="perPage" id="perPage" class="form-select form-select-sm" style="width: 75px;"
                        onchange="this.form.submit()">
                        @foreach ([5, 10, 20, 50, 100] as $limit)
                            <option value="{{ $limit }}" {{ $perPage == $limit ? 'selected' : '' }}>
                                {{ $limit }}</option>
                        @endforeach
                    </select>
                    <span class="small text-muted mb-0">data</span>
                </div>

                <!-- Filter & Pencarian -->
                <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                    <!-- Filter Angkatan -->
                    <select name="angkatan" class="form-select form-select-sm" style="width: 145px;"
                        onchange="this.form.submit()">
                        <option value="">Semua Angkatan</option>
                        <option value="X" {{ ($angkatan ?? '') == 'X' ? 'selected' : '' }}>Kelas X</option>
                        <option value="XI" {{ ($angkatan ?? '') == 'XI' ? 'selected' : '' }}>Kelas XI</option>
                        <option value="XII" {{ ($angkatan ?? '') == 'XII' ? 'selected' : '' }}>Kelas XII</option>
                    </select>

                    <!-- Filter Jurusan -->
                    <select name="jurusan_id" class="form-select form-select-sm" style="width: 200px;"
                        onchange="this.form.submit()">
                        <option value="">Semua Jurusan</option>
                        @foreach ($jurusans as $j)
                            <option value="{{ $j->jurusan_id }}"
                                {{ ($jurusan_id ?? '') == $j->jurusan_id ? 'selected' : '' }}>
                                {{ $j->konsentrasi_keahlian }}
                            </option>
                        @endforeach
                    </select>

                    <!-- Input Pencarian -->
                    <div class="input-group input-group-sm" style="width: 230px;">
                        <input type="text" name="search" class="form-control" value="{{ $search ?? '' }}"
                            placeholder="Cari nama kelas...">
                        <button class="btn btn-primary" type="submit" title="Cari">
                            <i class="bi bi-search"></i>
                        </button>
                        @if ($search || $angkatan || $jurusan_id)
                            <a href="{{ route('kelas.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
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
                            <th class="ps-4 py-3" style="width: 60px;">No</th>
                            <th class="py-3">Nama Kelas</th>
                            <th class="text-center py-3">Tingkat / Angkatan</th>
                            <th class="py-3">Konsentrasi Keahlian (Jurusan)</th>
                            <th class="py-3">Program & Bidang Keahlian</th>
                            <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($kelas as $index => $item)
                            <tr>
                                <!-- Nomor urut otomatis berlanjut antar halaman (Pagination friendly) -->
                                <td class="ps-4 fw-semibold text-muted">{{ $kelas->firstItem() + $index }}</td>
                                <td class="py-3">
                                    <span class="badge bg-primary fs-6 px-3 py-2 shadow-sm">
                                        <i class="bi bi-door-open me-1"></i>{{ $item->nama_kelas }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $badgeAngkatan = match ($item->angkatan) {
                                            'X' => 'bg-primary-subtle text-primary border-primary',
                                            'XI' => 'bg-warning-subtle text-warning-emphasis border-warning',
                                            'XII' => 'bg-success-subtle text-success border-success',
                                            default => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <span
                                        class="badge {{ $badgeAngkatan }} border border-opacity-25 px-3 py-1 rounded-pill fw-bold">
                                        Tingkat {{ $item->angkatan }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-6">{{ $item->jurusan->konsentrasi_keahlian ?? '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium text-secondary">{{ $item->jurusan->program_keahlian ?? '-' }}
                                    </div>
                                    <span class="badge bg-light text-muted border mt-1">
                                        {{ $item->jurusan->bidang_keahlian ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        <button type="button" class="btn btn-light border text-primary"
                                            onclick='bukaModalEdit(@json($item))' title="Edit Kelas">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-{{ $item->kelas_id }}"
                                            action="{{ route('kelas.destroy', $item->kelas_id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->kelas_id }}', 'Kelas {{ addslashes($item->nama_kelas) }}')"
                                                title="Hapus Kelas">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-door-closed fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data Rombongan Belajar (Kelas). Silakan klik tombol <strong>Tambah Kelas
                                        Baru</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KONTROL BAWAH TABEL: NOMOR HALAMAN / PAGINATION -->
        @if ($kelas->hasPages())
            <div
                class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Halaman <strong>{{ $kelas->currentPage() }}</strong> dari <strong>{{ $kelas->lastPage() }}</strong>
                </div>
                <div>
                    {{ $kelas->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT KELAS                                            -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormKelas" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formKelas" action="{{ route('kelas.store') }}" method="POST"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-door-open-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalKelas">Tambah Kelas Baru</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-3 p-md-4">
                            <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                <i class="bi bi-info-circle-fill me-2"></i>Identitas Rombongan Belajar
                            </h6>

                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <select name="jurusan_id" id="jurusan_id"
                                            class="form-select @error('jurusan_id') is-invalid @enderror" required>
                                            <option value="">-- Pilih Konsentrasi Keahlian --</option>
                                            @foreach ($jurusans as $jurusan)
                                                <option value="{{ $jurusan->jurusan_id }}"
                                                    {{ old('jurusan_id') == $jurusan->jurusan_id ? 'selected' : '' }}>
                                                    {{ $jurusan->konsentrasi_keahlian }}
                                                    ({{ $jurusan->program_keahlian }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="jurusan_id">Konsentrasi Keahlian (Jurusan) <span
                                                class="text-danger">*</span></label>
                                    </div>
                                </div>
                                <!-- Pilihan Angkatan (X, XI, XII) -->
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-muted mb-2">Tingkat <span
                                            class="text-danger">*</span></label>
                                    <div class="row g-2">
                                        <div class="col-4">
                                            <input type="radio" class="btn-check" name="angkatan" id="angkX"
                                                value="X" checked>
                                            <label class="btn btn-outline-primary w-100 btn-sm py-2 fw-bold"
                                                for="angkX">Kelas X</label>
                                        </div>
                                        <div class="col-4">
                                            <input type="radio" class="btn-check" name="angkatan" id="angkXI"
                                                value="XI">
                                            <label class="btn btn-outline-warning w-100 btn-sm py-2 fw-bold"
                                                for="angkXI">Kelas XI</label>
                                        </div>
                                        <div class="col-4">
                                            <input type="radio" class="btn-check" name="angkatan" id="angkXII"
                                                value="XII">
                                            <label class="btn btn-outline-success w-100 btn-sm py-2 fw-bold"
                                                for="angkXII">Kelas XII</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" name="nama_kelas" id="nama_kelas"
                                            class="form-control text-uppercase @error('nama_kelas') is-invalid @enderror"
                                            value="{{ old('nama_kelas') }}" placeholder="Contoh: X PPLG 1"
                                            maxlength="50" required>
                                        <label for="nama_kelas">Nama Kelas / Rombel <span
                                                class="text-danger">*</span></label>
                                    </div>
                                    <div class="form-text small">
                                        Format: <strong>Tingkat + Singkatan Jurusan + Nomor</strong> (Contoh: <strong>X PPLG
                                            1</strong>).
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Simpan Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const modalKelasEl = document.getElementById('modalFormKelas');
        const modalKelas = new bootstrap.Modal(modalKelasEl);
        const formKelas = document.getElementById('formKelas');

        // Fungsi Mengubah Jumlah Baris per Halaman
        window.gantiPerPage = function(limit) {
            let url = new URL(window.location.href);
            url.searchParams.set('perPage', limit);
            url.searchParams.delete('page'); // Reset ke halaman 1 saat limit diubah
            window.location.href = url.toString();
        };

        window.bukaModalTambah = function() {
            formKelas.reset();
            formKelas.action = "{{ route('kelas.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalKelas').innerText = "Tambah Rombongan Belajar (Kelas) Baru";
            document.getElementById('angkX').checked = true; // Set default angkatan ke X
            modalKelas.show();
        };

        window.bukaModalEdit = function(data) {
            formKelas.reset();
            formKelas.action = "{{ url('kelas') }}/" + data.kelas_id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalKelas').innerText = "Edit Kelas: " + data.nama_kelas;
            if (data.angkatan === 'X') document.getElementById('angkX').checked = true;
            else if (data.angkatan === 'XI') document.getElementById('angkXI').checked = true;
            else if (data.angkatan === 'XII') document.getElementById('angkXII').checked = true;
            document.getElementById('nama_kelas').value = data.nama_kelas;
            document.getElementById('jurusan_id').value = data.jurusan_id;

            modalKelas.show();
        };

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal!',
                html: `<div class="text-start small"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
                confirmButtonColor: '#2563eb'
            });
        @endif
        // Inisialisasi Chart Kelas per Tingkat
        const ctxKelas = document.getElementById('chartKelasTingkat');
        if (ctxKelas) {
            new Chart(ctxKelas, {
                type: 'bar',
                data: {
                    labels: ['Tingkat X', 'Tingkat XI', 'Tingkat XII'],
                    datasets: [{
                        label: 'Jumlah Kelas',
                        data: [
                            {{ $statistikAngkatan['X'] }},
                            {{ $statistikAngkatan['XI'] }},
                            {{ $statistikAngkatan['XII'] }}
                        ],
                        backgroundColor: [
                            'rgba(13, 110, 253, 0.8)', // Primary (X)
                            'rgba(255, 193, 7, 0.85)', // Warning (XI)
                            'rgba(25, 135, 84, 0.8)' // Success (XII)
                        ],
                        borderColor: [
                            '#0d6efd',
                            '#ffc107',
                            '#198754'
                        ],
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 55
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.parsed.y + ' Kelas';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
    </script>
@endpush
