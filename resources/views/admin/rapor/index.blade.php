@extends('layouts.app')

@section('title', 'Cetak Rapor Siswa')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .ts-wrapper.form-select {
            padding: 0 !important;
            border: none !important;
        }

        .ts-dropdown {
            z-index: 1055 !important;
        }
    </style>
    <div class="container-fluid py-3">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">
                    <i class="bi bi-printer-fill text-primary me-2"></i>Cetak Rapor Peserta Didik
                </h4>
                <p class="text-muted small mb-0">
                    Tahun Pelajaran <strong>{{ $pengaturan->tahun_ajaran ?? '-' }}</strong>
                    &bull; Semester <strong>{{ $pengaturan->semester ?? '-' }}</strong>
                </p>
            </div>

            @if (Auth::user()->isAdmin())
                <a href="{{ route('pengaturan-rapor.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                    <i class="bi bi-sliders me-1"></i> Pengaturan Rapor
                </a>
            @endif
        </div>

        <!-- Banner Ringkasan Pengaturan Aktif -->
        <div
            class="alert alert-light border shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex flex-wrap gap-4 small">
                <div>
                    <span class="text-muted">Ukuran Kertas:</span>
                    <span class="badge bg-primary ms-1">{{ $pengaturanRapor->ukuran_kertas }}</span>
                </div>
                <div>
                    <span class="text-muted">Tempat & Tanggal Rapor:</span>
                    <strong class="text-dark ms-1">{{ $pengaturanRapor->tempat_tanggal }}</strong>
                </div>
                <div>
                    <span class="text-muted">Format Nama Murid:</span>
                    <strong class="text-dark ms-1">
                        {{ $pengaturanRapor->nama_kapital ? 'HURUF BESAR (ADINDA PUTRI)' : 'Normal (Adinda Putri)' }}
                    </strong>
                </div>
            </div>
        </div>

        <!-- Filter Pilih Kelas -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <form id="formPilihKelasRapor" action="{{ route('rapor.index') }}" method="GET"
                    class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="kelas_id" class="form-label small fw-bold text-uppercase text-secondary">
                            Pilih Kelas
                        </label>
                        <select name="kelas_id" id="kelas_id" class="form-select">
                            <option value="">Ketik atau pilih kelas...</option>
                            @foreach ($daftarKelas as $kls)
                                <option value="{{ $kls->kelas_id }}"
                                    {{ (string) $selectedKelasId === (string) $kls->kelas_id ? 'selected' : '' }}>
                                    {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($kelas && $daftarSiswa->isNotEmpty())
                        <div class="col-md-7 d-flex flex-wrap justify-content-md-end gap-2">
                            <a href="{{ route('rapor.download-pdf-kelas', $kelas->kelas_id) }}"
                                class="btn btn-success fw-semibold px-3 shadow-sm">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Simpan PDF Gabungan
                                ({{ $daftarSiswa->count() }} Murid)
                            </a>
                            <a href="{{ route('rapor.cetak-kelas', $kelas->kelas_id) }}" target="_blank"
                                class="btn btn-primary fw-semibold px-4 shadow-sm">
                                <i class="bi bi-printer me-2"></i> Cetak Rapor Satu Kelas ({{ $daftarSiswa->count() }}
                                Murid)
                            </a>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        <!-- Tabel Daftar Murid -->
        @if ($kelas)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-people-fill text-primary me-2"></i>Daftar Peserta Didik — {{ $kelas->nama_kelas }}
                    </h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25">
                        Total: {{ $daftarSiswa->count() }} Murid
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="px-4" style="width: 70px;">No</th>
                                    <th style="width: 130px;">NIS</th>
                                    <th>Nama Peserta Didik</th>
                                    <th class="text-center" style="width: 140px;">Mapel Dinilai</th>
                                    <th class="text-center" style="width: 150px;">Absensi & Catatan</th>
                                    <th class="text-end px-4" style="width: 190px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daftarSiswa as $row)
                                    <tr>
                                        <td class="px-4 fw-semibold text-muted">{{ $row->no_absen }}</td>
                                        <td><span
                                                class="badge bg-light text-dark border">{{ $row->siswa->nis ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                {{ $pengaturanRapor->formatNamaSiswa($row->siswa->nama_lengkap) }}
                                            </div>
                                            @if ($row->siswa->agama)
                                                <small class="text-muted">Agama: {{ $row->siswa->agama }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span
                                                class="badge bg-info-subtle text-info-emphasis border border-info border-opacity-25">
                                                {{ $row->jumlah_mapel }} Mapel
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if ($row->ada_kehadiran)
                                                <span
                                                    class="badge bg-success-subtle text-success border border-success border-opacity-25">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Lengkap
                                                </span>
                                            @else
                                                <span
                                                    class="badge bg-warning-subtle text-warning-emphasis border border-warning border-opacity-25">
                                                    Belum Diisi
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end px-4">
                                            <a href="{{ route('rapor.cetak-siswa', ['siswa' => $row->siswa->id, 'kelas_id' => $kelas->kelas_id]) }}"
                                                target="_blank" class="btn btn-sm btn-outline-primary fw-semibold">
                                                <i class="bi bi-printer-fill me-1"></i> Cetak Rapor
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            Belum ada peserta didik terdaftar pada kelas ini.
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
@endsection
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectKelas = document.getElementById('kelas_id');
            const formKelas = document.getElementById('formPilihKelasRapor');

            if (selectKelas && formKelas) {
                const kelasSaatIni = selectKelas.value;

                new TomSelect(selectKelas, {
                    create: false,
                    allowEmptyOption: false,
                    placeholder: 'Ketik nama kelas (mis. X, XI RPL 1)...',
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    },
                    onChange: function(value) {
                        if (value && value !== kelasSaatIni) {
                            formKelas.submit();
                        }
                    },
                    render: {
                        no_results: function(data, escape) {
                            return '<div class="no-results p-2 text-muted small">Kelas "' + escape(data
                                .input) + '" tidak ditemukan.</div>';
                        }
                    }
                });
            }
        });
    </script>
@endpush
