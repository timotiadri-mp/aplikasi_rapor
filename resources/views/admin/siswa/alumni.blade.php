@extends('layouts.app')
@section('title', 'Data Alumni (Siswa Lulus)')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <a href="{{ route('siswa.index') }}" class="text-decoration-none small text-muted mb-1 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Siswa
        </a>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-mortarboard-fill text-info me-2"></i>Data Alumni
        </h4>
        <p class="text-muted small mb-0">Daftar seluruh siswa yang telah dinyatakan Lulus / Tamat Belajar beserta riwayat kelasnya.</p>
    </div>
</div>

<div class="card card-modern border-0 shadow-sm border-top border-info border-4">
    <div class="card-header bg-white border-bottom py-3">
        <form action="{{ route('siswa.alumni') }}" method="GET" class="row g-2 align-items-center justify-content-between">
            <input type="hidden" name="sort_by" value="{{ $sortBy }}">
            <input type="hidden" name="sort_dir" value="{{ $sortDir }}">

            <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                <label for="perPage" class="small text-muted mb-0">Tampilkan:</label>
                <select name="perPage" id="perPage" class="form-select form-select-sm" style="width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 20, 50, 100] as $limit)
                        <option value="{{ $limit }}" {{ $perPage == $limit ? 'selected' : '' }}>{{ $limit }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-auto">
                <div class="input-group input-group-sm" style="width: 280px;">
                    <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="Cari NIS, NISN, Nama Alumni...">
                    <button class="btn btn-info text-white" type="submit" title="Cari"><i class="bi bi-search"></i></button>
                    @if($search)
                        <a href="{{ route('siswa.alumni') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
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
                        <th class="ps-4 py-3" style="width: 55px;">No</th>
                        
                        <th class="py-3">
                            @php $nextDirNis = ($sortBy == 'nis' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nis', 'sort_dir' => $nextDirNis]) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                NIS & NISN @if($sortBy == 'nis') <i class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-info fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                            </a>
                        </th>

                        <th class="py-3">
                            @php $nextDirNama = ($sortBy == 'nama_lengkap' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'nama_lengkap', 'sort_dir' => $nextDirNama]) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                Nama Alumni @if($sortBy == 'nama_lengkap') <i class="bi bi-sort-alpha-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-info fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                            </a>
                        </th>
                        
                        <th class="py-3">L/P</th>

                        <th class="py-3">
                            @php $nextDirTp = ($sortBy == 'pengaturan_id' && $sortDir == 'asc') ? 'desc' : 'asc'; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'pengaturan_id', 'sort_dir' => $nextDirTp]) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                TP Masuk @if($sortBy == 'pengaturan_id') <i class="bi bi-sort-numeric-{{ $sortDir == 'asc' ? 'down' : 'up' }} text-info fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                            </a>
                        </th>
                        
                        <!-- Kolom Baru: TP Lulus -->
                        <th class="py-3">TP Lulus</th>

                        <th class="text-center pe-4 py-3" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($alumni as $index => $item)
                    <tr>
                        <td class="ps-4 fw-semibold text-muted">{{ $alumni->firstItem() + $index }}</td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                        @if ($item->nis)
                                            <span
                                                class="badge bg-primary-subtle text-primary border font-monospace px-2 py-1 align-self-start">
                                                NIS: {{ $item->nis }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border px-2 py-1 align-self-start"
                                                style="font-size: 0.7rem;">
                                                NIS: (Kosong)
                                            </span>
                                        @endif

                                        @if ($item->nisn)
                                            <span
                                                class="badge bg-light text-secondary border font-monospace px-2 py-1 align-self-start">
                                                NISN: {{ $item->nisn }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border px-2 py-1 align-self-start"
                                                style="font-size: 0.7rem;">
                                                NISN: (Kosong)
                                            </span>
                                        @endif
                                    </div
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
    
                                <span class="fw-bold text-dark">{{ $item->nama_lengkap }}</span>
                            </div>
                        </td>
                        <td>{{ $item->jenis_kelamin }}</td>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1">
                                TA {{ $item->tahunMasuk->tahun_ajaran ?? '-' }}
                            </span>
                        </td>
                        
                        <!-- Data TP Lulus -->
                        <td>
                            @if($item->riwayatLulus && $item->riwayatLulus->pengaturan)
                                <span class="badge bg-success-subtle text-success border border-success border-opacity-25 px-2 py-1">
                                    TA {{ $item->riwayatLulus->pengaturan->tahun_ajaran }}
                                </span>
                            @else
                                <span class="badge bg-light text-muted border px-2 py-1">-</span>
                            @endif
                        </td>

                        <td class="text-center pe-4">
                            <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm fw-semibold" 
                                onclick="bukaModalRiwayat({{ $item->id }})" title="Lihat Riwayat & Detail">
                                <i class="bi bi-clock-history me-1"></i> Detail
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-mortarboard fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada data alumni / siswa yang lulus.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($alumni->hasPages() || $alumni->total() > 0)
    <div class="card-footer bg-white border-top py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Menampilkan <strong>{{ $alumni->firstItem() ?? 0 }}</strong> - <strong>{{ $alumni->lastItem() ?? 0 }}</strong> dari total <strong>{{ $alumni->total() }}</strong> alumni
        </div>
        <div>{{ $alumni->links() }}</div>
    </div>
    @endif
</div>

<!-- ========================================================================= -->
<!-- MODAL RIWAYAT SISWA (Sama dengan halaman index siswa aktif)               -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalRiwayatSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-info text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0">Riwayat Penempatan Kelas Alumni</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-0 bg-light">
                <div class="p-4 bg-white border-bottom d-flex gap-3 align-items-center">
                    <div id="riwayatInisial" class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 60px; height: 60px; font-size: 1.5rem; flex-shrink: 0;">
                        -
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1" id="riwayatNamaLengkap">Memuat Data...</h5>
                        <div class="small text-muted mb-1" id="riwayatNisNisn">NIS: - | NISN: -</div>
                        <div id="riwayatStatusBadge"></div>
                    </div>
                </div>

                <div class="p-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-list-check text-primary me-2"></i>Rekam Jejak Kelas</h6>
                    <div class="table-responsive bg-white rounded-3 shadow-sm border">
                        <table class="table table-hover align-middle mb-0 text-center small">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="py-3 ps-3">Tahun Pelajaran</th>
                                    <th class="py-3">Semester</th>
                                    <th class="py-3 text-start">Nama Kelas</th>
                                    <th class="py-3 pe-3">Status Akhir</th>
                                </tr>
                            </thead>
                            <tbody id="tabelRiwayatBody">
                                <tr>
                                    <td colspan="4" class="py-4 text-muted">Sedang mengambil riwayat...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer bg-white border-top py-3 px-4">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modalRiwayatEl = document.getElementById('modalRiwayatSiswa');
    const modalRiwayat   = new bootstrap.Modal(modalRiwayatEl);

    window.bukaModalRiwayat = function(id) {
        document.getElementById('riwayatNamaLengkap').innerText = "Memuat Data...";
        document.getElementById('riwayatNisNisn').innerText = "Mohon tunggu...";
        document.getElementById('riwayatStatusBadge').innerHTML = "";
        document.getElementById('riwayatInisial').innerText = "-";
        document.getElementById('tabelRiwayatBody').innerHTML = '<tr><td colspan="4" class="py-5 text-center text-muted"><div class="spinner-border spinner-border-sm text-info me-2"></div> Memuat riwayat kelas...</td></tr>';
        
        modalRiwayat.show();

        // Ambil Data via Fetch API dari SiswaController@show
        fetch(`{{ url('siswa') }}/${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    let s = data.siswa;
                    
                    document.getElementById('riwayatNamaLengkap').innerText = s.nama_lengkap;
                    document.getElementById('riwayatNisNisn').innerText = `NIS: ${s.nis ?? '-'} | NISN: ${s.nisn ?? '-'}`;
                    document.getElementById('riwayatInisial').innerText = s.nama_lengkap.substring(0, 1).toUpperCase();
                    
                    let bgStatus = 'bg-secondary';
                    if(s.status_siswa === 'aktif') bgStatus = 'bg-success';
                    else if(s.status_siswa === 'lulus') bgStatus = 'bg-info text-dark';
                    else if(s.status_siswa === 'mutasi') bgStatus = 'bg-warning text-dark';
                    else if(s.status_siswa === 'keluar') bgStatus = 'bg-danger';
                    document.getElementById('riwayatStatusBadge').innerHTML = `<span class="badge ${bgStatus} text-uppercase px-2 py-1"><i class="bi bi-mortarboard-fill me-1"></i>Siswa ${s.status_siswa}</span>`;

                    let htmlRiwayat = '';
                    if (data.riwayat.length > 0) {
                        data.riwayat.forEach(rw => {
                            let badgeAkhir = 'bg-secondary';
                            if (rw.status_akhir === 'proses') badgeAkhir = 'bg-warning text-dark';
                            else if (rw.status_akhir === 'naik') badgeAkhir = 'bg-success';
                            else if (rw.status_akhir === 'tinggal') badgeAkhir = 'bg-danger';
                            else if (rw.status_akhir === 'lulus') badgeAkhir = 'bg-info text-dark';
                            
                            htmlRiwayat += `
                                <tr>
                                    <td class="py-2 ps-3 fw-bold">TA ${rw.pengaturan.tahun_ajaran}</td>
                                    <td class="py-2">${rw.pengaturan.semester}</td>
                                    <td class="py-2 text-start fw-bold text-primary">
                                        ${rw.kelas ? rw.kelas.nama_kelas : '<span class="text-danger">Kelas Dihapus</span>'}
                                    </td>
                                    <td class="py-2 pe-3">
                                        <span class="badge ${badgeAkhir} text-uppercase">${rw.status_akhir}</span>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        htmlRiwayat = '<tr><td colspan="4" class="py-4 text-center text-muted"><i class="bi bi-inbox me-2"></i>Siswa ini belum pernah dimasukkan ke kelas mana pun.</td></tr>';
                    }
                    
                    document.getElementById('tabelRiwayatBody').innerHTML = htmlRiwayat;
                }
            })
            .catch(err => {
                document.getElementById('tabelRiwayatBody').innerHTML = '<tr><td colspan="4" class="py-4 text-center text-danger">Gagal mengambil data dari server.</td></tr>';
                console.error(err);
            });
    };
</script>
@endpush