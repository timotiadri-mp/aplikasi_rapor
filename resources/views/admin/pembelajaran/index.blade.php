@extends('layouts.app')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-wrapper.multi .ts-control>div {
        background: #2563eb;
        color: #fff;
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 0.85rem;
    }

    .ts-wrapper.multi .ts-control>div .remove {
        border-left: 1px solid rgba(255, 255, 255, 0.3);
        margin-left: 6px;
        padding-left: 6px;
    }
</style>
@section('title', 'Plotting Pembelajaran (Mapel, Kelas & Guru)')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-easel2-fill text-primary me-2"></i>Plotting Pembelajaran
            </h4>
            <p class="text-muted small mb-0">
                Pilih mata pelajaran, tentukan kelas (X, XI, XII), lalu pilih guru pengampu.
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
        <!-- ========================================================================= -->
        <!-- BAGIAN 1: FORM PLOTTING (1. MAPEL -> 2. KELAS X/XI/XII -> 3. GURU)        -->
        <!-- ========================================================================= -->
        <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold text-primary mb-0">
                    <i class="bi bi-plus-circle-fill me-2"></i>Form Plotting Mata Pelajaran & Guru
                </h6>
            </div>

            <form action="{{ route('pembelajaran.store') }}" method="POST">
                @csrf
                <div class="card-body p-4 bg-light bg-opacity-50">
                    <div class="row g-4">
                        <!-- LANGKAH 1: PILIH MATA PELAJARAN -->
                        <div class="col-12">
                            <label for="mata_pelajaran_id" class="form-label small fw-bold text-dark">
                                1. Pilih Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <select name="mata_pelajaran_id" id="mata_pelajaran_id" class="form-select border-primary"
                                required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                @foreach ($mapels->groupBy('kelompok') as $kelompok => $listMapel)
                                    <optgroup label="Kelompok {{ $kelompok }}">
                                        @foreach ($listMapel as $m)
                                            <option value="{{ $m->id }}"
                                                {{ old('mata_pelajaran_id') == $m->id ? 'selected' : '' }}>
                                                [{{ $m->kode_mapel }}] {{ $m->nama_mapel }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <!-- LANGKAH 2: PILIH KELAS (ANGKATAN X, XI, XII) -->
                        <div class="col-12">
                            <label class="form-label small fw-bold text-dark mb-2">
                                2. Pilih Kelas (Bisa pilih lebih dari satu di Tingkat X, XI, maupun XII) <span
                                    class="text-danger">*</span>
                            </label>
                            <div class="row g-3">
                                @foreach (['X', 'XI', 'XII'] as $tingkat)
                                    @php
                                        $daftarKelas = $kelasPerTingkat->get($tingkat, collect());
                                        $headerColor = match ($tingkat) {
                                            'X' => 'bg-primary-subtle text-primary',
                                            'XI' => 'bg-warning-subtle text-warning-emphasis',
                                            'XII' => 'bg-success-subtle text-success',
                                        };
                                    @endphp
                                    <div class="col-12 col-lg-4">
                                        <div class="card border shadow-sm h-100">
                                            <div
                                                class="card-header {{ $headerColor }} py-2 px-3 d-flex justify-content-between align-items-center">
                                                <span class="fw-bold small">Tingkat {{ $tingkat }}</span>
                                                @if ($daftarKelas->isNotEmpty())
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input check-all-tingkat" type="checkbox"
                                                            id="chkAll_{{ $tingkat }}"
                                                            data-tingkat="{{ $tingkat }}">
                                                        <label class="form-check-label small"
                                                            for="chkAll_{{ $tingkat }}"
                                                            style="cursor: pointer;">Semua</label>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="card-body p-2" style="max-height: 220px; overflow-y: auto;">
                                                @forelse($daftarKelas as $k)
                                                    <label
                                                        class="d-flex align-items-center gap-2 p-2 rounded hover-bg-light border-bottom"
                                                        style="cursor: pointer;">
                                                        <input class="form-check-input m-0 chk-kelas-{{ $tingkat }}"
                                                            type="checkbox" name="kelas_ids[]" value="{{ $k->kelas_id }}">
                                                        <div>
                                                            <div class="fw-bold text-dark small">{{ $k->nama_kelas }}</div>
                                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                                {{ $k->jurusan->konsentrasi_keahlian ?? '-' }}</div>
                                                        </div>
                                                    </label>
                                                @empty
                                                    <div class="text-center py-3 text-muted small">Belum ada kelas
                                                        {{ $tingkat }}.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- LANGKAH 3: PILIH GURU -->
                        <!-- LANGKAH 3: PILIH GURU (MULTI-SELECT + PENCARIAN) -->
                        <div class="col-12">
                            <label for="guru_ids" class="form-label small fw-bold text-dark">
                                3. Pilih Guru Pengampu <span class="text-danger">*</span>
                                <span class="text-muted fw-normal">(Ketik nama/NIP untuk mencari, bisa pilih lebih dari
                                    satu)</span>
                            </label>
                            <select name="guru_ids[]" id="guru_ids" class="form-select border-primary" multiple
                                placeholder="Ketik nama atau NIP guru..." required>
                                @foreach ($gurus as $guru)
                                    <option value="{{ $guru->id }}"
                                        {{ collect(old('guru_ids'))->contains($guru->id) ? 'selected' : '' }}>
                                        {{ $guru->nama_lengkap }} {{ $guru->nip ? '(' . $guru->nip . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">
                                Satu mata pelajaran dapat ditambahkan ke beberapa guru berbeda sekaligus (di kelas yang sama
                                maupun berbeda).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Simpan Plotting Pembelajaran
                    </button>
                </div>
            </form>
        </div>

        <!-- ========================================================================= -->
        <!-- BAGIAN 2: DAFTAR HASIL PLOTTING DIKELOMPOKKAN PER MATA PELAJARAN          -->
        <!-- ========================================================================= -->
        <div class="card card-modern border-0 shadow-sm mb-3">
            <div class="card-body py-3">
                <form action="{{ route('pembelajaran.index') }}" method="GET"
                    class="row g-2 align-items-center justify-content-between">
                    <div class="col-12 col-md-auto">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-journal-check text-primary me-2"></i>Daftar Pembelajaran Terplot
                        </h6>
                    </div>
                    <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                        <select name="mapel_id" class="form-select form-select-sm" style="width: 200px;"
                            onchange="this.form.submit()">
                            <option value="">Semua Mata Pelajaran</option>
                            @foreach ($mapels as $m)
                                <option value="{{ $m->id }}" {{ $filterMapel == $m->id ? 'selected' : '' }}>
                                    {{ $m->kode_mapel }} - {{ $m->nama_mapel }}
                                </option>
                            @endforeach
                        </select>

                        <select name="angkatan" class="form-select form-select-sm" style="width: 140px;"
                            onchange="this.form.submit()">
                            <option value="">Semua Tingkat</option>
                            <option value="X" {{ $filterAngkatan == 'X' ? 'selected' : '' }}>Tingkat X</option>
                            <option value="XI" {{ $filterAngkatan == 'XI' ? 'selected' : '' }}>Tingkat XI</option>
                            <option value="XII" {{ $filterAngkatan == 'XII' ? 'selected' : '' }}>Tingkat XII</option>
                        </select>

                        <select name="guru_id" class="form-select form-select-sm" style="width: 200px;"
                            onchange="this.form.submit()">
                            <option value="">Semua Guru</option>
                            @foreach ($gurus as $g)
                                <option value="{{ $g->id }}" {{ $filterGuru == $g->id ? 'selected' : '' }}>
                                    {{ $g->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>

                        @if ($filterMapel || $filterAngkatan || $filterGuru)
                            <a href="{{ route('pembelajaran.index') }}" class="btn btn-sm btn-outline-secondary"
                                title="Reset Filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3">
            @forelse($plottingPerMapel as $mapelId => $items)
                @php $mapel = $items->first()->mataPelajaran; @endphp
                <div class="col-12 col-lg-6">
                    <div class="card card-modern border-0 shadow-sm h-100">
                        <div
                            class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span
                                    class="badge bg-primary-subtle text-primary font-monospace me-1">{{ $mapel->kode_mapel ?? '-' }}</span>
                                <span class="fw-bold text-dark">{{ $mapel->nama_mapel ?? '-' }}</span>
                                <div class="text-muted" style="font-size: 0.75rem;">Kelompok
                                    {{ $mapel->kelompok ?? '-' }}</div>
                            </div>
                            <span class="badge bg-secondary rounded-pill px-3 py-2">
                                {{ $items->count() }} Penugasan
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th class="ps-3 py-2">Kelas</th>
                                            <th class="py-2">Guru Pengampu</th>
                                            <th class="text-center pe-3 py-2" style="width: 55px;">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($items as $pb)
                                            @php
                                                $badgeTingkat = match ($pb->kelas->angkatan ?? '') {
                                                    'X' => 'bg-primary-subtle text-primary',
                                                    'XI' => 'bg-warning-subtle text-warning-emphasis',
                                                    'XII' => 'bg-success-subtle text-success',
                                                    default => 'bg-secondary-subtle text-secondary',
                                                };
                                            @endphp
                                            <tr>
                                                <td class="ps-3 py-2">
                                                    <span
                                                        class="badge {{ $badgeTingkat }} me-1">{{ $pb->kelas->angkatan ?? '-' }}</span>
                                                    <span
                                                        class="fw-bold text-dark">{{ $pb->kelas->nama_kelas ?? '-' }}</span>
                                                </td>
                                                <td class="py-2 text-muted">
                                                    <i
                                                        class="bi bi-person-fill text-primary me-1"></i>{{ $pb->guru->nama_lengkap ?? '-' }}
                                                </td>
                                                <td class="text-center pe-3 py-2">
                                                    <form id="form-hapus-pb-{{ $pb->id }}"
                                                        action="{{ route('pembelajaran.destroy', $pb->id) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            class="btn btn-sm btn-light border text-danger py-0 px-2"
                                                            onclick="konfirmasiHapus('form-hapus-pb-{{ $pb->id }}', '{{ addslashes($mapel->nama_mapel ?? '') }} - {{ addslashes($pb->kelas->nama_kelas ?? '') }} ({{ addslashes($pb->guru->nama_lengkap ?? '') }})')"
                                                            title="Hapus">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card card-modern border-0 shadow-sm">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-easel fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data plotting pembelajaran pada Tahun Pelajaran aktif.
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        // Inisialisasi Tom Select pada Pilih Guru Pengampu
        if (document.getElementById('guru_ids')) {
            new TomSelect('#guru_ids', {
                plugins: ['remove_button'],
                maxItems: null,
                create: false,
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

        // Centang semua kelas per tingkat (X, XI, XII)
        document.querySelectorAll('.check-all-tingkat').forEach(chkAll => {
            chkAll.addEventListener('change', function() {
                const tingkat = this.dataset.tingkat;
                document.querySelectorAll(`.chk-kelas-${tingkat}`).forEach(cb => {
                    cb.checked = this.checked;
                });
            });
        });

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal!',
                html: `<div class="text-start small"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
                confirmButtonColor: '#2563eb'
            });
        @endif
    </script>




    <script>
        // Centang semua kelas per tingkat (X, XI, XII)
        document.querySelectorAll('.check-all-tingkat').forEach(chkAll => {
            chkAll.addEventListener('change', function() {
                const tingkat = this.dataset.tingkat;
                document.querySelectorAll(`.chk-kelas-${tingkat}`).forEach(cb => {
                    cb.checked = this.checked;
                });
            });
        });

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
