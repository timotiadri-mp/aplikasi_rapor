@extends('layouts.app')

@section('title', 'Leger Nilai Siswa')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .table-leger th,
        .table-leger td {
            vertical-align: top;
            font-size: 0.8rem;
        }

        .sticky-col-1 {
            position: sticky;
            left: 0;
            background-color: #fff;
            z-index: 2;
        }

        .sticky-col-2 {
            position: sticky;
            left: 42px;
            background-color: #fff;
            z-index: 2;
            box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.1);
        }

        thead .sticky-col-1,
        thead .sticky-col-2 {
            background-color: #f8fafc !important;
            z-index: 3;
        }

        .th-mapel-group {
            min-width: 115px;
            max-width: 170px;
            white-space: normal;
            line-height: 1.25;
            font-size: 0.74rem;
        }

        .kolom-deskripsi {
            min-width: 210px;
            max-width: 260px;
            white-space: normal;
            font-size: 0.74rem;
            line-height: 1.35;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-file-earmark-spreadsheet-fill text-primary me-2"></i>Leger Nilai Siswa
            </h4>
            <p class="text-muted small mb-0">
                Rekapitulasi lengkap nilai akhir & deskripsi, peringkat, kokurikuler, ekstrakurikuler, prestasi, kehadiran,
                dan catatan wali kelas.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>

        @if ($selectedKelas && $leger && count($leger['baris_siswa']) > 0)
            <a href="{{ route('leger.export', ['kelas_id' => $selectedKelas->kelas_id, 'urutkan' => $urutkan]) }}"
                class="btn btn-success btn-sm px-3 py-2 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Leger ke Excel
            </a>
        @endif
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Filter Kelas & Urutan -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('leger.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-6">
                        <label for="kelas_id" class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-door-open-fill text-primary me-1"></i> Pilih Kelas
                        </label>
                        <select name="kelas_id" id="kelas_id" class="form-select border-primary" required>
                            <option value="">-- Cari & Pilih Kelas --</option>
                            @foreach ($daftarKelas as $kls)
                                <option value="{{ $kls->kelas_id }}"
                                    {{ ($selectedKelas->kelas_id ?? '') == $kls->kelas_id ? 'selected' : '' }}>
                                    {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="urutkan" class="form-label small fw-bold text-dark mb-1">Urutkan Berdasarkan</label>
                        <select name="urutkan" id="urutkan" class="form-select">
                            <option value="nama" {{ $urutkan === 'nama' ? 'selected' : '' }}>Nama Siswa (A-Z)</option>
                            <option value="peringkat" {{ $urutkan === 'peringkat' ? 'selected' : '' }}>Peringkat Kelas
                                (1-N)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-table me-1"></i> Tampilkan Leger
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (!$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-file-earmark-spreadsheet fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Kelas</strong> di atas untuk melihat Leger Nilai Siswa.
                </div>
            </div>
        @else
            <!-- Info Ringkas Kelas & Wali Kelas -->
            <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-2 small align-items-center">
                        <div class="col-6 col-md-3">
                            <span class="text-muted fw-semibold d-block">KELAS</span>
                            <span class="fw-bold text-dark">{{ $selectedKelas->nama_kelas }}</span>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted fw-semibold d-block">WALI KELAS</span>
                            <span
                                class="fw-bold text-dark">{{ $leger['wali_kelas']->guru->nama_lengkap ?? 'Belum Diatur' }}</span>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted fw-semibold d-block">JUMLAH SISWA / MAPEL</span>
                            <span class="fw-bold text-primary">{{ count($leger['baris_siswa']) }} Siswa &bull;
                                {{ $leger['daftar_mapel']->count() }} Mapel</span>
                        </div>
                        <div class="col-6 col-md-3 text-md-end">
                            <div class="form-check form-switch d-inline-block">
                                <input class="form-check-input" type="checkbox" id="toggleDeskripsi" checked>
                                <label class="form-check-label fw-semibold text-dark" for="toggleDeskripsi">Tampilkan
                                    Deskripsi</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if (count($leger['baris_siswa']) === 0)
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada siswa yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada Tahun
                    Pelajaran aktif.
                </div>
            @else
                <div class="card card-modern border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 72vh;">
                            <table class="table table-bordered table-hover table-leger mb-0">
                                <thead class="table-light text-secondary text-uppercase align-middle text-center">
                                    <!-- BARIS 1: Kelompok Mata Pelajaran -->
                                    <tr>
                                        <th rowspan="3" class="sticky-col-1" style="min-width: 42px;">No</th>
                                        <th rowspan="3" class="sticky-col-2 text-start" style="min-width: 200px;">Peserta
                                            Didik</th>

                                        @foreach ($leger['mapel_per_kelompok'] as $namaKelompok => $listMapel)
                                            <th colspan="{{ $listMapel->count() * 2 }}"
                                                class="th-kelompok-group bg-primary-subtle text-primary fw-bold"
                                                data-mapel-count="{{ $listMapel->count() }}">
                                                {{ $namaKelompok }}
                                            </th>
                                        @endforeach

                                        <th rowspan="3" class="bg-primary-subtle text-primary" style="min-width: 75px;">
                                            Jumlah</th>
                                        <th rowspan="3" class="bg-primary-subtle text-primary" style="min-width: 75px;">
                                            Rata-rata</th>
                                        <th rowspan="3" class="bg-warning-subtle text-dark" style="min-width: 75px;">
                                            Peringkat</th>
                                        <th rowspan="3" style="min-width: 220px;">Kokurikuler</th>
                                        <th rowspan="3" style="min-width: 220px;">Ekstrakurikuler</th>
                                        <th rowspan="3" style="min-width: 220px;">Prestasi</th>
                                        <th colspan="3" rowspan="2">Kehadiran</th>
                                        <th rowspan="3" style="min-width: 240px;">Catatan Wali Kelas</th>
                                    </tr>

                                    <!-- BARIS 2: Nama Mata Pelajaran -->
                                    <tr>
                                        @foreach ($leger['daftar_mapel'] as $mp)
                                            <th colspan="2" class="th-mapel-group"
                                                title="{{ $mp->kode_mapel }} - {{ $mp->nama_mapel }}">
                                                {{ $mp->nama_mapel }}
                                            </th>
                                        @endforeach
                                    </tr>

                                    <!-- BARIS 3: Sub-kolom Nilai, Deskripsi & Kehadiran (S/I/A) -->
                                    <tr>
                                        @foreach ($leger['daftar_mapel'] as $mp)
                                            <th style="min-width: 55px;">Nilai</th>
                                            <th class="col-desk">Deskripsi</th>
                                        @endforeach
                                        <th style="min-width: 42px;">S</th>
                                        <th style="min-width: 42px;">I</th>
                                        <th style="min-width: 42px;">A</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($leger['baris_siswa'] as $idx => $row)
                                        @php
                                            $siswa = $row['siswa'];
                                            $hadir = $row['kehadiran'];
                                        @endphp
                                        <tr>
                                            <td class="text-center text-muted sticky-col-1">{{ $idx + 1 }}</td>
                                            <td class="sticky-col-2">
                                                <div class="fw-bold text-dark">{{ $siswa->nama_lengkap }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">NIS:
                                                    {{ $siswa->nis ?? '-' }}</div>
                                                @if ($siswa->agama)
                                                    @php
                                                        $badgeAgama = match (strtolower(trim($siswa->agama))) {
                                                            'islam' => 'bg-success-subtle text-success border-success',
                                                            'hindu'
                                                                => 'bg-warning-subtle text-warning-emphasis border-warning',
                                                            'kristen',
                                                            'kristen protestan',
                                                            'protestan'
                                                                => 'bg-primary-subtle text-primary border-primary',
                                                            'katolik'
                                                                => 'bg-info-subtle text-info-emphasis border-info',
                                                            'buddha',
                                                            'budha'
                                                                => 'bg-danger-subtle text-danger border-danger',
                                                            'konghucu'
                                                                => 'bg-secondary-subtle text-secondary border-secondary',
                                                            default => 'bg-light text-dark border-secondary',
                                                        };
                                                    @endphp
                                                    <span
                                                        class="badge {{ $badgeAgama }} border border-opacity-25 mt-1 fw-semibold"
                                                        style="font-size: 0.68rem;">
                                                        {{ $siswa->agama }}
                                                    </span>
                                                @endif
                                            </td>

                                            @foreach ($leger['daftar_mapel'] as $mp)
                                                @php $n = $row['nilai'][$mp->id] ?? null; @endphp
                                                <td class="text-center fw-bold {{ $n ? 'text-dark' : 'text-muted' }}">
                                                    {{ $n ? $n['nilai_akhir'] : '-' }}
                                                </td>
                                                <td class="kolom-deskripsi col-desk text-muted">
                                                    {{ $n && $n['deskripsi'] !== '' ? $n['deskripsi'] : '-' }}
                                                </td>
                                            @endforeach

                                            <td class="text-center fw-bold bg-primary-subtle bg-opacity-25 text-dark">
                                                {{ $row['jumlah_nilai'] }}
                                            </td>
                                            <td class="text-center fw-bold bg-primary-subtle bg-opacity-25 text-primary">
                                                {{ number_format($row['rata_rata'], 2) }}
                                            </td>
                                            <td class="text-center fw-bold bg-warning-subtle bg-opacity-50">
                                                <span
                                                    class="badge {{ $row['peringkat'] <= 3 ? 'bg-warning text-dark' : 'bg-secondary' }}">
                                                    #{{ $row['peringkat'] }}
                                                </span>
                                            </td>

                                            <!-- Kokurikuler -->
                                            <td class="kolom-deskripsi">
                                                @forelse($row['kokurikuler'] as $k)
                                                    <div class="mb-1">
                                                        <strong
                                                            class="text-dark">{{ $k->kokurikuler->tema ?? ($k->kokurikuler->nama_kegiatan ?? 'Kokurikuler') }}:</strong>
                                                        {{ $k->deskripsi ?? '-' }}
                                                    </div>
                                                @empty
                                                    <span class="text-muted">-</span>
                                                @endforelse
                                            </td>

                                            <!-- Ekstrakurikuler -->
                                            <td class="kolom-deskripsi">
                                                @forelse($row['ekstra'] as $e)
                                                    <div class="mb-1">
                                                        <span
                                                            class="fw-bold text-dark">{{ $e->ekstrakurikuler->nama_ekstra ?? '-' }}</span>
                                                        <span
                                                            class="badge bg-info-subtle text-info-emphasis">{{ $e->predikat }}</span>
                                                        @if ($e->keterangan)
                                                            <div class="text-muted">{{ $e->keterangan }}</div>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <span class="text-muted">-</span>
                                                @endforelse
                                            </td>

                                            <!-- Prestasi -->
                                            <td class="kolom-deskripsi">
                                                @forelse($row['prestasi'] as $p)
                                                    <div class="mb-1">
                                                        <span
                                                            class="badge bg-warning text-dark">{{ $p->hasil }}</span>
                                                        <strong class="text-dark">{{ $p->jenis_lomba }}</strong>
                                                        <span class="text-muted">(Tk. {{ $p->tingkat }})</span>
                                                    </div>
                                                @empty
                                                    <span class="text-muted">-</span>
                                                @endforelse
                                            </td>

                                            <!-- Kehadiran -->
                                            <td class="text-center">{{ $hadir ? $hadir->sakit : 0 }}</td>
                                            <td class="text-center">{{ $hadir ? $hadir->izin : 0 }}</td>
                                            <td class="text-center">{{ $hadir ? $hadir->tanpa_keterangan : 0 }}</td>

                                            <!-- Catatan Wali Kelas -->
                                            <td class="kolom-deskripsi">
                                                {{ $hadir && $hadir->catatan_wali_kelas ? $hadir->catatan_wali_kelas : '-' }}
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

        // Toggle sembunyikan/tampilkan kolom deskripsi mapel agar mudah membaca angka
        const toggleDesk = document.getElementById('toggleDeskripsi');
        if (toggleDesk) {
            toggleDesk.addEventListener('change', function() {
                const tampil = this.checked;

                document.querySelectorAll('.col-desk').forEach(el => {
                    el.style.display = tampil ? '' : 'none';
                });

                document.querySelectorAll('.th-kelompok-group').forEach(th => {
                    const count = parseInt(th.dataset.mapelCount, 10) || 1;
                    th.colSpan = tampil ? count * 2 : count;
                });

                document.querySelectorAll('.th-mapel-group').forEach(th => {
                    th.colSpan = tampil ? 2 : 1;
                });
            });
        }
    </script>
@endpush