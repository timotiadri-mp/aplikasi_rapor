@extends('layouts.app')

@section('title', 'Manajemen Mata Pelajaran')

@section('content')
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Master Mata Pelajaran
            </h4>
            <p class="text-muted small mb-0">Kelola daftar mata pelajaran, kode singkatan, dan pengelompokan kurikulum.</p>
        </div>
        <div>
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
                <i class="bi bi-plus-lg me-1"></i> Tambah Mapel
            </button>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-journals"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Mapel</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['total'] }} Mapel</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-book-half"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Kelompok Umum</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['umum'] }} Mapel</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-cpu-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Kelompok Kejuruan</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['kejuruan'] }} Mapel</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Mulok & Pilihan</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $statistik['lainnya'] }} Mapel</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Mata Pelajaran -->
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <form action="{{ route('mata-pelajaran.index') }}" method="GET"
                class="row g-2 align-items-center justify-content-between">
                <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                <input type="hidden" name="sort_dir" value="{{ $sortDir }}">

                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <label for="perPage" class="small text-muted mb-0">Tampilkan:</label>
                    <select name="perPage" id="perPage" class="form-select form-select-sm" style="width: 80px;"
                        onchange="this.form.submit()">
                        @foreach ([5, 10, 20, 50, 100] as $limit)
                            <option value="{{ $limit }}" {{ $perPage == $limit ? 'selected' : '' }}>
                                {{ $limit }}</option>
                        @endforeach
                    </select>
                    <span class="small text-muted mb-0">data</span>
                </div>

                <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                    <select name="kelompok" class="form-select form-select-sm" style="width: 170px;"
                        onchange="this.form.submit()">
                        <option value="">Semua Kelompok</option>
                        <option value="Umum" {{ $kelompok == 'Umum' ? 'selected' : '' }}>Umum</option>
                        <option value="Kejuruan" {{ $kelompok == 'Kejuruan' ? 'selected' : '' }}>Kejuruan</option>
                        <option value="Muatan Lokal" {{ $kelompok == 'Muatan Lokal' ? 'selected' : '' }}>Muatan Lokal
                        </option>
                        <option value="Pilihan" {{ $kelompok == 'Pilihan' ? 'selected' : '' }}>Pilihan</option>
                        <option value="Seni Budaya" {{ $kelompok == 'Seni Budaya' ? 'selected' : '' }}>Seni Budaya</option>
                    </select>

                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" name="search" class="form-control" value="{{ $search }}"
                            placeholder="Cari Kode atau Nama Mapel...">
                        <button class="btn btn-primary" type="submit" title="Cari"><i class="bi bi-search"></i></button>
                        @if ($search || $kelompok)
                            <a href="{{ route('mata-pelajaran.index') }}" class="btn btn-outline-secondary"
                                title="Reset"><i class="bi bi-x-lg"></i></a>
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

                            <th class="py-3" style="width: 160px;">
                                @php $nextDirKode = ($sortBy == 'kode_mapel' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'kode_mapel', 'sort_dir' => $nextDirKode]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Kode Mapel
                                    @if ($sortBy == 'kode_mapel')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <th class="py-3">
                                @php $nextDirNama = ($sortBy == 'nama_mapel' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nama_mapel', 'sort_dir' => $nextDirNama]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Nama Mata Pelajaran
                                    @if ($sortBy == 'nama_mapel')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <th class="py-3" style="width: 180px;">
                                @php $nextDirKel = ($sortBy == 'kelompok' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'kelompok', 'sort_dir' => $nextDirKel]) }}"
                                    class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Kelompok
                                    @if ($sortBy == 'kelompok')
                                        <i
                                            class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-primary fs-6"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up opacity-25"></i>
                                    @endif
                                </a>
                            </th>

                            <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($mapels as $index => $item)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">{{ $mapels->firstItem() + $index }}</td>
                                <td>
                                    <span
                                        class="badge bg-primary-subtle text-primary border font-monospace px-2 py-1 fs-6">
                                        {{ $item->kode_mapel }}
                                    </span>
                                </td>
                                <td class="fw-bold text-dark">{{ $item->nama_mapel }}</td>
                                <td>
                                    @php
                                        $badgeClass = match ($item->kelompok) {
                                            'Umum' => 'bg-success-subtle text-success border-success',
                                            'Kejuruan' => 'bg-info-subtle text-info-emphasis border-info',
                                            'Muatan Lokal' => 'bg-warning-subtle text-warning-emphasis border-warning',
                                            'Pilihan' => 'bg-secondary-subtle text-secondary border-secondary',
                                            'Seni Budaya' => 'bg-danger-subtle text-danger border-danger',
                                            default => 'bg-light text-dark',
                                        };
                                    @endphp
                                    <span
                                        class="badge {{ $badgeClass }} border border-opacity-25 px-3 py-1 rounded-pill">
                                        {{ $item->kelompok }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        <button type="button" class="btn btn-light border text-primary"
                                            onclick='bukaModalEdit(@json($item))' title="Edit Mapel">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-{{ $item->id }}"
                                            action="{{ route('mata-pelajaran.destroy', $item->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->id }}', 'Mata Pelajaran {{ addslashes($item->nama_mapel) }}')"
                                                title="Hapus Mapel">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data mata pelajaran. Silakan klik tombol <strong>Tambah Mapel</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($mapels->hasPages() || $mapels->total() > 0)
            <div
                class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $mapels->firstItem() ?? 0 }}</strong> -
                    <strong>{{ $mapels->lastItem() ?? 0 }}</strong> dari total <strong>{{ $mapels->total() }}</strong>
                    mata pelajaran
                </div>
                <div>{{ $mapels->links() }}</div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT MATA PELAJARAN                                   -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormMapel" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formMapel" action="{{ route('mata-pelajaran.store') }}" method="POST"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-journal-bookmark-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalMapel">Tambah Mata Pelajaran</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="row g-3">
                        <!-- Kode Mapel -->
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" name="kode_mapel" id="kode_mapel"
                                    class="form-control font-monospace text-uppercase @error('kode_mapel') is-invalid @enderror"
                                    value="{{ old('kode_mapel') }}" placeholder="Contoh: MTK, BIND, RPL" maxlength="20"
                                    required>
                                <label for="kode_mapel">Kode Mapel / Singkatan <span class="text-danger">*</span></label>
                            </div>
                            <div class="form-text small">Contoh: <code>MTK</code>, <code>BIND</code>, <code>BING</code>,
                                <code>PWPB</code>.
                            </div>
                        </div>

                        <!-- Nama Mapel -->
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" name="nama_mapel" id="nama_mapel"
                                    class="form-control @error('nama_mapel') is-invalid @enderror"
                                    value="{{ old('nama_mapel') }}" placeholder="Nama Mata Pelajaran" maxlength="150"
                                    required>
                                <label for="nama_mapel">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <!-- Kelompok -->
                        <div class="col-12">
                            <div class="form-floating">
                                <select name="kelompok" id="kelompok"
                                    class="form-select @error('kelompok') is-invalid @enderror" required>
                                    <option value="">-- Pilih Kelompok Mapel --</option>
                                    <option value="Umum">Umum</option>
                                    <option value="Kejuruan">Kejuruan</option>
                                    <option value="Muatan Lokal">Muatan Lokal</option>
                                    <option value="Pilihan">Pilihan</option>
                                    <option value="Seni Budaya">Seni Budaya</option>
                                </select>
                                <label for="kelompok">Kelompok Mata Pelajaran <span class="text-danger">*</span></label>
                            </div>
                        </div>
                        <!-- Agama -->
                        <div class="col-12">
                            <div class="form-floating">
                                <select name="agama" id="agama_mapel" class="form-select">
                                    <option value="">Semua Agama (Bukan Mapel Agama)</option>
                                    <option value="Islam">Khusus Agama Islam</option>
                                    <option value="Protestan">Khusus Agama Protestan</option>
                                    <option value="Katolik">Khusus Agama Katolik</option>
                                    <option value="Hindu">Khusus Agama Hindu</option>
                                    <option value="Buddha">Khusus Agama Buddha</option>
                                    <option value="Konghucu">Khusus Agama Konghucu</option>
                                </select>
                                <label for="agama_mapel">Filter Agama (Opsional)</label>
                            </div>
                            <div class="form-text small">Pilih agama jika mata pelajaran ini adalah Pendidikan Agama.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Simpan Mapel
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const modalMapelEl = document.getElementById('modalFormMapel');
        const modalMapel = new bootstrap.Modal(modalMapelEl);
        const formMapel = document.getElementById('formMapel');

        window.bukaModalTambah = function() {
            formMapel.reset();
            formMapel.action = "{{ route('mata-pelajaran.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalMapel').innerText = "Tambah Mata Pelajaran Baru";
            modalMapel.show();
        };

        window.bukaModalEdit = function(data) {
            formMapel.reset();
            formMapel.action = "{{ url('mata-pelajaran') }}/" + data.id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalMapel').innerText = "Edit Mapel: " + data.kode_mapel;

            document.getElementById('kode_mapel').value = data.kode_mapel;
            document.getElementById('nama_mapel').value = data.nama_mapel;
            document.getElementById('kelompok').value = data.kelompok;
            document.getElementById('agama_mapel').value = data.agama || '';

            modalMapel.show();
        };

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal!',
                html: `<div class="text-start small"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
                confirmButtonColor: '#2563eb'
            });
        @endif
    </script>
@endpush
