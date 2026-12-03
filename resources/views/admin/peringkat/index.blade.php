@extends('layouts.app')

@section('title', 'Rekap Peringkat Siswa')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">

    @php
        $routeIndex = $isWaliKelas ? route('guru.wali-kelas.peringkat.index') : route('peringkat.index');
    @endphp

    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-trophy-fill text-warning me-2"></i>Rekap Peringkat Siswa
            </h4>
            <p class="text-muted small mb-0">
                Rekapitulasi total nilai, nilai rata-rata, dan peringkat peserta didik berdasarkan nilai akhir yang telah divalidasi.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>

        @if ($selectedKelas && count($dataPeringkat) > 0)
            <a href="{{ route('peringkat.export', ['kelas_id' => $selectedKelas->kelas_id, 'urutkan' => $urutkan]) }}"
                class="btn btn-success btn-sm px-3 py-2 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Peringkat ke Excel
            </a>
        @endif
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu
            <a href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Filter Kelas & Urutan -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ $routeIndex }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-6">
                        <label for="kelas_id" class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-door-open-fill text-primary me-1"></i>
                            {{ $isWaliKelas ? 'Kelas Perwalian Anda' : 'Pilih Kelas' }}
                        </label>
                        @if ($isWaliKelas && $selectedKelas)
                            <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">
                            <input type="text" class="form-control bg-light fw-bold text-dark"
                                value="{{ $selectedKelas->nama_kelas }}" readonly>
                        @else
                            <select name="kelas_id" id="kelas_id" class="form-select border-primary" required>
                                <option value="">-- Cari & Pilih Kelas --</option>
                                @foreach ($daftarKelas as $kls)
                                    <option value="{{ $kls->kelas_id }}"
                                        {{ ($selectedKelas->kelas_id ?? '') == $kls->kelas_id ? 'selected' : '' }}>
                                        {{ $kls->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="urutkan" class="form-label small fw-bold text-dark mb-1">Urutkan Berdasarkan</label>
                        <select name="urutkan" id="urutkan" class="form-select">
                            <option value="peringkat" {{ $urutkan === 'peringkat' ? 'selected' : '' }}>Peringkat Kelas (1-N)</option>
                            <option value="nama" {{ $urutkan === 'nama' ? 'selected' : '' }}>Nama Peserta Didik (A-Z)</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-arrow-repeat me-1"></i> Tampilkan Peringkat
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (!$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-trophy fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Kelas</strong> di atas untuk melihat Rekap Peringkat Siswa.
                </div>
            </div>
        @else
            <!-- Info Ringkas Kelas -->
            <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-2 small align-items-center">
                        <div class="col-6 col-md-4">
                            <span class="text-muted fw-semibold d-block">KELAS</span>
                            <span class="fw-bold text-dark">{{ $selectedKelas->nama_kelas }}</span>
                        </div>
                        <div class="col-6 col-md-4">
                            <span class="text-muted fw-semibold d-block">WALI KELAS</span>
                            <span class="fw-bold text-dark">{{ $waliKelasObj->guru->nama_lengkap ?? 'Belum Diatur' }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold d-block">JUMLAH PESERTA DIDIK</span>
                            <span class="fw-bold text-primary">{{ count($dataPeringkat) }} Peserta Didik</span>
                        </div>
                    </div>
                </div>
            </div>

            @if (count($dataPeringkat) === 0)
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada peserta didik yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada Tahun Pelajaran aktif.
                </div>
            @else
                @php
                    $top3 = collect($dataPeringkat)
                        ->filter(fn($r) => is_numeric($r['peringkat']) && $r['peringkat'] <= 3 && $r['jumlah_mapel'] > 0)
                        ->sortBy('peringkat')
                        ->values();
                @endphp

                <!-- Sorotan Peringkat 1 - 3 -->
                @if ($top3->isNotEmpty())
                    <div class="row g-3 mb-4">
                        @foreach ($top3 as $juara)
                            @php
                                $badgeStyle = match ((int) $juara['peringkat']) {
                                    1 => ['border' => 'border-warning', 'bg' => 'bg-warning text-dark', 'icon' => 'bi-trophy-fill text-warning'],
                                    2 => ['border' => 'border-secondary', 'bg' => 'bg-secondary text-white', 'icon' => 'bi-award-fill text-secondary'],
                                    default => ['border' => 'border-danger', 'bg' => 'bg-danger-subtle text-danger-emphasis', 'icon' => 'bi-award-fill text-danger'],
                                };
                            @endphp
                            <div class="col-12 col-md-4">
                                <div class="card card-modern border-0 shadow-sm h-100 border-top {{ $badgeStyle['border'] }} border-4">
                                    <div class="card-body p-3 d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center shadow-sm"
                                            style="width: 48px; height: 48px; flex-shrink: 0;">
                                            <i class="bi {{ $badgeStyle['icon'] }} fs-4"></i>
                                        </div>
                                        <div class="overflow-hidden">
                                            <span class="badge {{ $badgeStyle['bg'] }} mb-1">Peringkat #{{ $juara['peringkat'] }}</span>
                                            <div class="fw-bold text-dark text-truncate" title="{{ $juara['siswa']->nama_lengkap }}">
                                                {{ $juara['siswa']->nama_lengkap }}
                                            </div>
                                            <div class="small text-muted">
                                                Total: <strong class="text-dark">{{ $juara['jumlah_nilai'] }}</strong> &bull;
                                                Rata-rata: <strong class="text-primary">{{ number_format($juara['rata_rata'], 2) }}</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Tabel Rekap Peringkat Siswa -->
                <div class="card card-modern border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-ol text-primary me-2"></i>Daftar Peringkat Peserta Didik
                        </h6>
                        <div class="input-group input-group-sm" style="max-width: 260px;">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" id="cariSiswaPeringkat" class="form-control" placeholder="Cari Nama / NIS...">
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0" id="tabelPeringkatSiswa">
                                <thead class="table-light text-secondary text-uppercase small text-center">
                                    <tr>
                                        <th class="py-3" style="width: 55px;">No</th>
                                        <th class="py-3 text-start" style="min-width: 230px;">Nama Peserta Didik</th>
                                        <th class="py-3" style="width: 130px;">NIS</th>
                                        <th class="py-3" style="width: 135px;">Jenis Kelamin</th>
                                        <th class="py-3 bg-primary-subtle text-primary" style="width: 130px;">Total Nilai</th>
                                        <th class="py-3 bg-primary-subtle text-primary" style="width: 145px;">Nilai Rata-Rata</th>
                                        <th class="py-3 bg-warning-subtle text-dark" style="width: 120px;">Peringkat</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @foreach ($dataPeringkat as $idx => $row)
                                        @php
                                            $siswa = $row['siswa'];
                                            $rank  = (int) $row['peringkat'];
                                            $badgeRank = match ($rank) {
                                                1 => 'bg-warning text-dark border border-warning',
                                                2 => 'bg-secondary text-white',
                                                3 => 'bg-danger-subtle text-danger-emphasis border border-danger border-opacity-25',
                                                default => 'bg-light text-dark border',
                                            };
                                        @endphp
                                        <tr class="baris-peringkat">
                                            <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-bold text-dark nama-siswa">{{ $siswa->nama_lengkap }}</div>
                                            </td>
                                            <td class="text-center font-monospace nis-siswa">{{ $siswa->nis ?? '-' }}</td>
                                            <td class="text-center">
                                                @if ($siswa->jenis_kelamin === 'L')
                                                    <span class="badge bg-info-subtle text-info-emphasis px-2 py-1">Laki-laki</span>
                                                @elseif ($siswa->jenis_kelamin === 'P')
                                                    <span class="badge bg-danger-subtle text-danger-emphasis px-2 py-1">Perempuan</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center fw-bold bg-primary-subtle bg-opacity-10 text-dark">
                                                {{ $row['jumlah_mapel'] > 0 ? $row['jumlah_nilai'] : '-' }}
                                            </td>
                                            <td class="text-center fw-bold bg-primary-subtle bg-opacity-10 text-primary">
                                                {{ $row['jumlah_mapel'] > 0 ? number_format($row['rata_rata'], 2) : '-' }}
                                            </td>
                                            <td class="text-center fw-bold bg-warning-subtle bg-opacity-25">
                                                <span class="badge {{ $badgeRank }} px-3 py-1 fs-6">
                                                    #{{ $row['peringkat'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        if (document.getElementById('kelas_id')) {
            new TomSelect('#kelas_id', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Cari & pilih kelas...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        const inputCari = document.getElementById('cariSiswaPeringkat');
        if (inputCari) {
            inputCari.addEventListener('input', function() {
                const keyword = this.value.toLowerCase().trim();
                document.querySelectorAll('#tabelPeringkatSiswa tbody .baris-peringkat').forEach(row => {
                    const nama = (row.querySelector('.nama-siswa')?.innerText || '').toLowerCase();
                    const nis  = (row.querySelector('.nis-siswa')?.innerText || '').toLowerCase();
                    row.style.display = (nama.includes(keyword) || nis.includes(keyword)) ? '' : 'none';
                });
            });
        }
    </script>
@endpush